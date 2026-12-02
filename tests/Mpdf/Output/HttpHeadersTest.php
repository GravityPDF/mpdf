<?php

namespace Mpdf\Output;

use Mpdf\Mpdf;
use Mpdf\MpdfException;

/**
 * The headers a PDF is sent to the browser with, from Output() and OverWrite().
 */
class HttpHeadersTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * @var string[]
	 */
	private $files = [];

	/**
	 * Deletes the source documents the tests wrote, and forgets the server name OverWrite() was given.
	 */
	protected function tear_down()
	{
		foreach ($this->files as $file) {
			unlink($file);
		}

		$this->files = [];
		unset($_SERVER['SERVER_NAME']);

		parent::tear_down();
	}

	/**
	 * Output() sends the same headers inline and as a download, and no cache may store either.
	 *
	 * @param string $destination
	 * @param string $disposition
	 *
	 * @dataProvider destinationProvider
	 */
	public function testOutputKeepsThePdfOutOfEveryCache($destination, $disposition)
	{
		$mpdf = new Mpdf(['mode' => 'c']);
		$headers = $this->recordHeaders($mpdf);
		$mpdf->WriteHTML('<p>Hello</p>');

		ob_start();
		$mpdf->Output('doc.pdf', $destination);
		ob_end_clean();

		$this->assertCacheHeaders($headers->sentHeaders, $disposition);
	}

	/**
	 * OverWrite() sends the same headers as Output().
	 *
	 * @param string $destination
	 * @param string $disposition
	 *
	 * @dataProvider destinationProvider
	 */
	public function testOverWriteKeepsThePdfOutOfEveryCache($destination, $disposition)
	{
		$mpdf = new Mpdf(['mode' => 'c']);
		$headers = $this->recordHeaders($mpdf);
		$_SERVER['SERVER_NAME'] = 'localhost';

		ob_start();
		$mpdf->OverWrite($this->sourceFile(), ['Hello'], ['Howdy'], $destination, 'doc.pdf');
		ob_end_clean();

		$this->assertCacheHeaders($headers->sentHeaders, $disposition);
	}

	/**
	 * The destinations that send a PDF to the browser, and the disposition each sends it with.
	 *
	 * @return array
	 */
	public function destinationProvider()
	{
		return [
			'inline' => [Destination::INLINE, 'inline'],
			'download' => [Destination::DOWNLOAD, 'attachment'],
		];
	}

	/**
	 * Once output has begun no header can be sent, so none is tried and the PDF is not sent either.
	 *
	 * Only in debug mode does the message say where output began, as the path is the server's own.
	 *
	 * @param bool $debug
	 * @param string $expected
	 *
	 * @dataProvider debugProvider
	 */
	public function testNothingIsSentOnceOutputHasBegun($debug, $expected)
	{
		$headers = new RecordingHttpHeaders();
		$headers->outputBegun = true;

		try {
			$headers->send('attachment', 'doc.pdf', 100, true, $debug);
			$this->fail('The headers were sent after output had begun');
		} catch (MpdfException $e) {
			$this->assertSame($expected, $e->getMessage());
		}

		$this->assertSame([], $headers->sentHeaders);
	}

	/**
	 * Debug mode off and on, and the message each gives once output has begun.
	 *
	 * @return array
	 */
	public function debugProvider()
	{
		return [
			'debug off' => [false, 'Data has already been sent to output, unable to output PDF file'],
			'debug on' => [true, 'Data has already been sent to output (test.php at line 1), unable to output PDF file'],
		];
	}

	/**
	 * From the command line no headers are sent, so a PDF can follow what the script printed, from
	 * Output() and from OverWrite() alike.
	 */
	public function testFromTheCommandLineThePdfFollowsWhatTheScriptPrinted()
	{
		if (!headers_sent()) {
			$this->markTestSkipped('The test runner has printed nothing, so output has not begun');
		}

		$mpdf = new Mpdf(['mode' => 'c']);
		$mpdf->WriteHTML('<p>Hello</p>');

		ob_start();
		$mpdf->Output('doc.pdf', Destination::DOWNLOAD);
		$output = ob_get_clean();

		ob_start();
		(new Mpdf(['mode' => 'c']))->OverWrite($this->sourceFile(), ['Hello'], ['Howdy'], Destination::DOWNLOAD, 'doc.pdf');
		$overWrite = ob_get_clean();

		$this->assertStringStartsWith('%PDF-', $output);
		$this->assertStringStartsWith('%PDF-', $overWrite);
	}

	/**
	 * OverWrite() refuses too, as Output() always has, rather than send the PDF without its headers.
	 */
	public function testOverWriteSendsNothingOnceOutputHasBegun()
	{
		$mpdf = new Mpdf(['mode' => 'c']);
		$this->recordHeaders($mpdf)->outputBegun = true;

		ob_start();

		try {
			$mpdf->OverWrite($this->sourceFile(), ['Hello'], ['Howdy'], Destination::DOWNLOAD, 'doc.pdf');
			$this->fail('The PDF was sent after output had begun');
		} catch (MpdfException $e) {
			$this->assertSame('', ob_get_contents());
		} finally {
			ob_end_clean();
		}
	}

	/**
	 * The length is left out when the client accepts a compressed response, which the server may give it.
	 */
	public function testTheLengthIsLeftOutWhenTheResponseMayBeCompressed()
	{
		$this->assertContains('Content-Length: 100', $this->headersFor('doc.pdf'));

		$_SERVER['HTTP_ACCEPT_ENCODING'] = 'gzip';

		try {
			$headers = $this->headersFor('doc.pdf');
		} finally {
			unset($_SERVER['HTTP_ACCEPT_ENCODING']);
		}

		$this->assertEmpty(preg_grep('/^Content-Length:/', $headers));
	}

	/**
	 * The file name is given as RFC 6266 describes, and as before to clients that read only filename.
	 *
	 * @param string $name
	 * @param string $expected
	 *
	 * @dataProvider fileNameProvider
	 */
	public function testTheFileNameIsGivenAsRfc6266Describes($name, $expected)
	{
		$this->assertContains('Content-Disposition: attachment; ' . $expected, $this->headersFor($name));
	}

	/**
	 * File names, and the filename parameters each is sent with.
	 *
	 * @return array
	 */
	public function fileNameProvider()
	{
		return [
			'printable ASCII is sent as before, with no filename*' => ['Invoice 42 (final).pdf', 'filename="Invoice 42 (final).pdf"'],
			'a quote no longer ends the name early' => ['say "hi".pdf', 'filename="say _hi_.pdf"; filename*=UTF-8\'\'say%20%22hi%22.pdf'],
			'a backslash is not read as an escape' => ['a\\b.pdf', 'filename="a_b.pdf"; filename*=UTF-8\'\'a%5Cb.pdf'],
			'a line break no longer stops the header being sent' => ["a\r\nb.pdf", 'filename="a__b.pdf"; filename*=UTF-8\'\'a%0D%0Ab.pdf'],
			'UTF-8 keeps its bytes in filename, as before, and is added as filename*' => ['Résumé.pdf', 'filename="Résumé.pdf"; filename*=UTF-8\'\'R%C3%A9sum%C3%A9.pdf'],
			'a name that is not UTF-8 keeps its bytes and has no filename*' => ["R\xE9sum\xE9.pdf", "filename=\"R\xE9sum\xE9.pdf\""],
		];
	}

	/**
	 * Asserts that the headers are the ones a PDF is sent with, and that no cache may store it.
	 *
	 * @param string[] $headers
	 * @param string $disposition
	 */
	private function assertCacheHeaders(array $headers, $disposition)
	{
		$names = array_map(function ($header) {
			return strtolower(strstr($header, ':', true));
		}, $headers);
		sort($names);

		$this->assertSame(
			['cache-control', 'content-disposition', 'content-length', 'content-type', 'expires', 'pragma', 'x-content-type-options', 'x-generator'],
			$names
		);
		$this->assertContains('Content-Type: application/pdf', $headers);
		$this->assertContains('Content-Disposition: ' . $disposition . '; filename="doc.pdf"', $headers);
		$this->assertContains('Cache-Control: private, no-store, max-age=0', $headers);
		$this->assertContains('Pragma: no-cache', $headers);
	}

	/**
	 * The headers a 100 byte PDF named $name is sent with as a download.
	 *
	 * @param string $name
	 *
	 * @return string[]
	 */
	private function headersFor($name)
	{
		$headers = new RecordingHttpHeaders();
		$headers->send('attachment', $name, 100, true, false);

		return $headers->sentHeaders;
	}

	/**
	 * Writes a one line document for OverWrite() to read, to be deleted after the test.
	 *
	 * @return string the file it is in
	 */
	private function sourceFile()
	{
		$source = new Mpdf(['mode' => 'c']);
		$source->WriteHTML('<p>Hello</p>');

		$file = tempnam(sys_get_temp_dir(), 'HttpHeaders');
		file_put_contents($file, $source->Output('', Destination::STRING_RETURN));
		$this->files[] = $file;

		return $file;
	}

	/**
	 * Gives $mpdf headers that are recorded instead of sent.
	 *
	 * @param \Mpdf\Mpdf $mpdf
	 *
	 * @return \Mpdf\Output\RecordingHttpHeaders
	 */
	private function recordHeaders(Mpdf $mpdf)
	{
		$headers = new RecordingHttpHeaders();

		$property = new \ReflectionProperty(Mpdf::class, 'httpHeaders');
		if (PHP_VERSION_ID < 80100) {
			$property->setAccessible(true);
		}
		$property->setValue($mpdf, $headers);

		return $headers;
	}

}
