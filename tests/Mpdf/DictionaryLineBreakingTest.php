<?php

namespace Mpdf;

use Mpdf\Fonts\FontCache;

/**
 * The U+200B word boundary markers applyOTL() inserts follow useDictionaryLBR and useTibetanLBR (mpdf/mpdf#1899)
 */
class DictionaryLineBreakingTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	const ZWSP = "\xE2\x80\x8B";

	/**
	 * Thai for "test", after an abbreviation's full stop, which the marker pass treats as a word end on its own
	 */
	const THAI_WITH_FULL_STOP = 'ถ.ทดสอบ';

	const THAI = 'ทดสอบข้อความ';

	const TIBETAN = 'བོད་སྐད་ཡིག་ཚོགས་';

	/**
	 * @var \Mpdf\Mpdf
	 */
	private $mpdf;

	/**
	 * Releases the document the last check made
	 */
	protected function tear_down()
	{
		if ($this->mpdf) {
			$this->mpdf->cleanup();
			$this->mpdf = null;
		}

		parent::tear_down();
	}

	/**
	 * Runs the text through OpenType layout in the given font
	 *
	 * @param string $text
	 * @param string $font
	 * @param mixed[] $config
	 *
	 * @return string the text as layout left it
	 */
	private function applyOtl($text, $font, array $config)
	{
		$this->mpdf = new Mpdf(array_merge(['mode' => 'utf-8'], $config));
		$this->mpdf->SetFont($font);

		$otl = new Otl($this->mpdf, new FontCache(new Cache($this->mpdf->tempDir . '/mpdf/ttfontdata')));

		return $otl->applyOTL($text, 0xFF);
	}

	/**
	 * The dictionary marks the boundaries it finds
	 */
	public function testWordBoundariesAreMarkedWhenTheDictionaryIsInUse()
	{
		$this->assertSame(2, substr_count($this->applyOtl(self::THAI, 'garuda', ['useDictionaryLBR' => true]), self::ZWSP));
	}

	/**
	 * With the dictionary in use, a full stop is a word end as well
	 */
	public function testAFullStopIsAWordBoundaryWhenTheDictionaryIsInUse()
	{
		$this->assertSame(2, substr_count($this->applyOtl(self::THAI_WITH_FULL_STOP, 'garuda', ['useDictionaryLBR' => true]), self::ZWSP));
	}

	/**
	 * A full stop used to be marked as a word end with the dictionary turned off too
	 */
	public function testAFullStopIsNoWordBoundaryWhenTheDictionaryIsTurnedOff()
	{
		$this->assertSame(0, substr_count($this->applyOtl(self::THAI_WITH_FULL_STOP, 'garuda', ['useDictionaryLBR' => false]), self::ZWSP));
	}

	/**
	 * The shaper still reorders and composes glyphs, but it adds nothing to the run
	 */
	public function testTurningTheDictionaryOffInsertsNothingAtAll()
	{
		$this->assertSame(
			mb_strlen(self::THAI_WITH_FULL_STOP, 'UTF-8'),
			mb_strlen($this->applyOtl(self::THAI_WITH_FULL_STOP, 'garuda', ['useDictionaryLBR' => false]), 'UTF-8')
		);
	}

	/**
	 * Tibetan keeps its markers while useTibetanLBR is on, whatever useDictionaryLBR says
	 */
	public function testTibetanIsMarkedUnderItsOwnSetting()
	{
		$this->assertGreaterThan(0, substr_count($this->applyOtl(self::TIBETAN, 'jomolhari', ['useDictionaryLBR' => false, 'useTibetanLBR' => true]), self::ZWSP));
	}

	/**
	 * Turning useTibetanLBR off leaves Tibetan unmarked
	 */
	public function testTibetanIsNotMarkedWhenItsSettingIsTurnedOff()
	{
		$this->assertSame(0, substr_count($this->applyOtl(self::TIBETAN, 'jomolhari', ['useDictionaryLBR' => true, 'useTibetanLBR' => false]), self::ZWSP));
	}

	/**
	 * A marker the dictionary did not ask for reached the page, where a font with no glyph for U+200B draws a box
	 */
	public function testNoMarkerIsDrawnWhenTheDictionaryIsTurnedOff()
	{
		$this->mpdf = new TextRecordingMpdf(['mode' => 'utf-8', 'useDictionaryLBR' => false]);
		$this->mpdf->WriteHTML('<p style="font-family: garuda">' . str_repeat(self::THAI_WITH_FULL_STOP . ' ', 20) . '</p>');
		$this->mpdf->Output('', 'S');

		$this->assertStringNotContainsString(self::ZWSP, implode('', $this->mpdf->drawnText));
	}

}
