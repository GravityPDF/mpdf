<?php

namespace Mpdf\Output;

/**
 * Records the headers it would send instead of sending them.
 *
 * The CLI SAPI that runs the tests drops every header() call, and PHPUnit has printed before any test
 * runs, so headers_sent() is true there. Whether output has begun is set here instead.
 */
class RecordingHttpHeaders extends HttpHeaders
{

	/**
	 * @var string[]
	 */
	public $sentHeaders = [];

	/**
	 * @var bool
	 */
	public $outputBegun = false;

	/**
	 * Says output has begun when $outputBegun is set.
	 *
	 * @param string $file
	 * @param int $line
	 *
	 * @return bool
	 */
	protected function headersSent(&$file, &$line)
	{
		$file = 'test.php';
		$line = 1;

		return $this->outputBegun;
	}

	/**
	 * Records one header in place of sending it.
	 *
	 * @param string $header
	 */
	protected function sendHeader($header)
	{
		$this->sentHeaders[] = $header;
	}

}
