<?php

namespace Issues;

use Mpdf\Fonts\TempFontDirectory;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Mpdf\TrueTypeCollection;

/**
 * The TTCfontID a fontdata entry sets picks which font of a TrueType Collection is registered and embedded
 */
class Issue2272Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	use TempFontDirectory;

	/**
	 * Pack DejaVu Sans and DejaVu Serif into a collection, in a directory of its own
	 */
	protected function set_up()
	{
		parent::set_up();

		$this->makeTempFontDirectory('issue-2272');
		TrueTypeCollection::write(
			[__DIR__ . '/../../ttfonts/DejaVuSans.ttf', __DIR__ . '/../../ttfonts/DejaVuSerif.ttf'],
			$this->fontDir . '/pair.ttc'
		);
	}

	/**
	 * Remove the collection and the cache
	 */
	protected function tear_down()
	{
		$this->removeTempFontDirectory();

		parent::tear_down();
	}

	/**
	 * Two families reading different fonts of one collection each get their own, in the metrics and in the document
	 */
	public function testEachFamilyGetsTheFontItsTtcFontIdNames()
	{
		$mpdf = $this->mpdf([
			'ttcfirst' => ['R' => 'pair.ttc', 'TTCfontID' => ['R' => 1]],
			'ttcsecond' => ['R' => 'pair.ttc', 'TTCfontID' => ['R' => 2]],
		]);

		$mpdf->AddFont('ttcfirst');
		$mpdf->AddFont('ttcsecond');

		$this->assertSame(1, $mpdf->fonts['ttcfirst']['TTCfontID']);
		$this->assertSame(2, $mpdf->fonts['ttcsecond']['TTCfontID']);
		$this->assertSame('DejaVuSans', $mpdf->fonts['ttcfirst']['name']);
		$this->assertSame('DejaVuSerif', $mpdf->fonts['ttcsecond']['name']);

		$mpdf->WriteHTML('<p style="font-family: ttcfirst;">First</p><p style="font-family: ttcsecond;">Second</p>');
		$pdf = $mpdf->Output('', Destination::STRING_RETURN);

		$this->assertMatchesRegularExpression('/\/FontName \/[A-Z]{6}\+DejaVuSans\s/', $pdf);
		$this->assertMatchesRegularExpression('/\/FontName \/[A-Z]{6}\+DejaVuSerif\s/', $pdf);
	}

	/**
	 * Metrics cached for the first font are regenerated, not reused, once the family's TTCfontID names the second
	 */
	public function testMetricsCachedUnderAnotherTtcFontIdAreRegenerated()
	{
		$this->cacheFirstFontMetrics([]);

		$this->assertSame('DejaVuSerif', $this->metricsFor(2)['name']);
	}

	/**
	 * Metrics cached before the fix hold true, whatever TTCfontID was configured, and are of the first font: they are
	 * regenerated for TTCfontID 2
	 */
	public function testMetricsCachedUnderTrueAreRegeneratedForTheSecondFont()
	{
		$this->cacheFirstFontMetrics(['TTCfontID' => true]);

		$this->assertSame('DejaVuSerif', $this->metricsFor(2)['name']);
	}

	/**
	 * Metrics cached before the fix under true, for a family configured with TTCfontID 1, are of the right font and
	 * kept
	 */
	public function testMetricsCachedUnderTrueForTheFirstFontAreKept()
	{
		$this->cacheFirstFontMetrics(['TTCfontID' => true, 'name' => 'KeptFromTheCache']);

		$this->assertSame('KeptFromTheCache', $this->metricsFor(1)['name']);
	}

	/**
	 * Cache the metrics of the collection's first font for the family 'ttc', then overwrite entries of the cached file
	 *
	 * @param array $overrides
	 */
	private function cacheFirstFontMetrics(array $overrides)
	{
		$this->assertSame('DejaVuSans', $this->metricsFor(1)['name']);

		$metricsFile = $this->tempDir . '/mpdf/ttfontdata/ttc.mtx.json';
		file_put_contents($metricsFile, json_encode($overrides + json_decode(file_get_contents($metricsFile), true)));
	}

	/**
	 * The metrics the family 'ttc' is registered with when it reads the collection's font $TTCfontID
	 *
	 * @param int $TTCfontID
	 *
	 * @return array
	 */
	private function metricsFor($TTCfontID)
	{
		$mpdf = $this->mpdf(['ttc' => ['R' => 'pair.ttc', 'TTCfontID' => ['R' => $TTCfontID]]]);
		$mpdf->AddFont('ttc');

		$this->assertSame($TTCfontID, $mpdf->fonts['ttc']['TTCfontID']);

		return $mpdf->fonts['ttc'];
	}

	/**
	 * A document reading fonts from the collection's directory and caching into the test's
	 *
	 * @param array $fontdata
	 *
	 * @return Mpdf
	 */
	private function mpdf(array $fontdata)
	{
		$families = array_keys($fontdata);

		return new Mpdf([
			'tempDir' => $this->tempDir,
			'fontDir' => [$this->fontDir],
			'fontdata' => $fontdata,
			'default_font' => $families[0],
			'compress' => false,
		]);
	}

}
