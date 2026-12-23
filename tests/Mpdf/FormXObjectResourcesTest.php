<?php

namespace Mpdf;

/**
 * The resource dictionary an SVG or WMF form names lists what the form draws with, and nothing that leads back to the
 * form: Adobe Acrobat reports a form that contains itself as an error on the page
 */
class FormXObjectResourcesTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	use PageStreams;

	/**
	 * The rendered fixture, by configuration, which every test reads without changing
	 *
	 * @var string[]
	 */
	private static $documents = [];

	/**
	 * No object a form's resources lead to, however indirectly, is the form itself
	 *
	 * @dataProvider configs
	 *
	 * @param array $config
	 */
	public function testFormResourcesDoNotReachTheForm($config)
	{
		$pdf = $this->document($config);
		$forms = $this->forms($pdf);

		$this->assertCount(2, $forms, 'the inline SVG is one form; the image and the tiled background share the other');
		foreach ($forms as $form => $resources) {
			$this->assertNotSame('2', $resources, 'a form does not name the pages\' resources, which list it');
			$this->assertNotContains($form, $this->reachable($pdf, $resources), 'form ' . $form . ' does not contain itself');
		}
	}

	/**
	 * A form's resources still name every graphics state, shading, font, colour space and image its content uses
	 *
	 * @dataProvider configs
	 *
	 * @param array $config
	 */
	public function testFormResourcesNameWhatTheFormDraws($config)
	{
		$pdf = $this->document($config);

		$used = [];
		foreach ($this->forms($pdf) as $form => $resources) {
			$dictionary = $this->object($pdf, $resources);
			$names = $this->namesUsed($this->content($pdf, $form));
			foreach ($names as $name) {
				$this->assertMatchesRegularExpression('/\/' . preg_quote($name, '/') . ' \d+ 0 R/', $dictionary, 'form ' . $form . ' names /' . $name);
			}
			$used = array_merge($used, $names);
		}

		foreach (['GS', 'Sh', 'F', 'I'] as $prefix) {
			$this->assertNotEmpty(preg_grep('/^' . $prefix . '\d+$/', $used), 'the forms between them use a /' . $prefix . ' resource');
		}
	}

	/**
	 * The pages' resources still list the forms and the pattern that tiles one, which the page content draws
	 */
	public function testPageResourcesListTheFormsAndPatterns()
	{
		$dictionary = $this->object($this->document([]), 2);

		$this->assertSame(2, preg_match_all('/\/FO\d+ \d+ 0 R/', $dictionary));
		$this->assertMatchesRegularExpression('/\/Pattern <<\s*\/P\d+ \d+ 0 R/', $dictionary);
	}

	/**
	 * A document without forms writes no second resource dictionary
	 */
	public function testNoFormsNoFormResources()
	{
		$pdf = $this->render('<p>Text</p>');

		$this->assertStringNotContainsString('/Subtype /Form', $pdf);
		$this->assertSame(1, substr_count($pdf, '<</ProcSet'));
	}

	/**
	 * A plain document and a PDF/A-3 one, which needs every form to carry its resources
	 *
	 * @return array[]
	 */
	public function configs()
	{
		return [
			'plain' => [[]],
			'PDF/A-3' => [['mode' => '', 'PDFA' => true, 'PDFAauto' => true, 'PDFAversion' => '3-B']],
		];
	}

	/**
	 * An inline SVG using a gradient, text, opacity and a raster image; an SVG image, which is also tiled as a
	 * background by a pattern that draws the same form; and a CSS gradient on the page
	 *
	 * @return string
	 */
	private function html()
	{
		$svg = __DIR__ . '/../data/img/demo.svg';
		$jpeg = __DIR__ . '/../data/img/bg.jpg';

		return '<div style="background: linear-gradient(#000000, #ffffff);">Gradient</div>
			<svg width="100" height="50" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">
				<defs><linearGradient id="g"><stop offset="0" stop-color="#f00"/><stop offset="1" stop-color="#00f"/></linearGradient></defs>
				<rect width="50" height="50" fill="url(#g)"/>
				<rect x="50" width="50" height="50" fill="#0f0" fill-opacity="0.5"/>
				<image x="0" y="0" width="20" height="20" xlink:href="' . $jpeg . '"/>
				<text x="10" y="40" font-size="12">SVG</text>
			</svg>
			<img src="' . $svg . '" width="20" />
			<div style="height: 20mm; background: url(' . $svg . ') repeat;"></div>';
	}

	/**
	 * The fixture rendered under the given configuration, rendered once per configuration
	 *
	 * @param array $config
	 *
	 * @return string
	 */
	private function document($config)
	{
		$key = serialize($config);
		if (!isset(self::$documents[$key])) {
			self::$documents[$key] = $this->render($this->html(), $config);
		}

		return self::$documents[$key];
	}

	/**
	 * Each form XObject's object number, keyed to the object number of the resource dictionary it names
	 *
	 * @param string $pdf
	 *
	 * @return string[]
	 */
	private function forms($pdf)
	{
		preg_match_all('/\n(\d+) 0 obj\n<<\/Type \/XObject\n\/Subtype \/Form\n.*?\/Resources (\d+) 0 R/s', $pdf, $matches);

		return array_combine($matches[1], $matches[2]);
	}

	/**
	 * Every object the given one refers to, directly or through others
	 *
	 * @param string $pdf
	 * @param string $start
	 *
	 * @return string[]
	 */
	private function reachable($pdf, $start)
	{
		$seen = [];
		$queue = [$start];
		while ($queue) {
			$number = array_shift($queue);
			$object = $this->object($pdf, $number);
			$dictionary = explode("\nstream\n", $object, 2);
			preg_match_all('/(\d+) 0 R/', $dictionary[0], $refs);
			foreach ($refs[1] as $ref) {
				if (!isset($seen[$ref])) {
					$seen[$ref] = true;
					$queue[] = $ref;
				}
			}
		}

		return array_map('strval', array_keys($seen));
	}

	/**
	 * The content stream of an uncompressed object
	 *
	 * @param string $pdf
	 * @param string $number
	 *
	 * @return string
	 */
	private function content($pdf, $number)
	{
		$this->assertSame(1, preg_match('/\nstream\n(.*)\nendstream/s', $this->object($pdf, $number), $stream));

		return $stream[1];
	}

	/**
	 * The named resources a content stream uses: graphics states, shadings, fonts, colour spaces, XObjects and
	 * patterns
	 *
	 * @param string $content
	 *
	 * @return string[]
	 */
	private function namesUsed($content)
	{
		preg_match_all('/\/([A-Za-z]+\d+)\s+(?:gs|sh|Do|cs|CS|scn|SCN|[\d.]+\s+Tf)\b/', $content, $matches);

		return array_values(array_unique($matches[1]));
	}
}
