<?php

namespace Mpdf\Image;

use Mockery;
use Mpdf\CssManager;
use Mpdf\Color\ColorConverter;
use Mpdf\Language\LanguageToFont;
use Mpdf\Language\ScriptToLanguage;
use Mpdf\Mpdf;
use Mpdf\Otl;
use Mpdf\SizeConverter;

class SvgTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * @var \Mpdf\Image\Svg
	 */
	private $svg;

	private $sizeConverter;

	private $colorConverter;

	protected function set_up()
	{
		parent::set_up();

		$mpdf = Mockery::mock(Mpdf::class);

		$mpdf->shouldIgnoreMissing();
		$mpdf->shouldReceive('AddExtGState')->andReturn(1);

		$mpdf->img_dpi = 72;
		$mpdf->PDFAXwarnings = [];

		$otl = Mockery::mock(Otl::class);
		$cssManager = Mockery::mock(CssManager::class);
		$imageProcessor = Mockery::mock(ImageProcessor::class);
		$this->sizeConverter = Mockery::mock(SizeConverter::class);
		$this->colorConverter = Mockery::mock(ColorConverter::class);
		$languageToFontInterface = Mockery::mock(LanguageToFont::class);
		$scriptToLanguageInterface = Mockery::mock(ScriptToLanguage::class);

		$this->svg = new Svg(
			$mpdf,
			$otl,
			$cssManager,
			$imageProcessor,
			$this->sizeConverter,
			$this->colorConverter,
			$languageToFontInterface,
			$scriptToLanguageInterface
		);
	}

	protected function tear_down()
	{
		parent::tear_down();

		Mockery::close();
	}

	/**
	 * Arc flags written without separators, as in "a5 5 0 0110 5", draw the same arcs as flags set apart by spaces,
	 * and a short arc or a flag other than 0 or 1 drops the rest of the command (mpdf/mpdf#2262)
	 *
	 * @dataProvider arcArgumentsProvider
	 *
	 * @param string $expected
	 * @param string $actual
	 */
	public function testArcArgumentsAreReadLikeTheirSpacedForm($expected, $actual)
	{
		$this->sizeConverter->shouldReceive('convert')->andReturn(52.9);
		$this->colorConverter->shouldReceive('convert')->andReturn(0);

		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200"><path d="%s"/></svg>';

		$this->assertSame(
			$this->svg->ImageSVG(sprintf($svg, $expected))['data'],
			$this->svg->ImageSVG(sprintf($svg, $actual))['data']
		);
	}

	/**
	 * Pairs of path data that draw the same thing: the spaced form, then the form under test
	 *
	 * @return array
	 */
	public static function arcArgumentsProvider()
	{
		return [
			'repeated compact flags' => ['M5 5 a10 10 0 0 1 10 5 10 10 0 0 1 10 5 10 10 0 0 1 10 5', 'M5 5 a10 10 0 0110 5 10 10 0 0110 5 10 10 0 0110 5'],
			'the SVG specification example' => ['M0 0 a25 25 -30 0 1 50 -25', 'M0 0 a25 25 -30 0150-25'],
			'absolute compact flags' => ['M0 0 A10 10 0 0 1 10 5', 'M0 0 A10 10 0 0110 5'],
			'commas' => ['M0 0 a10 10 0 0 1 10 5', 'M0 0 a10,10,0,0,1,10,5'],
			'exponents' => ['M0 0 a10 10 0 0 1 10 5', 'M0 0 a1e1 1e1 0 0 1 10 5'],
			'a decimal point starting a number' => ['M0 0 a10 10 0 0 1 10.5 .5', 'M0 0 a10 10 0 0 1 10.5.5'],
			'too few arguments' => ['M0 0', 'M0 0 a10 10'],
			'no coordinates' => ['M0 0', 'M0 0 a10 10 0 0 1'],
			'no flags' => ['M0 0', 'M0 0 A10 10 0'],
			'a short arc after a whole one' => ['M0 0 a10 10 0 0 1 10 5', 'M0 0 a10 10 0 0 1 10 5 10 10 0'],
			'a second arc with no coordinates' => ['M0 0 a10 10 0 0 1 10 5', 'M0 0 a10 10 0 0 1 10 5 8 9 0 0 1'],
			'a short arc command after a whole one' => ['M0 0 a10 10 0 0 1 10 5', 'M0 0 a10 10 0 0 1 10 5 a0 10'],
			'a flag of 2' => ['M0 0', 'M0 0 a10 10 0 2 1 10 5'],
			'a flag of 0.0' => ['M0 0', 'M0 0 a10 10 0 0.0 1 10 5'],
			'a flag of 2 after a whole arc' => ['M0 0 a10 10 0 0 1 10 5', 'M0 0 a10 10 0 0 1 10 5 10 10 0 2 1 30 5'],
			'a flag of 5 after a compact arc' => ['M0 0 a10 10 0 0 1 10 5', 'M0 0 a10 10 0 0110 5 12 8 0 5 0 4 4'],
		];
	}

	public function testSvgImage()
	{
		$data = file_get_contents(__DIR__ . '/../../data/img/demo.svg');

		$this->sizeConverter->shouldReceive('convert')->twice()->andReturn(0);
		$this->colorConverter->shouldReceive('convert')->times(140)->andReturn(0);

		$this->svg->ImageSVG($data);
	}

	public function testLogoManageroneSvgImage()
	{
		$data = file_get_contents(__DIR__ . '/../../data/img/logo_managerone.svg');

		$this->sizeConverter->shouldReceive('convert')->times(2)->andReturn(0);
		$this->colorConverter->shouldReceive('convert')->times(1)->andReturn(0);

		$this->svg->ImageSVG($data);
	}

	public function testLogoLivingparisianSvgImage()
	{
		$data = file_get_contents(__DIR__ . '/../../data/img/logo_livingparisian.svg');

		$this->colorConverter->shouldReceive('convert')->times(28)->andReturn(0);

		$this->svg->ImageSVG($data);
	}

}
