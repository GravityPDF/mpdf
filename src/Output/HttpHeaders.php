<?php

namespace Mpdf\Output;

use Mpdf\Mpdf;
use Mpdf\MpdfException;
use Mpdf\Strict;

/**
 * Sends the HTTP headers for a PDF shown in the browser or saved from it.
 */
class HttpHeaders
{

	use Strict;

	/**
	 * Sends the headers.
	 *
	 * No cache may store the PDF, as it is often made for one user; Pragma and Expires tell HTTP/1.0 caches.
	 * Content-Length is left out when the client accepts a compressed response, as it would then be wrong.
	 *
	 * @param string $disposition inline or attachment
	 * @param string $name the file name
	 * @param int $length the size of the document in bytes
	 * @param bool $exposeVersion whether X-Generator names the version of mPDF
	 * @param bool $debug whether the exception names the file and line output began at
	 *
	 * @throws \Mpdf\MpdfException when output has already begun, and the headers can no longer be sent
	 */
	public function send($disposition, $name, $length, $exposeVersion, $debug)
	{
		if ($this->headersSent($file, $line)) {
			throw new MpdfException(sprintf(
				'Data has already been sent to output%s, unable to output PDF file',
				$debug ? sprintf(' (%s at line %s)', $file, $line) : ''
			));
		}

		$this->sendHeader('Content-Type: application/pdf');
		$this->sendHeader('X-Content-Type-Options: nosniff');

		if (empty($_SERVER['HTTP_ACCEPT_ENCODING'])) {
			$this->sendHeader('Content-Length: ' . $length);
		}

		$this->sendHeader('Content-Disposition: ' . $disposition . '; ' . $this->filenameParameters($name));
		$this->sendHeader('Cache-Control: private, no-store, max-age=0');
		$this->sendHeader('Pragma: no-cache');
		$this->sendHeader('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
		$this->sendHeader('X-Generator: mPDF' . ($exposeVersion ? ' ' . Mpdf::VERSION : ''));
	}

	/**
	 * Whether output has begun, so headers can no longer be sent, setting $file and $line to where it did.
	 *
	 * The command line sends no headers, so the PDF can follow anything a script printed before it.
	 *
	 * @param string $file
	 * @param int $line
	 *
	 * @return bool
	 */
	protected function headersSent(&$file, &$line)
	{
		return PHP_SAPI !== 'cli' && headers_sent($file, $line);
	}

	/**
	 * Sends one HTTP header, unless run from the command line, which has no response to send it in.
	 *
	 * @param string $header
	 */
	protected function sendHeader($header)
	{
		if (PHP_SAPI !== 'cli') {
			header($header);
		}
	}

	/**
	 * Gives the filename parameters of Content-Disposition, as RFC 6266 describes.
	 *
	 * filename keeps the name's bytes as before, so clients that ignore filename* see no change, except that
	 * a double quote, backslash or control character, which would break the header, becomes an underscore.
	 * When filename could not carry a UTF-8 name as it is, filename* follows it with the name percent-encoded.
	 *
	 * @param string $name
	 *
	 * @return string
	 */
	private function filenameParameters($name)
	{
		$parameters = 'filename="' . preg_replace('/[\x00-\x1F\x7F"\\\\]/', '_', $name) . '"';

		if (preg_match('/[^\x20-\x7E]|["\\\\]/', $name) && preg_match('//u', $name)) {
			$parameters .= "; filename*=UTF-8''" . rawurlencode($name);
		}

		return $parameters;
	}

}
