<?php

namespace Mpdf;

class BackgroundSizeLengthTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	use PageStreams;

	const WIDE_IMAGE = __DIR__ . '/../data/img/bayeux2.jpg'; // 292x83

	/**
	 * SetBackground() gives lengths in mm, and the image and area are worked in points
	 */
	public function testLengthsAreScaledToPoints()
	{
		$mpdf = new Mpdf();

		list($w, $h) = $mpdf->_resizeBackgroundImage(200, 50, 100, 100, 0, false, false, [], ['w' => 60, 'h' => 'auto']);

		$this->assertEqualsWithDelta(60 * Mpdf::SCALE, $w, 0.001);
		$this->assertEqualsWithDelta(15 * Mpdf::SCALE, $h, 0.001);

		list($w, $h) = $mpdf->_resizeBackgroundImage(200, 50, 100, 100, 0, false, false, [], ['w' => 'auto', 'h' => 20]);

		$this->assertEqualsWithDelta(80 * Mpdf::SCALE, $w, 0.001);
		$this->assertEqualsWithDelta(20 * Mpdf::SCALE, $h, 0.001);

		list($w, $h) = $mpdf->_resizeBackgroundImage(200, 50, 100, 100, 0, false, false, [], ['w' => 60, 'h' => 20]);

		$this->assertEqualsWithDelta(60 * Mpdf::SCALE, $w, 0.001);
		$this->assertEqualsWithDelta(20 * Mpdf::SCALE, $h, 0.001);

		$mpdf->cleanup();
	}

	/**
	 * A length on a block's background draws the image at that length. The body draws it through a pattern, which
	 * is worked in points; a footer draws tiles itself in mm, which must stay as they were
	 *
	 * @param bool $footer Whether the block is in a footer or in the body
	 *
	 * @dataProvider backgroundLengthProvider
	 */
	public function testBackgroundLengthIsDrawnAtThatLength($footer)
	{
		$scales = $this->drawnScales($footer);

		$this->assertNotEmpty($scales, 'the background was not drawn');

		foreach ($scales as $scale) {
			$this->assertEqualsWithDelta(40 * Mpdf::SCALE, $scale[0], 0.01);
			$this->assertEqualsWithDelta(40 * Mpdf::SCALE * 83 / 292, $scale[1], 0.01);
		}
	}

	/**
	 * Whether the block is in the body, drawn through a pattern, or in a footer, drawn tile by tile
	 *
	 * @return array
	 */
	public function backgroundLengthProvider()
	{
		return [
			'body' => [false],
			'footer' => [true],
		];
	}

	/**
	 * The width and height, in points, the image is drawn at for a 60mm by 30mm block with the wide image as its
	 * background, 40mm wide. A footer still registers a pattern it never paints, so only the page is read for it
	 *
	 * @param bool $footer Whether the block is in a footer or in the body
	 *
	 * @return float[][]
	 */
	private function drawnScales($footer)
	{
		$mpdf = $this->mpdf(['margin_bottom' => 40]);

		$div = '<div style="width: 60mm; height: 30mm; background-image: url(\'' . self::WIDE_IMAGE
			. '\'); background-size: 40mm auto; background-repeat: no-repeat"></div>';

		if ($footer) {
			$mpdf->WriteHTML('<htmlpagefooter name="f">' . $div . '</htmlpagefooter>');
			$mpdf->WriteHTML('<sethtmlpagefooter name="f" value="on" show-this-page="1" />');
			$mpdf->WriteHTML('<p>body</p>');
		} else {
			$mpdf->WriteHTML($div);
		}

		$pdf = $this->output($mpdf);
		$drawn = $footer ? implode("\n", $this->pages($pdf)) : $pdf;

		preg_match_all('#([\d.]+) 0 0 ([\d.]+) [\d.\-]+ [\d.\-]+ cm\s+/I\d+ Do#', $drawn, $matches, PREG_SET_ORDER);

		return array_map(function ($cm) {
			return [(float) $cm[1], (float) $cm[2]];
		}, $matches);
	}

}
