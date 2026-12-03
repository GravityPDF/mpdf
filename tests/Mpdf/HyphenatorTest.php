<?php

namespace Mpdf;

use Mockery;

class HyphenatorTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * @var \Mpdf\Hyphenator
	 */
	private $hyphenator;

	/**
	 * @var \Mpdf\Mpdf
	 */
	private $mpdf;

	protected function set_up()
	{
		parent::set_up();

		/** @var \Mpdf\Mpdf $mpdf */
		$mpdf = Mockery::mock('Mpdf\Mpdf');

		$mpdf->hyphenationDictionaryFile = __DIR__ . '/../data/patterns/dictionary.txt';

		$mpdf->debug = false;
		$mpdf->usingCoreFont = false;

		$mpdf->SHYlanguages = ['en', 'de', 'es', 'fr', 'it', 'pl', 'ru', 'sv'];
		$mpdf->SHYlang = 'en';
		$mpdf->SHYleftmin = 2;
		$mpdf->SHYrightmin = 2;
		$mpdf->SHYcharmin = 2;
		$mpdf->SHYcharmax = 10;

		$this->mpdf = $mpdf;
		$this->hyphenator = new Hyphenator($mpdf);
	}

	protected function tear_down()
	{
		parent::tear_down();

		Mockery::close();
	}

	/**
	 * @dataProvider wordsProvider
	 *
	 * @param string $input
	 * @param int $ptr
	 * @param string $output
	 */
	public function testHyphenation($input, $ptr, $output)
	{
		$this->assertSame($output, $this->hyphenator->hyphenateWord($input, $ptr));
	}

	public function wordsProvider()
	{
		return [
			['disestablishmentarianism', 4, 3],
			['disestablishmentarianism', 50, 21],
			['capabilities', 5, 4],
			['animation', 5, 5],
			['http://yoursite.com', 5, -1],
			['https://yoursite.com', 5, -1],
			['www.yoursite.com', 5, -1],
			['name@mail.com', 5, -1],
			['first-name.last_name+suffix@mail.co.uk', 5, -1],
		];
	}

	/**
	 * SHYcharmin is the shortest word hyphenated, not the shortest pattern looked up, so raising it leaves longer
	 * words hyphenated at the same points
	 *
	 * @dataProvider minimumWordLengthProvider
	 *
	 * @param string $lang
	 * @param string $input
	 * @param int $ptr
	 * @param int $output
	 */
	public function testMinimumWordLengthDoesNotLimitPatternLength($lang, $input, $ptr, $output)
	{
		$this->mpdf->SHYlang = $lang;
		$this->mpdf->SHYcharmin = 5;

		$this->assertSame($output, $this->hyphenator->hyphenateWord($input, $ptr));
	}

	/**
	 * Words, how many of their characters fit on the line, and the point they break at with SHYcharmin 5
	 *
	 * @return array
	 */
	public function minimumWordLengthProvider()
	{
		return [
			'an-i-ma-tion' => ['en', 'animation', 5, 5],
			'hy-phen-ation' => ['en', 'hyphenation', 4, 2],
			'dis-establish-ment-arian-ism' => ['en', 'disestablishmentarianism', 50, 21],
			'shorter than SHYcharmin' => ['de', 'eine', 3, -1],
			'trailing comma not counted' => ['en', 'anim,', 4, -1],
			'trailing full stop not counted' => ['en', 'anim.', 4, -1],
			'several trailing marks not counted' => ['en', 'anim.,', 5, -1],
		];
	}

	/**
	 * The hyphenation point counts every quotation mark opening a word
	 */
	public function testSeveralOpeningQuotationMarks()
	{
		$this->assertSame(7, $this->hyphenator->hyphenateWord('"\'animation', 50));
	}

	/**
	 * Every point a word may be hyphenated at: patterns holding letters such as ü put their values between the right
	 * letters, where patterns overlap the highest value decides, and single-letter patterns such as Italian 1b count
	 *
	 * @dataProvider hyphenationPointsProvider
	 *
	 * @param string $lang
	 * @param string $input
	 * @param string $output
	 */
	public function testHyphenationPoints($lang, $input, $output)
	{
		$this->mpdf->SHYlang = $lang;

		$this->assertSame($output, $this->markHyphenationPoints($input));
	}

	/**
	 * Words and every point they may be hyphenated at
	 *
	 * @return array
	 */
	public function hyphenationPointsProvider()
	{
		return [
			'multibyte pattern ü' => ['de', 'Frühstück', 'Früh-stück'],
			'multibyte pattern ä' => ['de', 'Spätherbst', 'Spät-herbst'],
			'multibyte pattern ö and ß' => ['de', 'Übergrößenträger', 'Über-grö-ßen-trä-ger'],
			'highest value wins' => ['de', 'Bergsteigerdorf', 'Berg-stei-ger-dorf'],
			'highest value wins before é' => ['de', 'Museumscafé', 'Mu-se-ums-ca-fé'],
			'highest value wins in ren' => ['de', 'Silbentrennung', 'Sil-ben-tren-nung'],
			'highest value wins in English' => ['en', 'hyphenation', 'hy-phen-ation'],
			'single-letter pattern in Italian' => ['it', 'bicicletta', 'bi-ci-clet-ta'],
			'single-letter pattern in Spanish' => ['es', 'biblioteca', 'bi-blio-te-ca'],
			'single-letter pattern in Polish' => ['pl', 'samochodu', 'sa-mo-cho-du'],
			'single-letter pattern in Russian' => ['ru', 'компьютер', 'ком-пью-тер'],
			'single-letter pattern in French' => ['fr', 'bijou', 'bi-jou'],
			'single-letter pattern in Swedish' => ['sv', 'byxor', 'byx-or'],
		];
	}

	/**
	 * Mark every point the hyphenator allows in a word with a hyphen
	 *
	 * @param string $word
	 *
	 * @return string
	 */
	private function markHyphenationPoints($word)
	{
		$points = [];
		for ($ptr = mb_strlen($word, 'UTF-8'); $ptr > 0; $ptr--) {
			$point = $this->hyphenator->hyphenateWord($word, $ptr);
			if ($point > 0) {
				$points[$point] = true;
			}
		}

		krsort($points);
		foreach (array_keys($points) as $point) {
			$word = mb_substr($word, 0, $point, 'UTF-8') . '-' . mb_substr($word, $point, null, 'UTF-8');
		}

		return $word;
	}

}
