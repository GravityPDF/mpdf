<?php

namespace Snapshots;

/**
 * Collapsed tables whose rows set a border on some sides only (mpdf/mpdf#2224, mpdf/mpdf#1623)
 *
 * @group snapshot
 */
class PartialRowBordersSnapshotTest extends Snapshot
{

	/**
	 * @return string A unique identifier / name for the snapshot
	 */
	public function getId()
	{
		return 'partial-row-borders';
	}

	/**
	 * Generate a PDF document by initializing the Mpdf object on $this->mpdf and
	 * loading it with content
	 *
	 * @return   void
	 * @internal Don't call any $this->mpdf->Output*() method
	 */
	public function generatePdf()
	{
		ob_start();
		?>
		<style>
			p.note { color: #606060; margin-bottom: 2mm; }
			table { border-collapse: collapse; margin-bottom: 8mm; }
			td { padding: 3mm 6mm; border: 0.4mm solid #000000; }
			td.red { border: 0.8mm solid #d02020; }
		</style>

		<h1>mPDF</h1>
		<h2>Row borders on some sides only</h2>

		<p class="note">The row sets a thick blue left border and nothing else. Every cell keeps its thin
			black top and bottom border; they used to be taken away.</p>
		<table>
			<tr style="border-left: 1.6mm solid #2040c0"><td>One</td><td>Two</td><td>Three</td></tr>
			<tr><td>Four</td><td>Five</td><td>Six</td></tr>
		</table>

		<p class="note">The row sets a blue left border; the cell sets a red top, right and bottom border.
			The cell keeps all three red sides and takes the blue one on the left.</p>
		<table>
			<tr style="border-left: 1.6mm solid #2040c0"><td class="red">A single cell</td></tr>
		</table>

		<p class="note">The row sets a thick blue right border and nothing else. It is drawn on the last
			cell of the row; it used to be left out.</p>
		<table>
			<tr style="border-right: 1.6mm solid #2040c0"><td>One</td><td>Two</td><td>Three</td></tr>
			<tr><td>Four</td><td>Five</td><td>Six</td></tr>
		</table>

		<p class="note">The row sets a blue left and a blue right border. Both are drawn, and the top and
			bottom borders of the cells stay black.</p>
		<table>
			<tr style="border-left: 1.6mm solid #2040c0; border-right: 1.6mm solid #2040c0"><td>One</td><td>Two</td><td>Three</td></tr>
			<tr><td>Four</td><td>Five</td><td>Six</td></tr>
		</table>

		<p class="note">The first row sets a thick blue top border and the second a thick blue bottom border,
			and nothing else. Both are drawn across every cell; they used to be left out.</p>
		<table>
			<tr style="border-top: 1.6mm solid #2040c0"><td>One</td><td>Two</td><td>Three</td></tr>
			<tr style="border-bottom: 1.6mm solid #2040c0"><td>Four</td><td>Five</td><td>Six</td></tr>
		</table>
		<?php
		$html = ob_get_clean();

		$this->mpdf = new \Mpdf\Mpdf();
		$this->mpdf->WriteHTML($html);
	}

}
