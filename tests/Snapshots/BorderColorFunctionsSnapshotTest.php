<?php

namespace Snapshots;

/**
 * border-color given as rgb() and hsl() with spaces after the commas (mpdf/mpdf#1864)
 *
 * @group snapshot
 */
class BorderColorFunctionsSnapshotTest extends Snapshot
{

	/**
	 * @return string A unique identifier / name for the snapshot
	 */
	public function getId()
	{
		return 'border-color-functions';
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
			div.box { border-width: 2mm; padding: 2mm; margin-bottom: 3mm; width: 80mm; }
			td { border-width: 2mm; padding: 2mm; }
		</style>

		<h1>mPDF</h1>
		<h2>border-color with spaces inside a colour function</h2>

		<p>Each box has a red border, set with <code>border-color: rgb(255, 0, 0)</code> or
			<code>hsl(0, 100%, 50%)</code>. mPDF draws groove and ridge on a block as solid.</p>

		<div class="box" style="border-style: solid; border-color: rgb(255, 0, 0)">solid, red</div>
		<div class="box" style="border-style: dashed; border-color: hsl(0, 100%, 50%)">dashed, red</div>
		<div class="box" style="border-style: double; border-color: rgb(255, 0, 0)">double, red</div>
		<div class="box" style="border-style: groove; border-color: hsl(0, 100%, 50%)">groove, red</div>

		<p>Two colours: the top and bottom are red, the left and right blue.</p>
		<div class="box" style="border-style: solid; border-color: rgb(255, 0, 0) hsl(240, 100%, 50%)">red and blue</div>

		<p>Table cells in green, set with <code>rgb(0, 160, 0)</code> or <code>hsl(120, 100%, 31%)</code>. Groove,
			ridge, inset and outset each draw two shades of green.</p>
		<table>
			<tr>
				<td style="border-style: groove; border-color: rgb(0, 160, 0)">groove</td>
				<td style="border-style: ridge; border-color: hsl(120, 100%, 31%)">ridge</td>
				<td style="border-style: inset; border-color: rgb(0, 160, 0)">inset</td>
				<td style="border-style: outset; border-color: hsl(120, 100%, 31%)">outset</td>
			</tr>
		</table>
		<?php
		$html = ob_get_clean();

		$this->mpdf = new \Mpdf\Mpdf();
		$this->mpdf->WriteHTML($html);
	}

}
