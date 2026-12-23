<?php

namespace Snapshots;

/**
 * Text rotated by 90 degrees in a table header keeps its vertical-align where the header is repeated on the next page
 * (mpdf/mpdf#2213)
 *
 * @group snapshot
 */
class RotatedRepeatedHeaderSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'rotated-repeated-header';
	}

	/**
	 * A two-page table whose header has rotated text aligned to the top, the middle and the bottom of its cells
	 */
	public function generatePdf()
	{
		$rows = '';
		for ($i = 1; $i <= 60; $i++) {
			$rows .= '<tr><td>Row ' . $i . '</td><td></td><td></td><td></td></tr>';
		}

		$html = '<style>
			body { font-size: 9pt; }
			p.caption { margin: 0 0 2mm 0; font-size: 8pt; color: #606060; }
			table { border-collapse: collapse; }
			td, th { border: 0.2mm solid #1f3a93; padding: 1mm 3mm; }
			th { background-color: #c5d8f0; height: 30mm; }
			th.rotated { width: 8mm; text-rotate: 90; }
		</style>
		<p class="caption">The header of this table has text rotated by 90 degrees aligned to the top, the middle and the bottom of its cells. The header is drawn again at the top of page 2, with each rotated word in the same place in its cell as on page 1: "top" at the top, "middle" in the middle and "bottom" at the bottom.</p>
		<table>
			<thead>
				<tr>
					<th>Name</th>
					<th class="rotated" style="vertical-align: top">top</th>
					<th class="rotated" style="vertical-align: middle">middle</th>
					<th class="rotated" style="vertical-align: bottom">bottom</th>
				</tr>
			</thead>
			<tbody>' . $rows . '</tbody>
		</table>';

		$this->mpdf = $this->createMpdf();

		$this->mpdf->WriteHTML($html);
	}

}
