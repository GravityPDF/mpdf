<?php

namespace Snapshots;

/**
 * Table rows grouped with page-break-before: avoid or page-break-after: avoid move to the next page together when the
 * group does not fit, whatever the heights of the rows in it (mpdf/mpdf#2284)
 *
 * @group snapshot
 */
class TableRowBreakAvoidSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'table-row-break-avoid';
	}

	/**
	 * Two tables, each starting on its own page with a tall row and then a group of a 30mm and a 40mm row that only fits
	 * on the next page, each row captioned with the page it should be on
	 */
	public function generatePdf()
	{
		ob_start();
		?>
		<style>
			body { font-size: 9pt; }
			p.caption { margin: 0 0 2mm 0; font-size: 8pt; color: #606060; }
			table { border-collapse: collapse; width: 100%; }
			td { border: 0.2mm solid #1f3a93; padding: 1mm 3mm; vertical-align: top; background-color: #eaf2fb; }
			td.filler { height: 200mm; background-color: #ffffff; }
			td.first { height: 30mm; }
			td.second { height: 40mm; background-color: #f4e9d6; }
		</style>

		<p class="caption">The third row of this table has page-break-before: avoid, so the second and third rows move to page 2 together.</p>
		<table>
			<tr><td class="filler">Page 1: filler row, alone on the page</td></tr>
			<tr><td class="first">Page 2: first row of the group (30mm), at the top of the page</td></tr>
			<tr style="page-break-before: avoid"><td class="second">Page 2: second row of the group (40mm), straight after the first</td></tr>
			<tr><td>Page 2: row after the group</td></tr>
		</table>

		<pagebreak />

		<p class="caption">The second row of this table has page-break-after: avoid, so the second and third rows move to page 4 together.</p>
		<table>
			<tr><td class="filler">Page 3: filler row, alone on the page</td></tr>
			<tr style="page-break-after: avoid"><td class="first">Page 4: first row of the group (30mm), at the top of the page</td></tr>
			<tr><td class="second">Page 4: second row of the group (40mm), straight after the first</td></tr>
			<tr><td>Page 4: row after the group</td></tr>
		</table>
		<?php
		$html = ob_get_clean();

		$this->mpdf = $this->createMpdf();

		$this->mpdf->WriteHTML($html);
	}

}
