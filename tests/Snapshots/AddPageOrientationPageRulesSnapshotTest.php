<?php

namespace Snapshots;

/**
 * With @page rules in use, a page with no size of its own is turned the way AddPage() or <pagebreak> asks, while a page
 * whose @page rule gives it a size keeps that size
 *
 * @group snapshot
 */
class AddPageOrientationPageRulesSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'add-page-orientation-page-rules';
	}

	/**
	 * Six pages, each with a caption saying which way it should be turned and why
	 */
	public function generatePdf()
	{
		$this->mpdf = $this->createMpdf();

		$this->mpdf->WriteHTML('<style>
				@page { margin: 15mm; background-color: #eeeeee; }
				@page wide { size: landscape; background-color: #ddeeff; }
				@page plain { margin: 25mm; background-color: #ffeedd; }
				body { font-size: 14pt; }
			</style>
			<p>Page 1: portrait, the document\'s orientation.</p>');

		$this->mpdf->AddPage('L');
		$this->mpdf->WriteHTML('<p>Page 2: landscape, asked for by AddPage(\'L\').</p>'
			. '<pagebreak orientation="P" /><p>Page 3: portrait, asked for by &lt;pagebreak orientation="P"&gt;.</p>'
			. '<pagebreak page-selector="plain" orientation="L" /><p>Page 4: landscape with a wide margin and an orange'
			. ' background, the named page "plain", which has no size, asked for landscape.</p>'
			. '<pagebreak page-selector="wide" orientation="P" /><p>Page 5: landscape with a blue background, the named'
			. ' page "wide", whose size: landscape wins over orientation="P".</p>'
			. '<pagebreak page-selector="plain" /><p>Page 6: portrait with a wide margin and an orange background, the'
			. ' named page "plain" after "wide", asking for no orientation.</p>');
	}

}
