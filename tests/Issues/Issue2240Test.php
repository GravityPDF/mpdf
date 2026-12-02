<?php

namespace Issues;

use Mpdf\TextRecordingMpdf;

/**
 * A <br> inside an inline element with dir or unicode-bidi closes the element's embedding before the line break and
 * opens it again after, so the text on the next line keeps the element's direction (mpdf/mpdf#2240).
 *
 * The open embeddings are keyed by the order the elements were opened in, which counts the elements already closed
 * as well. Reading them back by position from 0 found nothing once an earlier element on the line had closed: PHP
 * warned of an undefined array key, and the embedding was not opened again on the next line.
 */
class Issue2240Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * Inline elements with a direction of their own after an earlier one, and the text drawn for them in the order it is
	 * drawn
	 *
	 * @return array
	 */
	public function dataLaterEmbedding()
	{
		return [
			'right-to-left text in a right-to-left element' => [
				'<body style="direction: rtl"><span dir="ltr">ABC</span><span dir="rtl">عربي<br>سطر</span></body>',
				['ABC', 'يبرع', 'رطس'],
			],
			'left-to-right text ending in punctuation, which takes the direction of what it is in' => [
				'<body style="direction: rtl"><span dir="ltr">ABC</span> <span dir="ltr">one two!<br>three four!</span></body>',
				['ABC', 'one two!', 'three four!'],
			],
			'right-to-left words among left-to-right ones' => [
				'<body style="direction: rtl"><span dir="ltr">ABC</span> <span dir="ltr">one عربي two<br>three سطر four</span></body>',
				['ABC', 'one يبرع two', 'three رطس four'],
			],
			'a left-to-right element inside a right-to-left one' => [
				'<body style="direction: rtl"><span dir="ltr">ABC</span> <span dir="rtl">عربي <span dir="ltr">one two!<br>three four!</span></span></body>',
				['one two!', ' يبرع', 'ABC', 'three four!'],
			],
		];
	}

	/**
	 * The line after the <br> is drawn in the direction of the element it is in
	 *
	 * @dataProvider dataLaterEmbedding
	 *
	 * @param string $html
	 * @param array $expected The text drawn, in the order it is drawn
	 */
	public function testBrInsideLaterBidiInlineReopensItsEmbedding($html, $expected)
	{
		$mpdf = new TextRecordingMpdf();
		$mpdf->WriteHTML($html);
		$mpdf->Output('', 'S');

		$this->assertSame($expected, $mpdf->drawnText);
	}

}
