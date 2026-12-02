<?php

namespace Mpdf;

/**
 * Records the HTTP headers Output() sends instead of sending them.
 *
 * The CLI SAPI that runs the tests drops every header() call, and headers_list() is empty there.
 */
class HeaderRecordingMpdf extends Mpdf
{

	/**
	 * @var string[]
	 */
	public $sentHeaders = [];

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
