<?php

namespace Issues;

use Mpdf\Mpdf;
use Mpdf\PageStreams;

class Issue1822Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	use PageStreams;

	/**
	 * A block element between a table row and its first cell must not read
	 * a cell that does not exist yet.
	 */
	public function testDivBetweenTableRowAndCellDoesNotAccessUndefinedCell()
	{
		$this->assertDrawsSilently(function (Mpdf $mpdf) {
			$mpdf->WriteHTML('<table border="1"><tr><div><td>A</td></div></tr></table>');
		}, ['mode' => 'utf-8']);
	}

}
