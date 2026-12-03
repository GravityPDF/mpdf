<?php

namespace Snapshots;

/**
 * {PAGENO}, {nbpg} and {nb} in body text set in FreeMono, a font mPDF writes as subsets of single-byte codes, read as
 * the page numbers they stand for, wherever the text is aligned and however it is spaced.
 *
 * @group snapshot
 */
class SubsetFontPageAliasesSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'subset-font-page-aliases';
	}

	/**
	 * The aliases on each page, each under a caption saying what it should read
	 *
	 * @return array
	 */
	protected function cases()
	{
		return [
			['', 'Page {PAGENO} of {nb}', 'Page 1 of 3 (or 2 and 3 on the pages that follow), at the left.'],
			['text-align: right', 'Page {PAGENO} of {nbpg}', 'The same, against the right margin.'],
			['text-align: center', '{PAGENO} / {nb}', '1 / 3 (or 2 / 3 and 3 / 3), centred.'],
			['letter-spacing: 3mm', '{PAGENO}-{nb}', '1-3 (or 2-3 and 3-3), each character 3mm apart.'],
			['text-align: justify', 'Page {PAGENO} of {nb}, justified across the line, then words to fill it out until it wraps onto a second line.', 'Page 1 of 3 (or 2 and 3), the words spread apart. The line was broken around the wider alias, so it stops short of the right margin, as it does in other fonts.'],
		];
	}

	/**
	 * Three pages of the same aliases, each under a caption in DejaVu Sans saying what it should read
	 */
	public function generatePdf()
	{
		$style = '<style>
			body { font-family: dejavusans; font-size: 9pt; }
			p.caption { margin: 4mm 0 1mm 0; color: #555555; }
			p.case { font-family: freemono; font-size: 12pt; margin: 0; border: 0.2mm solid #999999; }
		</style>';

		$page = '<h1 style="font-size: 13pt">Page number aliases in a subset font</h1>';

		foreach ($this->cases() as $case) {
			$page .= '<p class="caption">' . $case[2] . '</p><p class="case" style="' . $case[0] . '">' . $case[1] . '</p>';
		}

		$this->mpdf = $this->createMpdf();

		$this->mpdf->WriteHTML($style . $page . '<pagebreak />' . $page . '<pagebreak />' . $page);
	}

}
