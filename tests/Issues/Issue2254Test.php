<?php

namespace Issues;

/**
 * Text that is only "0" sits on the same baseline as any other text
 */
class Issue2254Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * "0" is drawn at the height "1" would be drawn at in the same place
	 *
	 * @dataProvider contextProvider
	 *
	 * @param string $html Markup with {text} where the text goes
	 */
	public function testZeroIsDrawnWhereOtherTextWouldBe($html)
	{
		$this->assertSame(
			$this->baselines(str_replace('{text}', '1', $html)),
			$this->baselines(str_replace('{text}', '0', $html))
		);
	}

	/**
	 * Places a run of text is drawn, each in a TrueType and a core font
	 *
	 * @return array
	 */
	public function contextProvider()
	{
		$contexts = [
			'paragraph' => '<p style="font-family: {font}; font-size: 30pt;">{text}</p>',
			'inline element' => '<p style="font-family: {font}; font-size: 30pt;">a <b>{text}</b> b</p>',
			'smaller inline element' => '<p style="font-family: {font}; font-size: 30pt;">a <span style="font-size: 10pt;">{text}</span> b</p>',
			'superscript' => '<p style="font-family: {font}; font-size: 30pt;">a<sup>{text}</sup></p>',
			'table cell' => '<table style="font-family: {font}; font-size: 30pt;"><tr><td>{text}</td><td>00</td></tr></table>',
		];

		$cases = [];
		foreach (['freeserif', 'helvetica'] as $font) {
			foreach ($contexts as $name => $html) {
				$cases[$name . ' in ' . $font] = [str_replace('{font}', $font, $html)];
			}
		}

		return $cases;
	}

	/**
	 * The y position of every text object the document draws
	 *
	 * @param string $html
	 *
	 * @return string[]
	 */
	private function baselines($html)
	{
		$mpdf = new \Mpdf\Mpdf();
		$mpdf->SetCompression(false);
		$mpdf->WriteHTML($html);

		preg_match_all('/BT [\d.]+ ([\d.]+) Td/', $mpdf->OutputBinaryData(), $matches);

		$this->assertNotEmpty($matches[1]);

		return $matches[1];
	}

}
