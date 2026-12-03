<?php

namespace Issues;

use Mpdf\Container\SimpleContainer;
use Mpdf\Http\ClientInterface;
use Mpdf\PageStreams;
use Mpdf\PsrHttpMessageShim\Response;

/**
 * A stylesheet on this site that can't be fetched over HTTP is read from under the document root, and one on another
 * site never is
 */
class Issue2244Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	use PageStreams;

	/**
	 * The files set_up() writes, each colouring paragraphs red
	 */
	const FILES = ['site/style.css', 'site/style.php', 'outside.css'];

	/**
	 * A folder holding the document root and a stylesheet outside it
	 *
	 * @var string
	 */
	private $dir;

	/**
	 * $_SERVER as it was before the test
	 *
	 * @var array
	 */
	private $server;

	/**
	 * A site at example.test whose document root holds a stylesheet and a script that each colour paragraphs red, with
	 * a third copy just outside the root
	 */
	protected function set_up()
	{
		parent::set_up();

		$this->server = $_SERVER;

		$this->dir = sys_get_temp_dir() . '/mpdf_issue2244_' . uniqid('', true);
		mkdir($this->dir . '/site', 0777, true);
		foreach (self::FILES as $file) {
			file_put_contents($this->dir . '/' . $file, 'p { color: #cc0000; }');
		}

		$_SERVER['HTTP_HOST'] = 'example.test';
		$_SERVER['SCRIPT_NAME'] = '/index.php';
		$_SERVER['DOCUMENT_ROOT'] = $this->dir . '/site';
	}

	/**
	 * Remove the folder and put $_SERVER back
	 */
	protected function tear_down()
	{
		$_SERVER = $this->server;

		foreach (self::FILES as $file) {
			unlink($this->dir . '/' . $file);
		}

		rmdir($this->dir . '/site');
		rmdir($this->dir);

		parent::tear_down();
	}

	/**
	 * With no base path, the document is on this site, so its stylesheet is read from under the document root
	 */
	public function testStylesheetOnThisSiteIsReadFromTheDocumentRoot()
	{
		$this->assertTrue($this->paintsRed('<link rel="stylesheet" href="https://example.test/style.css"><p>Styled text</p>'));
	}

	/**
	 * A base path naming this site's host is on this site too
	 */
	public function testStylesheetUnderABasePathOnThisSiteIsReadFromTheDocumentRoot()
	{
		$this->assertTrue($this->paintsRed('<base href="https://example.test/docs/"><link rel="stylesheet" href="/style.css"><p>Styled text</p>'));
	}

	/**
	 * A base path on another site makes the stylesheet that site's, which a file on this one must not stand in for
	 */
	public function testStylesheetOnAnotherSiteIsNotReadFromTheDocumentRoot()
	{
		$this->assertFalse($this->paintsRed('<base href="https://cdn.other.test/"><link rel="stylesheet" href="https://cdn.other.test/style.css"><p>Unstyled text</p>'));
	}

	/**
	 * A stylesheet linked from another site is that site's, even with the base path on this one
	 */
	public function testStylesheetLinkedFromAnotherSiteIsNotReadFromTheDocumentRoot()
	{
		$this->assertFalse($this->paintsRed('<link rel="stylesheet" href="https://cdn.other.test/style.css"><p>Unstyled text</p>'));
	}

	/**
	 * A script serving CSS is not read from disk, as its source is not the CSS it would serve
	 */
	public function testStylesheetServedByAScriptIsNotReadFromTheDocumentRoot()
	{
		$this->assertFalse($this->paintsRed('<link rel="stylesheet" href="https://example.test/style.php?ver=2"><p>Unstyled text</p>'));
	}

	/**
	 * A path climbing out of the document root is not followed there
	 */
	public function testStylesheetOutsideTheDocumentRootIsNotRead()
	{
		$this->assertFalse($this->paintsRed('<link rel="stylesheet" href="https://example.test/a/../../outside.css"><p>Unstyled text</p>'));
	}

	/**
	 * Whether the HTML paints text in the stylesheet's red, its stylesheet request answered with a server error
	 *
	 * @param string $html
	 *
	 * @return bool
	 */
	private function paintsRed($html)
	{
		$httpClient = $this->getMockBuilder(ClientInterface::class)->getMock();
		$httpClient->expects($this->once())
			->method('sendRequest')
			->willReturn(new Response(500));

		$mpdf = $this->mpdf([], new SimpleContainer(['httpClient' => $httpClient]));
		$mpdf->WriteHTML($html);

		return strpos($this->output($mpdf), '0.800 0.000 0.000 rg') !== false;
	}
}
