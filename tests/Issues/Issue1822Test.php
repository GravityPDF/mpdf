<?php

namespace Issues;

class Issue1822Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * A block element between a table row and its first cell must not read
	 * a cell that does not exist yet.
	 */
	public function testDivBetweenTableRowAndCellDoesNotAccessUndefinedCell()
	{
		$warnings = [];

		set_error_handler(function ($errno, $errstr) use (&$warnings) {
			$warnings[] = $errstr;

			return true;
		});

		try {
			$mpdf = new \Mpdf\Mpdf();
			$mpdf->WriteHTML('<table border="1"><tr><div><td>A</td></div></tr></table>');
			$mpdf->Output('', 'S');
		} finally {
			restore_error_handler();
		}

		$this->assertSame([], $warnings);
	}

}
