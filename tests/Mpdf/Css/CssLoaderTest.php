<?php

namespace Mpdf\Css;

use Mpdf\AssetFetcher;
use Mpdf\Cache;
use Mpdf\Exception\AssetFetchingException;
use Mpdf\CssMode;
use Mpdf\Mpdf;
use Mpdf\MpdfException;
use Mpdf\SizeConverter;
use Psr\Log\NullLogger;

class CssLoaderTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{
	private $mpdf;
	private $assetFetcher;
	private $cache;

	/**
	 * @var CssLoader
	 */
	private $cssLoader;

	/**
	 * $_SERVER['DOCUMENT_ROOT'] before the test, put back after it
	 *
	 * @var string|null
	 */
	private $documentRoot;

	protected function set_up()
	{
		parent::set_up();

		$this->documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : null;

		$this->mpdf = new Mpdf();
		$this->mpdf->basepathIsLocal = true;
		$this->mpdf->basepath = 'https://assets.test/';
		$_SERVER['DOCUMENT_ROOT'] = '/srv/site';

		$this->assetFetcher = $this->getMockBuilder(AssetFetcher::class)
			->disableOriginalConstructor()
			->getMock();

		$this->cache = $this->getMockBuilder(Cache::class)
			->disableOriginalConstructor()
			->getMock();

		$sizeConverter = new SizeConverter($this->mpdf->dpi, $this->mpdf->default_font_size, $this->mpdf, new NullLogger());
		$mediaQueryProcessor = new MediaQueryProcessor($this->mpdf, $sizeConverter);
		$this->cssLoader = new CssLoader($this->mpdf, $this->assetFetcher, $this->cache, $mediaQueryProcessor);
	}

	public function tear_down()
	{
		$_SERVER['DOCUMENT_ROOT'] = $this->documentRoot;
		unset($this->mpdf, $this->cssLoader, $this->assetFetcher, $this->cache);
		parent::tear_down();
	}

	/**
	 * With a local base path, a stylesheet refused at its resolved path is still looked for under the document root
	 */
	public function testARefusedStylesheetIsStillLookedForUnderTheDocumentRoot()
	{
		$this->assetFetcher->expects($this->exactly(2))
			->method('fetchDataFromPath')
			->willReturnCallback(function ($path) {
				if ($path === 'https://assets.test/css/style.css') {
					throw new AssetFetchingException('refused');
				}

				return $path === '/srv/site/css/style.css' ? 'body { color: red; }' : '';
			});

		$this->assertSame('body { color: red; }', $this->cssLoader->loadStylesheet('https://assets.test/css/style.css'));
	}

	/**
	 * With debug on, a stylesheet refused at every path throws
	 */
	public function testARefusedStylesheetThrowsWithDebugOn()
	{
		$this->mpdf->debug = true;
		$this->assetFetcher->method('fetchDataFromPath')->willThrowException(new AssetFetchingException('refused'));

		$this->expectException(MpdfException::class);
		$this->expectExceptionMessage('refused');

		$this->cssLoader->loadStylesheet('style.css');
	}

	public function testLoadStylesheetSuccess()
	{
		$this->assetFetcher->expects($this->once())
			->method('fetchDataFromPath')
			->with('style.css')
			->willReturn('body { color: red; }');

		$css = $this->cssLoader->loadStylesheet('style.css');
		$this->assertEquals('body { color: red; }', $css);
	}

	/**
	 * With a local base path, a stylesheet missing at its resolved path is looked for under the document root
	 */
	public function testLoadStylesheetRetry()
	{
		$this->assetFetcher->expects($this->exactly(2))
			->method('fetchDataFromPath')
			->withConsecutive(['https://assets.test/style.css'], ['/srv/site/style.css'])
			->willReturnOnConsecutiveCalls(false, 'body { color: blue; }');

		$this->assertEquals('body { color: blue; }', $this->cssLoader->loadStylesheet('https://assets.test/style.css'));
	}

