<?php

namespace Snapshots;

/**
 * Pages whose @page rule gives a size or sheet-size that is not a usable page size: a browser ignores the declaration,
 * so the page keeps the size it had before it.
 *
 * @group snapshot
 */
class InvalidPageSizeSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'invalid-page-size';
	}

	/**
	 * One page per invalid size, each with a caption saying what should be seen and a bordered table that fills the
	 * page area
	 */
	public function generatePdf()
	{
		ob_start();
		?>
		<style>
			@page { size: A5; }
			@page zero { size: 0mm; margin: 0; }
			@page box { size: 100mm 120mm; size: -10mm; marks: crop; }
			@page sheet { sheet-size: 0 0; margin: 10mm; }

			body { font-size: 9pt; }
			h1 { font-size: 13pt; margin: 0 0 2mm 0; }
			table { width: 100%; border-collapse: collapse; }
			td { border: 0.3mm solid #1f3a93; background-color: #eaf2fb; padding: 2mm; }
			div.zero { page: zero; }
			div.box { page: box; }
			div.sheet { page: sheet; }
		</style>

		<table><tr><td>
			<h1>size: A5</h1>
			<p>This sheet is A5 portrait, 148 mm wide and 210 mm tall. The blue table fills the page area inside the default margins, 15 mm from each side.</p>
		</td></tr></table>

		<div class="zero"><table><tr><td>
			<h1>size: 0mm; margin: 0</h1>
			<p>A page with no width is ignored, so this sheet stays A5 portrait. With no margin, the blue table runs from edge to edge of the sheet.</p>
		</td></tr></table></div>

		<div class="box"><table><tr><td>
			<h1>size: 100mm 120mm; size: -10mm</h1>
			<p>The negative size is ignored and the one before it kept: a 100 by 120 mm page box, marked by crop marks, centred on the A5 sheet. The blue table is 15 mm inside the page box on each side.</p>
		</td></tr></table></div>

		<div class="sheet"><table><tr><td>
			<h1>sheet-size: 0 0; margin: 10mm</h1>
			<p>A sheet with no width or height is ignored, so this sheet stays A5 portrait. The blue table is 10 mm from each side.</p>
		</td></tr></table></div>
		<?php
		$html = ob_get_clean();

		$this->mpdf = $this->createMpdf();

		$this->mpdf->WriteHTML($html);
	}

}
