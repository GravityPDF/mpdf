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
	 * The folder standing in for the document root
	 *
	 * @var string
	 */
	private $docRoot;

	/**
	 * $_SERVER as it was before the test
	 *
	 * @var array
	 */
	private $server;

	/**
	 * A document root holding a stylesheet that colours paragraphs red, for a site at example.test
	 */
	protected function set_up()
	{
		parent::set_up();

		$this->server = $_SERVER;

		$this->docRoot = sys_get_temp_dir() . '/mpdf_issue2244_' . uniqid('', true);
		mkdir($this->docRoot, 0777, true);
		file_put_contents($this->docRoot . '/style.css', 'p { color: #cc0000; }');

		$_SERVER['HTTP_HOST'] = 'example.test';
		$_SERVER['DOCUMENT_ROOT'] = $this->docRoot;
	}

	/**
	 * Remove the document root and put $_SERVER back
	 */
	protected function tear_down()
	{
		$_SERVER = $this->server;

		unlink($this->docRoot . '/style.css');
		rmdir($this->docRoot);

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
	 * A base path on another site makes the stylesheet that site's, which a file on this one must not stand in for
	 */
	public function testStylesheetOnAnotherSiteIsNotReadFromTheDocumentRoot()
	{
		$this->assertFalse($this->paintsRed('<base href="https://cdn.other.test/"><link rel="stylesheet" href="https://cdn.other.test/style.css"><p>Unstyled text</p>'));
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