	/**
	 * With a base path on another site, a stylesheet missing or refused is fetched once and never looked for under the
	 * document root
	 *
	 * @dataProvider refusals
	 *
	 * @param bool $refused
	 */
	public function testAStylesheetUnderARemoteBasePathIsFetchedOnce($refused)
	{
		$this->mpdf->basepathIsLocal = false;

		$fetch = $this->assetFetcher->expects($this->once())
			->method('fetchDataFromPath')
			->with('https://assets.test/style.css');

		if ($refused) {
			$fetch->willThrowException(new AssetFetchingException('refused'));
		} else {
			$fetch->willReturn('');
		}

		$this->assertSame('', $this->cssLoader->loadStylesheet('https://assets.test/style.css'));
	}

	/**
	 * A stylesheet missing, and one refused
	 *
	 * @return array[]
	 */
	public function refusals()
	{
		return [
			'missing' => [false],
			'refused' => [true],
		];
	}

	/**
	 * With debug on, a stylesheet whose server answers with an error is still read from under the document root
	 */
	public function testAnErrorResponseWithDebugOnStillLooksUnderTheDocumentRoot()
	{
		$this->mpdf->debug = true;

		$this->assetFetcher->expects($this->exactly(2))
			->method('fetchDataFromPath')
			->willReturnCallback(function ($path) {
				if ($path === 'https://assets.test/style.css') {
					throw new MpdfException('Non-OK HTTP response "500"');
				}

				return 'body { color: red; }';
			});

		$this->assertSame('body { color: red; }', $this->cssLoader->loadStylesheet('https://assets.test/style.css'));
	}

	/**
	 * With debug on, the error response is still thrown when the document root has no copy either
	 */
	public function testAnErrorResponseWithDebugOnThrowsWhenTheDocumentRootHasNoCopy()
	{
		$this->mpdf->debug = true;

		$this->assetFetcher->expects($this->exactly(2))
			->method('fetchDataFromPath')
			->willReturnCallback(function ($path) {
				if ($path === 'https://assets.test/style.css') {
					throw new MpdfException('Non-OK HTTP response "500"');
				}

				return '';
			});

		$this->expectException(MpdfException::class);
		$this->expectExceptionMessage('Non-OK HTTP response "500"');

		$this->cssLoader->loadStylesheet('https://assets.test/style.css');
	}

	/**
	 * A stylesheet that is not one of this site's .css files is fetched once, even under a local base path: one on
	 * another host, a script, or one whose path climbs out of the document root
	 *
	 * @dataProvider pathsNotUnderTheDocumentRoot
	 *
	 * @param string $path
	 */
	public function testAStylesheetNotUnderTheDocumentRootIsFetchedOnce($path)
	{
		$this->assetFetcher->expects($this->once())
			->method('fetchDataFromPath')
			->with($path)
			->willReturn('');

		$this->assertSame('', $this->cssLoader->loadStylesheet($path));
	}

	/**
	 * Stylesheet URLs with no file under the document root
	 *
	 * @return array[]
	 */
	public function pathsNotUnderTheDocumentRoot()
	{
		return [
			'another host' => ['https://cdn.other.test/style.css'],
			'script' => ['https://assets.test/style.php'],
			'parent folder' => ['https://assets.test/css/../../style.css'],
			'encoded parent folder' => ['https://assets.test/css/%2e%2e/%2e%2e/style.css'],
		];
	}

	public function testExtractExternalStylesheetUrls()
	{
		$html = '
			<link rel="stylesheet" href="style1.css">
			<link href="style2.css" rel="stylesheet">
			<style>@import url(style3.css);</style>
			<style>@import "style4.css";</style>
		';

		$urls = $this->externalStylesheetUrls($html);

		$this->assertCount(4, $urls);
		$this->assertContains('style1.css', $urls);
		$this->assertContains('style2.css', $urls);
		$this->assertContains('style3.css', $urls);
		$this->assertContains('style4.css', $urls);
	}

