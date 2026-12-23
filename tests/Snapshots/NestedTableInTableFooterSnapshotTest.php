<?php

namespace Snapshots;

/**
 * Tables nested in a tfoot, a thead or a tbody of a table with a tfoot are drawn in the cell they were written in,
 * wherever the tfoot is written (mpdf/mpdf#2011)
 *
 * @group snapshot
 */
class NestedTableInTableFooterSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'nested-table-in-table-footer';
	}

	/**
	 * Tables with nested tables in their header, footer and body rows, each captioned with where the nested tables
	 * should be
	 */
	public function generatePdf()
	{
		ob_start();
		?>
		<style>
			body { font-size: 9pt; }
			p.caption { margin: 4mm 0 2mm 0; font-size: 8pt; color: #606060; }
			table { border-collapse: collapse; }
			td, th { border: 0.2mm solid #1f3a93; padding: 1mm 3mm; }
			th { background-color: #c5d8f0; }
			tfoot td { background-color: #f4e9d6; }
			table.nested td { border-color: #b03030; background-color: #ffffff; }
		</style>

		<p class="caption">A table whose only row is in its tfoot, with a nested table in that row: one beige cell holding a red-bordered cell that reads "Nested in the footer".</p>
		<table>
			<tfoot><tr><td><table class="nested"><tr><td>Nested in the footer</td></tr></table></td></tr></tfoot>
		</table>

		<p class="caption">A table written as thead, tfoot, then tbody, with nested tables in the header, the footer and the second body row. Each nested table sits in the outer cell whose text names it, and the footer row is drawn last, under the body rows.</p>
		<table>
			<thead><tr><th>Header cell<table class="nested"><tr><td>Nested in the header</td></tr></table></th><th>Second header cell</th></tr></thead>
			<tfoot><tr><td>Footer cell<table class="nested"><tr><td>Nested in the footer</td></tr></table></td><td>Second footer cell</td></tr></tfoot>
			<tbody>
				<tr><td>First body row, no nested table</td><td>Second cell</td></tr>
				<tr><td>Second body row<table class="nested"><tr><td>Nested in the second body row, with longer text than the cells above</td></tr></table></td><td>Second cell</td></tr>
			</tbody>
		</table>

		<p class="caption">A table with its tfoot written after its body. The first body row is one cell across both columns; the second body row has a nested table, 100% wide, in its first column. The nested table fills only the first column of the second row, with the "Second cell" beside it, and the footer row comes last.</p>
		<table style="width: 120mm">
			<tbody>
				<tr><td colspan="2">First body row, one cell across both columns</td></tr>
				<tr><td style="width: 60mm"><table class="nested" style="width: 100%"><tr><td>Nested in the second body row</td></tr></table></td><td>Second cell</td></tr>
			</tbody>
			<tfoot><tr><td>Footer row</td><td>Second footer cell</td></tr></tfoot>
		</table>
		<?php
		$html = ob_get_clean();

		$this->mpdf = $this->createMpdf();

		$this->mpdf->WriteHTML($html);
	}

}
