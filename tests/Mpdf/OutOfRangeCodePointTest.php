<?php

namespace Mpdf;

/**
 * Code points past U+10FFFF, the last one Unicode has, in a list-style-type: U+ marker or a character reference
 * (mpdf/mpdf#2231). hexdec() returned a float for one past PHP_INT_MAX, which PHP 8.6 gives a notice for, and the float
 * then cast to a string offset that happened to find a glyph, so the marker was drawn as '?' rather than the dash a
 * missing glyph gets. A reference from U+110000 to U+1FFFFF became four bytes that are not UTF-8, and the paragraph
 * holding it was dropped.
 */
class OutOfRangeCodePointTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * @dataProvider markerProvider
	 *
	 * @param string $tag
	 * @param string $listStyleType
	 * @param string $marker
	 */
	public function testMarkerIsDrawnWithoutDiagnostics($tag, $listStyleType, $marker)
	{
		$drawn = $this->drawSilently('<' . $tag . ' style="list-style-type: ' . $listStyleType . '"><li>One</li></' . $tag . '>');

		$this->assertSame(['One', $marker], $drawn);
	}

	/**
	 * The list's tag and its list-style-type, each with the marker it should draw
	 *
	 * @return array
	 */
	public function markerProvider()
	{
		return [
			'bullet' => ['ul', 'U+2022', "\xE2\x80\xA2"],
			'leading zeros' => ['ul', 'U+00000000002022', "\xE2\x80\xA2"],
			'one past the last code point' => ['ul', 'U+110000', '-'],
			'PHP_INT_MAX' => ['ul', 'U+7FFFFFFFFFFFFFFF', '-'],
			'past PHP_INT_MAX' => ['ul', 'U+FFFFFFFFFFFFFFFFFF', '-'],
			'ordered list past PHP_INT_MAX' => ['ol', 'U+FFFFFFFFFFFFFFFFFF', '-'],
		];
	}

	/**
	 * @dataProvider referenceProvider
	 *
	 * @param string $reference
	 */
	public function testParagraphWithReferenceIsDrawnWithQuestionMark($reference)
	{
		$this->assertSame(['One?Two'], $this->drawSilently('<p>One' . $reference . 'Two</p>'));
	}

	/**
	 * Character references past U+10FFFF
	 *
	 * @return array
	 */
	public function referenceProvider()
	{
		return [
			'hexadecimal one past the last code point' => ['&#x110000;'],
			'decimal one past the last code point' => ['&#1114112;'],
			'past PHP_INT_MAX' => ['&#xFFFFFFFFFFFFFFFFFF;'],
		];
	}

	/**
	 * Writes the HTML, asserting nothing is raised on the way
	 *
	 * @param string $html
	 *
	 * @return string[] The text of each line drawn
	 */
	private function drawSilently($html)
	{
		$mpdf = new TextRecordingMpdf();

		$diagnostics = [];
		set_error_handler(function ($errno, $errstr) use (&$diagnostics) {
			$diagnostics[] = $errstr;

			return true;
		});

		try {
			$mpdf->WriteHTML($html);
		} finally {
			restore_error_handler();
		}

		$this->assertSame([], $diagnostics);

		return $mpdf->drawnText;
	}

}
