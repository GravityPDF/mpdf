<?php

namespace Issues;

/**
 * Justifying Arabic text with MultiCell() hands GetJspacing() the line's OTL data as the list of chunks it expects, so
 * it raises no warnings and stretches the words with kashida (mpdf/mpdf#2184)
 */
class Issue2184Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * A justified Arabic line in a font that uses kashida is stretched with tatweel and raises no warnings
	 */
	public function testJustifiedMultiCellWithArabicTextDoesNotWarnAndAppliesKashida()
	{
		$mpdf = new \Mpdf\Mpdf(['default_font' => 'xbriyaz']);
		$mpdf->AddPage();

		$warnings = $this->collectWarnings(function () use ($mpdf) {
			$mpdf->MultiCell(55, 6, 'مرحبا بكم الاختبارالطويلجداجداجداجداالاختبارالطويلجداجداجداجدا', 0, 'J');
		});

		$this->assertSame([], $warnings);
		$this->assertArrayHasKey(0x0640, $mpdf->CurrentFont['subset'], 'The tatweel (U+0640) used for kashida is not in the font subset');
	}

	/**
	 * Justified right-to-left Arabic with diacritics, Latin words and digits raises no warnings
	 */
	public function testJustifiedMultiCellWithMixedTextAndDiacriticsDoesNotWarn()
	{
		$mpdf = new \Mpdf\Mpdf(['default_font' => 'dejavusans']);
		$mpdf->AddPage();

		$warnings = $this->collectWarnings(function () use ($mpdf) {
			$mpdf->MultiCell(55, 6, 'Test مَرْحَباً بِكُمْ في اخْتِبارٍ طَويلٍ للتَّحَقُّقِ من تَبْريرِ النَّصِّ العَرَبيِّ 12345', 0, 'J', 0, '', 'rtl');
		});

		$this->assertSame([], $warnings);
	}

	/**
	 * Run $callback and return the warnings and notices it raised
	 *
	 * @param callable $callback
	 *
	 * @return string[]
	 */
	private function collectWarnings($callback)
	{
		$warnings = [];

		set_error_handler(function ($errno, $errstr, $errfile, $errline) use (&$warnings) {
			$warnings[] = $errstr . ' in ' . $errfile . ':' . $errline;

			return true;
		});

		try {
			$callback();
		} finally {
			restore_error_handler();
		}

		return $warnings;
	}

}
