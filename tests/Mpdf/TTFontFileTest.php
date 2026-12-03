<?php

namespace Mpdf;

use Mpdf\Fonts\FontCache;

class TTFontFileTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{
	/**
	 * @var TTFontFile
	 */
	protected $ttf;

	/**
	 * @throws MpdfException
	 */
	public function set_up()
	{
		parent::set_up();

		$this->ttf = new TTFontFile(
			new FontCache(
				new Cache(__DIR__ . '/tmp/mpdf/ttfontdata')
			),
			'win'
		);
	}

	/**
	 * Verify fonts can be successfully parsed when useOTL is enabled, without throwing any PHP notices/warnings
	 */
	public function testGetMetricWithOtl()
	{
		$this->ttf->getMetrics(__DIR__ . '/../data/ttf/Poppins-Regular.ttf', (string) time(), 0, false, false, 0xFF);
		$this->assertSame('Poppins-Regular', $this->ttf->fullName);

		$this->ttf->getMetrics(__DIR__ . '/../data/ttf/NotoSans-Regular.ttf', (string) time(), 0, false, false, 0xFF);
		$this->assertSame('NotoSans-Regular', $this->ttf->fullName);
	}

	/**
	 * A GSUB lookup whose subtable has no entries, as Sun-ExtA's ccmp ligatures do, is read as empty
	 */
	public function testGetMetricWithOtlReadsALookupWithNoEntries()
	{
		$this->ttf->getMetrics(__DIR__ . '/../../ttfonts/Sun-ExtA.ttf', (string) time(), 0, false, false, 0xFF);

		$this->assertSame('Sun-ExtA', $this->ttf->fullName);
	}

	/**
	 * GSUB and GPOS tables longer than one stream read are cached whole
	 */
	public function testOtlTablesAreCachedWholeFromAChunkedStream()
	{
		$file = __DIR__ . '/../../ttfonts/DejaVuSansCondensed.ttf';
		$fontkey = 'chunked' . uniqid();

		ChunkedReadStreamWrapper::register();
		$this->ttf->getMetrics(ChunkedReadStreamWrapper::url($file), $fontkey, 0, false, false, 0xFF);

		$gsub = $this->ttf->tables['GSUB'];
		$gpos = $this->ttf->tables['GPOS'];
		$this->assertGreaterThan(8192, $gpos['length']);

		$expected = file_get_contents($file, false, null, $gsub['offset'], $gsub['length'])
			. file_get_contents($file, false, null, $gpos['offset'], $gpos['length']);
		$this->assertSameBytes($expected, file_get_contents(__DIR__ . '/tmp/mpdf/ttfontdata/' . $fontkey . '.GSUBGPOStables.dat'));
	}

	/**
	 * A table longer than one stream read is read whole
	 */
	public function testGetTableReadsAWholeTableFromAChunkedStream()
	{
		$this->assertTableReadWhole($this->ttf, 'glyf');
	}

	/**
	 * The OTL dump tool reads a table longer than one stream read whole too
	 */
	public function testOtlDumpGetTableReadsAWholeTableFromAChunkedStream()
	{
		$this->assertTableReadWhole(new OtlDump(new Mpdf()), 'GPOS');
	}

	/**
	 * Read one of DejaVuSansCondensed's tables through the chunked stream and compare it with the file's bytes
	 *
	 * @param TTFontFile|OtlDump $reader
	 * @param string $tag
	 */
	private function assertTableReadWhole($reader, $tag)
	{
		$file = __DIR__ . '/../../ttfonts/DejaVuSansCondensed.ttf';

		ChunkedReadStreamWrapper::register();
		$reader->fh = fopen(ChunkedReadStreamWrapper::url($file), 'rb');
		$reader->seek(4);
		$reader->readTableDirectory();
		$data = $reader->get_table($tag);
		fclose($reader->fh);

		$table = $reader->tables[$tag];
		$this->assertGreaterThan(8192, $table['length']);
		$this->assertSameBytes(file_get_contents($file, false, null, $table['offset'], $table['length']), $data);
	}

	/**
	 * Compare binary strings by length and hash, so a failure does not print the font data
	 *
	 * @param string $expected
	 * @param string $actual
	 */
	private function assertSameBytes($expected, $actual)
	{
		$this->assertSame(strlen($expected), strlen($actual));
		$this->assertSame(sha1($expected), sha1($actual));
	}

}
