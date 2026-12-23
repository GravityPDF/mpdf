<?php

namespace Mpdf;

/**
 * Table rows grouped with page-break-before: avoid or page-break-after: avoid move to the next page together
 */
class TablePageBreakTest extends BaseMpdfTest
{

	/**
	 * A 30mm row and a 40mm row grouped with page-break-before: avoid start the second page together
	 */
	public function testPageBreakBeforeAvoidKeepsRowsOfDifferentHeightsTogether()
	{
		$this->mpdf->WriteHTML('<table>
			<tr><td style="height: 220mm">Filler</td></tr>
			<tr><td style="height: 30mm">First</td></tr>
			<tr style="page-break-before: avoid"><td style="height: 40mm">Second</td></tr>
			<tr><td>After</td></tr>
		</table>');

		$this->assertStringContainsString('Filler', $this->mpdf->pages[1]);
		$this->assertStringContainsString('First', $this->mpdf->pages[2]);
		$this->assertStringContainsString('Second', $this->mpdf->pages[2]);
	}

	/**
	 * A 30mm row and a 40mm row grouped with page-break-after: avoid start the second page together
	 */
	public function testPageBreakAfterAvoidKeepsRowsOfDifferentHeightsTogether()
	{
		$this->mpdf->WriteHTML('<table>
			<tr><td style="height: 220mm">Filler</td></tr>
			<tr style="page-break-after: avoid"><td style="height: 30mm">First</td></tr>
			<tr><td style="height: 40mm">Second</td></tr>
			<tr><td>After</td></tr>
		</table>');

		$this->assertStringContainsString('Filler', $this->mpdf->pages[1]);
		$this->assertStringContainsString('First', $this->mpdf->pages[2]);
		$this->assertStringContainsString('Second', $this->mpdf->pages[2]);
	}

}
