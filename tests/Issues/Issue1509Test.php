<?php

namespace Issues;

class Issue1509Test extends \Mpdf\BaseMpdfTest
{

	/**
	 * A border mPDF can't read the colour of is painted without errors
	 *
	 * @dataProvider borderProvider
	 *
	 * @param string $html
	 */
	public function testBorderWithoutUsableColor($html)
	{
		$this->mpdf->WriteHTML($html);

		$this->assertStringStartsWith('%PDF-', $this->mpdf->OutputBinaryData());
	}

	/**
	 * Borders on a block and an image, transparent and in a colour mPDF does not recognise
	 *
	 * @return array[]
	 */
	public static function borderProvider()
	{
		return [
			'transparent block' => ['<div style="border: 1px solid transparent">Text</div>'],
			'transparent dashed block with rounded corners' => ['<div style="border: 1px dashed transparent; border-radius: 2mm">Text</div>'],
			'transparent image' => ['<img src="' . __DIR__ . '/../data/img/bayeux2.jpg" style="border: 1px solid transparent">'],
			'unrecognised block' => ['<p style="border-bottom: 1pt solid windowtext;">Text</p>'],
		];
	}

	/**
	 * A transparent border is stroked with no opacity, and the borders after it are opaque again
	 */
	public function testTransparentBorderPaintsNothing()
	{
		$this->mpdf->SetCompression(false);
		$this->mpdf->WriteHTML('<div style="border: 1px solid transparent">Text</div><div style="border: 1px solid red">Text</div>');

		$pdf = $this->mpdf->OutputBinaryData();

		$this->assertMatchesRegularExpression('/\/CA 0\b/', $pdf);
		$this->assertMatchesRegularExpression('/\/CA 1\b/', $pdf);
	}

}