	/**
	 * An @import in a <style> block is loaded when its media query list matches print, whatever its URL ends in, and
	 * whether or not a layer() or supports() condition comes first, unless that condition is negated
	 */
	public function testExtractExternalStylesheetUrlsMatchesEachImportsMediaQueryList()
	{
		$html = '<style>
			@import url(screen.css) screen;
			@import url("print.css") print;
			@import \'wide.css\' (min-width: 768px);
			@import "narrow.css" (max-width: 600px);
			@import url(https://fonts.googleapis.com/css2?family=Roboto&display=swap);
			@import url(/theme) layer(base) supports(display: grid) print;
			@import url(layered.css) layer screen;
			@import url(fallback.css) supports(not (display: grid));
			@import url( spaced.css );
		</style>
		<p>@import "text.css";</p>';

		$this->assertSame(
			['print.css', 'wide.css', 'https://fonts.googleapis.com/css2?family=Roboto&display=swap', '/theme', 'spaced.css'],
			$this->externalStylesheetUrls($html)
		);
	}

	/**
	 * In cssMode legacy an @import in a <style> block is loaded when its URL ends in .css, whatever follows it, with
	 * those written as url() first. One in body text is not
	 */
	public function testExtractExternalStylesheetUrlsLoadsEachCssFileInLegacyMode()
	{
		$this->mpdf->cssMode = CssMode::LEGACY;
		$html = '<style>
			@import url(screen.css) screen;
			@import url("print.css") print;
			@import \'wide.css\' (min-width: 768px);
			@import "narrow.css" (max-width: 600px);
			@import url(https://fonts.googleapis.com/css2?family=Roboto&display=swap);
			@import url(/theme) layer(base) supports(display: grid) print;
			@import url(layered.css) layer screen;
			@import url(fallback.css) supports(not (display: grid));
			@import url(versioned.css?v=2) print;
			@import url( spaced.css );
		</style>
		<style>@import "second.css"; @import url(\'third.css\');</style>
		<p>@import "text.css";</p>';

		$this->assertSame(
			['screen.css', 'print.css', 'layered.css', 'fallback.css', 'versioned.css?v=2', 'third.css', 'wide.css', 'narrow.css', 'second.css'],
			$this->externalStylesheetUrls($html)
		);
	}

	/**
	 * Only an @import among a stylesheet's rules is loaded: not one in a comment, a string or a block, and not one
	 * after a block left open. The same holds in cssMode legacy, which does not load the URL without .css
	 */
	public function testExtractExternalStylesheetUrlsReadsOnlyImportRules()
	{
		$html = '<style>
			/* @import url(commented.css); */
			@import url(https://fonts.example/css2?family=Inter:wght@300;400&display=swap);
			p { font-family: "@import url(string.css);"; }
			@media print { @import url(nested.css); }
			@import url(after.css);
		</style>
		<style>h1 { color: red</style>
		<style>@import url(next.css);</style>';

		$this->assertSame(
			['https://fonts.example/css2?family=Inter:wght@300;400&display=swap', 'after.css', 'next.css'],
			$this->externalStylesheetUrls($html)
		);

		$this->mpdf->cssMode = CssMode::LEGACY;
		$this->assertSame(['after.css', 'next.css'], $this->externalStylesheetUrls($html));
	}

	/**
	 * An @import in a loaded stylesheet is queued relative to that stylesheet when its media query list matches, in
	 * either form, and not when it is in a comment
	 */
	public function testProcessExternalCssImportsSkipsACommentedImport()
	{
		$externalCss = [];
		$count = 0;

		$this->cssLoader->processExternalCssImports(
			'/* @import "old.css"; */ @import "base.css"; p { color: red; }',
			'http://example.com/css/main.css',
			$externalCss,
			$count
		);

		$this->assertSame(['http://example.com/css/base.css'], $externalCss);
	}

	/**
	 * An @import in a loaded stylesheet is queued relative to that stylesheet when its media query list matches, in
	 * either form
	 */
	public function testProcessExternalCssImportsQueuesImportsThatMatch()
	{
		$externalCss = [];
		$count = 0;

		$this->cssLoader->processExternalCssImports(
			'@import "base.css"; @import url(screen.css) screen; @import url(print.css) print; p { color: red; }',
			'http://example.com/css/main.css',
			$externalCss,
			$count
		);

		$this->assertSame(['http://example.com/css/base.css', 'http://example.com/css/print.css'], $externalCss);
		$this->assertSame(2, $count);
	}

	/**
	 * In cssMode legacy an @import in a loaded stylesheet is queued when it is written as url(), whatever follows it,
	 * and not when it is a string or in a comment
	 */
	public function testProcessExternalCssImportsQueuesEachUrlInLegacyMode()
	{
		$this->mpdf->cssMode = CssMode::LEGACY;
		$externalCss = [];
		$count = 0;

		$this->cssLoader->processExternalCssImports(
			'/* @import url(old.css); */ @import "base.css"; @import url(screen.css) screen; @import url(print.css) print; p { color: red; }',
			'http://example.com/css/main.css',
			$externalCss,
			$count
		);

		$this->assertSame(['http://example.com/css/screen.css', 'http://example.com/css/print.css'], $externalCss);
		$this->assertSame(2, $count);
	}

	/**
	 * The <style> blocks are taken out and the <link> tags left. The linked stylesheets come first, a <link> in a
	 * <style> block's text among them, then the imported ones
	 */
	public function testCollectStylesheets()
	{
		$this->mpdf->SetBasePath('http://example.com/dir/');
		$html = '<link title="a > b" href="first.css" rel="stylesheet">'
			. '<style title="a > b">@import url(imported.css); p { background: url(bg.png); }</style>'
			. '<p title="<style>p { color: red; }</style>">Text</p>'
			. '<style>/* <link rel="stylesheet" href="inner.css"> */ h1 { color: red; }</STYLE>'
			. '<link rel="icon" href="icon.ico">'
			. '<style media="print" title="<link rel=stylesheet href=hidden.css>">'
			. '<link rel=stylesheet href=last.css>';

		list($html, $urls, $styles) = $this->cssLoader->collectStylesheets($html);

		$this->assertSame(
			'<link title="a > b" href="first.css" rel="stylesheet"><p title="<style>p { color: red; }</style>">Text</p>'
			. '<link rel="icon" href="icon.ico"><style media="print" title="<link rel=stylesheet href=hidden.css>">'
			. '<link rel=stylesheet href=last.css>',
			$html
		);
		$this->assertSame(['first.css', 'inner.css', 'last.css', 'imported.css'], $urls);
		$this->assertSame(
			[
				'@import url(imported.css); p { background: url(http://example.com/dir/bg.png); }',
				'/* <link rel="stylesheet" href="inner.css"> */ h1 { color: red; }',
			],
			$styles
		);
	}

	/**
	 * HTML with neither a <style> nor a <link> is returned as it is, with no stylesheets
	 */
	public function testCollectStylesheetsWithoutStylesheets()
	{
		$this->assertSame(['<p>Text</p>', [], []], $this->cssLoader->collectStylesheets('<p>Text</p>'));
	}

	/**
	 * The URLs of the external stylesheets HTML loads
	 *
	 * @param string $html
	 * @return string[]
	 */
	private function externalStylesheetUrls($html)
	{
		list(, $urls) = $this->cssLoader->collectStylesheets($html);

		return $urls;
	}

	public function testResolveBackgroundUrls()
	{
		$css = 'body { background: url(images/bg.jpg); }';
		$basePath = 'http://example.com/assets/';
		$resolved = $this->cssLoader->resolveBackgroundUrls($css, $basePath);

		$this->assertStringContainsString('url(http://example.com/assets/images/bg.jpg)', $resolved);
	}

	public function testProcessDataUriImages()
	{
		$css = 'div { background-image: url(data:image/png;base64,ABCDEF); }';
		
		$this->cache->expects($this->once())
			->method('write')
			->willReturn('temp/file.png');

		$processed = $this->cssLoader->processDataUriImages($css);

		$this->assertEquals('div { background-image: url("temp/file.png"); }', $processed);
	}
}
