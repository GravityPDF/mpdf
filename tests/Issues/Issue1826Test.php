<?php

namespace Issues;

use Mpdf\Mpdf;

class Issue1826Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * Justified text and small caps divide by the font size, which may be zero
	 *
	 * @dataProvider zeroFontSizeHtml
	 */
	public function testZeroFontSizeDoesNotDivideByZero($config, $html)
	{
		$mpdf = new Mpdf($config);
		$mpdf->WriteHTML($html);

		$this->assertStringStartsWith('%PDF-', $mpdf->Output('', 'S'));
	}

	/**
	 * A run at font-size: 0 inside a paragraph long enough to be justified
	 *
	 * @return array
	 */
	public function zeroFontSizeHtml()
	{
		$text = str_repeat('Lorem ipsum dolor sit amet. ', 20);

		return [
			'justified text' => [[], '<p style="text-align: justify"><span style="font-size: 0">Hidden text</span> ' . $text . '</p>'],
			'justified text with core font' => [['mode' => 'c'], '<p style="text-align: justify"><span style="font-size: 0">Hidden text</span> ' . $text . '</p>'],
			'small caps' => [[], '<p style="text-align: justify"><span style="font-size: 0; font-variant: small-caps">Hidden text</span> ' . $text . '</p>'],
		];
	}

}
