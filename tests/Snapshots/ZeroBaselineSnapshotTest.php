<?php

namespace Snapshots;

/**
 * Text that is only "0" sits on the baseline other text would sit on (mpdf/mpdf#2254)
 *
 * @group snapshot
 */
class ZeroBaselineSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'zero-baseline';
	}

	/**
	 * The markup of each case, under a caption saying what should line up
	 *
	 * @return array
	 */
	protected function cases()
	{
		$cells = '<tr><td>0</td><td>00</td><td>1</td><td>0</td></tr>';

		return [
			['Table cells in FreeSerif: 0, 00, 1 and 0 sit at one height, and so do their underlines.', '<table class="row serif">' . $cells . '</table>'],
			['Table cells in Helvetica: 0, 00, 1 and 0 sit at one height, and so do their underlines.', '<table class="row core">' . $cells . '</table>'],
			['Inline elements: the bold 0, the 0 on yellow and the small 0 sit on the baseline of the letters, with one unbroken underline.', '<p class="serif line">a <b>0</b> b <span style="background: yellow;">0</span> c <span style="font-size: 12pt;">0</span> d</p>'],
			['Superscripts: the raised 0 and the raised 1 are at the same height.', '<p class="serif line">a<sup>0</sup> b<sup>1</sup></p>'],
		];
	}

	/**
	 * Each case drawn large and underlined, under its caption
	 *
	 * @return void
	 */
	public function generatePdf()
	{
		$html = '<style>
			body { font-size: 8pt; }
			h1 { font-size: 13pt; margin: 0 0 2mm 0; }
			p.caption { margin: 4mm 0 1mm 0; }
			.serif { font-family: freeserif; font-size: 36pt; }
			.core { font-family: helvetica; font-size: 36pt; }
			.line, table.row td { text-decoration: underline; color: #000000; }
			table.row { border-collapse: collapse; }
			table.row td { border: 0.2mm solid #999999; padding: 0 3mm; }
		</style>
		<h1>Text that is only 0</h1>
		<p>Underlines are drawn from the baseline, so a 0 drawn too high or low shows as a step in its row.</p>';

		foreach ($this->cases() as $case) {
			$html .= '<p class="caption">' . $case[0] . '</p>' . $case[1];
		}

		$this->mpdf = new \Mpdf\Mpdf();

		$this->mpdf->WriteHTML($html);
	}

}
