<?php

namespace Issues;

class Issue2013Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * A table whose rows all avoid a break before them fills each page and breaks anyway, rather than giving each row a
	 * page of its own
	 */
	public function testPdfTableBreakAvoidTooMuch()
	{
		// test case: spill items that take about a bit more than half a page, no page-break-avoid would fit them on two pages, with page-break it will be three
		$mpdf = new \Mpdf\Mpdf();
		$html = '';
		$itemsPerTwothirdsPage = 28;
		for ($i = 0; $i < 5*$itemsPerTwothirdsPage; $i++) {
			$html .= '<tr style="page-break-before: avoid; background: lime;"><td>content</td></tr>';
		}
		$mpdf->WriteHTML('<html><body><h1>Test</h1>
		<table>'.$html.'</table>
		</html>');

		// without the bugfix, it would produce 98 pages, with the bugfix: 7
		$this->assertEquals(7, $mpdf->page);
	}

}
