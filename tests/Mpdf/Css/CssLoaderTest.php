<?php

namespace Mpdf\Css;

use Mpdf\AssetFetcher;
use Mpdf\Cache;
use Mpdf\Exception\AssetFetchingException;
use Mpdf\Mpdf;
use Mpdf\MpdfException;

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

		$this->cssLoader = new CssLoader($this->mpdf, $this->assetFetcher, $this->cache);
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

		$urls = $this->cssLoader->extractExternalStylesheetUrls($html);

		$this->assertCount(4, $urls);
		$this->assertContains('style1.css', $urls);
		$this->assertContains('style2.css', $urls);
		$this->assertContains('style3.css', $urls);
		$this->assertContains('style4.css', $urls);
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
