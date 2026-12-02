<?php

namespace Mpdf;

/**
 * A list-style-type: U+ marker past U+10FFFF, the last code point Unicode has, is read without hexdec() returning a
 * float, which PHP 8.6 gives a notice for past PHP_INT_MAX, and which then warned again as a string offset
 * (mpdf/mpdf#2231). The snapshot OutOfRangeCodePointSnapshotTest shows what is drawn.
 */
class OutOfRangeCodePointTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * @dataProvider listStyleTypeProvider
	 *
	 * @param string $tag
	 * @param string $listStyleType
	 */
	public function testMarkerIsReadWithoutDiagnostics($tag, $listStyleType)
	{
		$mpdf = new Mpdf();

		$diagnostics = [];
		set_error_handler(function ($errno, $errstr) use (&$diagnostics) {
			$diagnostics[] = $errstr;

			return true;
		});

		try {
			$mpdf->WriteHTML('<' . $tag . ' style="list-style-type: ' . $listStyleType . '"><li>One</li></' . $tag . '>');
		} finally {
			restore_error_handler();
		}

		$this->assertSame([], $diagnostics);
	}

	/**
	 * The list's tag and its list-style-type
	 *
	 * @return array
	 */
	public function listStyleTypeProvider()
	{
		return [
			'one past the last code point' => ['ul', 'U+110000'],
			'PHP_INT_MAX' => ['ul', 'U+7FFFFFFFFFFFFFFF'],
			'past PHP_INT_MAX' => ['ul', 'U+FFFFFFFFFFFFFFFFFF'],
			'ordered list past PHP_INT_MAX' => ['ol', 'U+FFFFFFFFFFFFFFFFFF'],
		];
	}

}
