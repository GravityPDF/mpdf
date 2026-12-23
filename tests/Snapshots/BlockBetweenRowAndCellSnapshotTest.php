<?php

namespace Snapshots;

/**
 * A block element between a table row and its first cell is drawn as if it were not there, without reading a cell that
 * does not exist yet (mpdf/mpdf#1822)
 *
 * @group snapshot
 */
class BlockBetweenRowAndCellSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'block-between-row-and-cell';
	}

	/**
	 * The issue's table, with a <div> wrapped around the cells of its first row, under a caption saying how it should
	 * look
	 */
	public function generatePdf()
	{
		$this->mpdf = $this->createMpdf();

		$this->mpdf->WriteHTML('<h1 style="font-size: 13pt">A block between a table row and its cells</h1>
			<p>The first row\'s cells are wrapped in a &lt;div&gt;. The table should have two rows of two bordered cells:
			"A" and "B", then "C" and "D".</p>
			<table border="1" cellpadding="4">
				<tr><div><td>A</td><td>B</td></div></tr>
				<tr><td>C</td><td>D</td></tr>
			</table>');
	}

}
