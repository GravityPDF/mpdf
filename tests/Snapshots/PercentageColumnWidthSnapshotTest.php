<?php

namespace Snapshots;

/**
 * A table column with a percentage width grows into the space the other columns leave, never into their minimum
 * width, and never shrinks below its own content (mpdf/mpdf#2205).
 *
 * @group snapshot
 */
class PercentageColumnWidthSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'percentage-column-width';
	}

	/**
	 * The tables, each under a caption saying what it should show
	 *
	 * @return array
	 */
	protected function cases()
	{
		$label = '<td style="white-space: nowrap; width: 1px;">Status label:</td>';

		return [
			[
				'A label, a yellow badge and a width="100%" spacer: each badge sits beside the label and its words stay whole, one word per line at most.',
				$this->spacedBadge('CREATED') . $this->spacedBadge('IN PROGRESS') . $this->spacedBadge('AWAITING VALIDATION'),
			],
			[
				'The same with the spacer first: the spacer fills the left, the badge and label are on the right, the words whole.',
				'<table width="100%"><tr><td width="100%">&nbsp;</td><td>' . $this->badge('IN PROGRESS') . '</td>' . $label . '</tr></table>',
			],
			[
				'table-layout: fixed with a 30mm label column: the badge words stay whole.',
				'<table width="100%" style="table-layout: fixed"><tr><td style="width: 30mm">Status label:</td><td>' . $this->badge('IN PROGRESS') . '</td><td width="100%">&nbsp;</td></tr></table>',
			],
			[
				'A width="5%" column narrower than its code: each code stays on one line.',
				'<table width="100%"><tr><td width="5%">EAN13P2</td><td>Standard EAN-13 barcode with 2-digit UPC supplement</td></tr>'
				. '<tr><td width="5%">UPCAP5</td><td>UPC-A barcode with 5-digit EAN-5 supplement</td></tr></table>',
			],
		];
	}

	/**
	 * A one-cell table drawn as a yellow badge
	 *
	 * @param string $text
	 *
	 * @return string
	 */
	private function badge($text)
	{
		return '<table style="background: #ffdd00"><tr><td>' . $text . '</td></tr></table>';
	}

	/**
	 * A full-width table of a label, a badge and a width="100%" spacer
	 *
	 * @param string $text
	 *
	 * @return string
	 */
	private function spacedBadge($text)
	{
		return '<table width="100%"><tr><td style="white-space: nowrap; width: 1px;">Status label:</td><td>' . $this->badge($text) . '</td><td width="100%">&nbsp;</td></tr></table>';
	}

	/**
	 * Each table under its caption
	 */
	public function generatePdf()
	{
		$html = '<style>
			body { font-size: 9pt; }
			h1 { font-size: 13pt; margin: 0 0 2mm 0; }
			p { margin: 4mm 0 1mm 0; }
			table { border-collapse: collapse; margin-bottom: 1mm; }
			td { border: 0.2mm solid #888888; padding: 1mm; }
		</style>
		<h1>Percentage column widths</h1>';

		foreach ($this->cases() as $case) {
			$html .= '<p>' . htmlspecialchars($case[0]) . '</p>' . $case[1];
		}

		$this->mpdf = $this->createMpdf();

		$this->mpdf->WriteHTML($html);
	}

}
