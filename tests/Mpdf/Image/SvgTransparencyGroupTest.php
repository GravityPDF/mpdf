<?php

namespace Mpdf\Image;

use Mpdf\PageStreams;

/**
 * An SVG is written as a form object, which carries a transparency group only when something in it is translucent.
 * Some renderers, printing on macOS among them, drop what the page paints after a form with a group (mpdf/mpdf#2232)
 */
class SvgTransparencyGroupTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	use PageStreams;

	/**
	 * An SVG painting nothing translucent has no transparency group
	 *
	 * @dataProvider opaqueProvider
	 *
	 * @param string $elements
	 */
	public function testOpaqueSvgHasNoTransparencyGroup($elements)
	{
		$this->assertSame([false], $this->groups($elements));
	}

	/**
	 * SVG content drawn fully opaque, including opacities and alphas given as 1
	 *
	 * @return array
	 */
	public function opaqueProvider()
	{
		return [
			'fill' => ['<circle cx="50" cy="25" r="20" fill="black" />'],
			'stroke' => ['<circle cx="50" cy="25" r="20" fill="none" stroke="black" stroke-width="3" />'],
			'opacities of 1' => ['<rect width="80" height="40" fill="red" opacity="1" fill-opacity="1" stroke="blue" stroke-opacity="1" />'],
			'rgba alpha of 1' => ['<rect width="80" height="40" fill="rgba(255,0,0,1)" stroke="hsla(240,100%,50%,1)" />'],
			'transparent fill' => ['<rect width="80" height="40" fill="transparent" stroke="black" />'],
			'text' => ['<text x="10" y="30" fill="black">Text</text>'],
			'opaque gradient' => ['<linearGradient id="g"><stop offset="0" stop-color="red" /><stop offset="1" stop-color="blue" /></linearGradient><rect width="80" height="40" fill="url(#g)" />'],
			'image without alpha' => ['<image xlink:href="' . __DIR__ . '/../../data/img/bayeux2.jpg" width="80" height="40" />'],
		];
	}

	/**
	 * An SVG painting anything translucent keeps its transparency group
	 *
	 * @dataProvider translucentProvider
	 *
	 * @param string $elements
	 */
	public function testTranslucentSvgHasTransparencyGroup($elements)
	{
		$this->assertSame([true], $this->groups($elements));
	}

	/**
	 * Each way an SVG can paint something translucent
	 *
	 * @return array
	 */
	public function translucentProvider()
	{
		$circle = '<circle cx="50" cy="25" r="20" fill="black" ';

		return [
			'opacity' => [$circle . 'opacity="0.5" />'],
			'opacity in style' => [$circle . 'style="opacity: 0.5" />'],
			'opacity of 0' => [$circle . 'opacity="0" />'],
			'fill-opacity' => [$circle . 'fill-opacity="0.5" />'],
			'fill-opacity in style' => [$circle . 'style="fill-opacity: 0.5" />'],
			'stroke-opacity' => ['<circle cx="50" cy="25" r="20" fill="none" stroke="black" stroke-width="3" stroke-opacity="0.5" />'],
			'rgba fill' => ['<rect width="80" height="40" fill="rgba(255,0,0,0.5)" />'],
			'hsla fill' => ['<rect width="80" height="40" fill="hsla(0,100%,50%,0.5)" />'],
			'cmyka stroke' => ['<rect width="80" height="40" fill="none" stroke="cmyka(0,100,0,0,0.5)" />'],
			'translucent currentColor' => ['<rect width="80" height="40" color="rgba(0,128,0,0.4)" fill="currentColor" />'],
			'group opacity' => ['<g opacity="0.5"><rect width="80" height="40" fill="red" /></g>'],
			'text fill-opacity' => ['<text x="10" y="30" fill="black" fill-opacity="0.5">Text</text>'],
			'text rgba stroke' => ['<text x="10" y="30" fill="black" stroke="rgba(0,0,255,0.5)" stroke-width="1">Text</text>'],
			'linear gradient stop-opacity' => ['<linearGradient id="g"><stop offset="0" stop-color="red" stop-opacity="0.2" /><stop offset="1" stop-color="blue" /></linearGradient><rect width="80" height="40" fill="url(#g)" />'],
			'radial gradient rgba stop' => ['<radialGradient id="g"><stop offset="0" stop-color="rgba(255,0,0,0.2)" /><stop offset="1" stop-color="blue" /></radialGradient><rect width="80" height="40" fill="url(#g)" />'],
			'used element' => ['<defs><rect id="r" width="80" height="40" fill="red" fill-opacity="0.5" /></defs><use xlink:href="#r" />'],
			'nested svg' => ['<svg x="10" y="10" width="40" height="20"><rect width="40" height="20" fill="red" opacity="0.5" /></svg>'],
			'image with alpha' => ['<image xlink:href="' . $this->pngImage() . '" width="80" height="40" />'],
		];
	}

	/**
	 * An SVG drawn more than once is written once, with the group its content needs
	 */
	public function testReusedSvgKeepsItsTransparencyGroup()
	{
		$mpdf = $this->mpdf();
		$svg = __DIR__ . '/../../data/img/demo.svg';
		$mpdf->WriteHTML('<img src="' . $svg . '" width="40" /><img src="' . $svg . '" width="20" />');

		$this->assertSame([true], $this->formGroups($this->output($mpdf)));
	}

	/**
	 * An opaque SVG painted translucent keeps its group, so it fades as a whole and its own opaque graphics states
	 * do not undo the fade
	 *
	 * @dataProvider translucentPaintProvider
	 *
	 * @param callable $paint Paints the SVG file it is given
	 */
	public function testOpaqueSvgPaintedTranslucentHasTransparencyGroup($paint)
	{
		$mpdf = $this->mpdf();
		$paint($mpdf, $this->opaqueSvg());

		$this->assertSame([true], $this->formGroups($this->output($mpdf)));
	}

	/**
	 * Each way an SVG can be painted under an alpha below 1
	 *
	 * @return array
	 */
	public function translucentPaintProvider()
	{
		$watermark = function ($behind) {
			return function ($mpdf, $svg) use ($behind) {
				$mpdf->watermarkImgBehind = $behind;
				$mpdf->SetWatermarkImage($svg, 0.5);
				$mpdf->showWatermarkImage = true;
				$mpdf->WriteHTML('<p>Text</p>');
			};
		};

		return [
			'img opacity' => [function ($mpdf, $svg) {
				$mpdf->WriteHTML('<img src="' . $svg . '" style="opacity: 0.5" />');
			}],
			'watermark' => [$watermark(false)],
			'watermark behind the text' => [$watermark(true)],
			'SetAlpha() before Image()' => [function ($mpdf, $svg) {
				$mpdf->AddPage();
				$mpdf->SetAlpha(0.5);
				$mpdf->Image($svg, 10, 10, 40, 40);
				$mpdf->SetAlpha(1);
			}],
		];
	}

	/**
	 * Painting an SVG opaque after the alpha is put back to 1 does not give it a group
	 */
	public function testOpaqueSvgPaintedAfterAnAlphaIsResetHasNoTransparencyGroup()
	{
		$mpdf = $this->mpdf();
		$mpdf->AddPage();
		$mpdf->SetAlpha(0.5);
		$mpdf->Rect(10, 10, 10, 10, 'F');
		$mpdf->SetAlpha(1);
		$mpdf->Image($this->opaqueSvg(), 10, 30, 40, 40);

		$this->assertSame([false], $this->formGroups($this->output($mpdf)));
	}

	/**
	 * An SVG that paints only opaque shapes, the red one over the blue
	 *
	 * @return string
	 */
	private function opaqueSvg()
	{
		return 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><rect width="100" height="100" fill="blue" /><rect width="50" height="50" fill="red" /></svg>');
	}

	/**
	 * Whether each form object of a document drawing the SVG elements carries a transparency group
	 *
	 * @param string $elements
	 *
	 * @return bool[]
	 */
	private function groups($elements)
	{
		return $this->formGroups($this->render(
			'<p>Before the SVG</p>'
			. '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="100" height="50">' . $elements . '</svg>'
			. '<p>After the SVG</p>'
		));
	}

	/**
	 * Whether each form object in the document carries a transparency group, and that a group it names is one
	 *
	 * @param string $pdf
	 *
	 * @return bool[]
	 */
	private function formGroups($pdf)
	{
		preg_match_all('/\/Subtype \/Form\n(?:\/Group (\d+) 0 R\n)?/', $pdf, $forms);

		return array_map(function ($group) use ($pdf) {
			if ($group === '') {
				return false;
			}

			$this->assertStringContainsString('/S /Transparency', $this->object($pdf, $group));

			return true;
		}, $forms[1]);
	}
}
