<?php

namespace Snapshots;

/**
 * A table with a negative bottom margin that starts where the page has no room left moves to the next page instead of
 * dividing by zero (mpdf/mpdf#1615)
 *
 * @group snapshot
 */
class TableAtPageEndWithNegativeMarginSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'table-at-page-end-negative-margin';
	}

	/**
	 * A caption on page 1, then the table from the issue started at the very bottom of the page
	 */
	public function generatePdf()
	{
		$this->mpdf = $this->createMpdf();

		$this->mpdf->WriteHTML('<h1 style="font-size: 13pt">A table with a negative bottom margin at the end of a page</h1>
			<p>The table starts at the bottom of this page, where no room is left. Page 1 should hold only this text, and
			page 2 should start with a bordered table holding "Text", followed by "After the table" just below it.</p>');

		$this->mpdf->SetY($this->mpdf->h - $this->mpdf->bMargin);

		$this->mpdf->WriteHTML('<table border="1" style="margin-bottom: -0.5em"><tr><td>Text</td></tr></table><p>After the table</p>');
	}

}
