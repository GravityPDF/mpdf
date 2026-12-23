<?php

namespace Snapshots;

/**
 * Inserting a table of contents keeps the block backgrounds on the last content page: the body background is laid
 * once, underneath them, as it is on the pages before
 *
 * @group snapshot
 */
class TocLastPageBackgroundSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'toc-last-page-background';
	}

	/**
	 * A grey body with a table of contents first, then three pages each holding a red block under a caption saying
	 * it should show
	 */
	public function generatePdf()
	{
		$this->mpdf = $this->createMpdf();

		$html = '<body style="background-color: gray; font-size: 10pt;"><tocpagebreak toc-preHTML="&lt;h1&gt;Contents&lt;/h1&gt;" />';
		for ($i = 1; $i <= 3; $i++) {
			if ($i > 1) {
				$html .= '<pagebreak />';
			}
			$html .= '<tocentry content="Section ' . $i . '" />'
				. '<p>Section ' . $i . ' of 3: a red block with a 10mm black border on a grey page.'
				. ($i === 3 ? ' This is the last page, which the table of contents is inserted after, and its red block shows too.' : '')
				. '</p>'
				. '<div style="background-color: red; border: 10mm solid black; height: 40mm; padding: 5mm;">Section ' . $i . '</div>';
		}

		$this->mpdf->WriteHTML($html . '</body>');
	}

}
