<?php

namespace Snapshots;

/**
 * With use_kwt, a heading kept with its table inside a float paints the backgrounds of its own float and the blocks
 * in it, never a full-width fill of the block around the floats over the float beside it (mpdf/mpdf#2143).
 *
 * @group snapshot
 */
class KeepWithTableFloatFillSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'keep-with-table-float-fill';
	}

	/**
	 * The layouts, each under a caption saying what it should show
	 *
	 * @return array
	 */
	protected function cases()
	{
		$table = '<table><tr><td>Cell</td></tr></table>';

		return [
			[
				'Two floats in a bordered box, the right one holding a yellow heading kept with its table: "Left" shows on white at the left, the yellow stays in the right half.',
				'<div style="border: 1px solid black"><div style="float: left; width: 49%"><h3>Left</h3><p>Text in the left float</p></div><div style="float: right; width: 49%"><h3 style="background: yellow">Right</h3>' . $table . '</div><div style="clear: both"></div></div>',
			],
			[
				'The same with the kept heading in the left float: the yellow stays in the left half and "Right" shows on white.',
				'<div style="border: 1px solid black"><div style="float: left; width: 49%"><h3 style="background: yellow">Left</h3>' . $table . '</div><div style="float: right; width: 49%"><h3>Right</h3><p>Text in the right float</p></div><div style="clear: both"></div></div>',
			],
			[
				'A pink box with a kept heading in each float, the right float green: "Left" on pink, "Right" on yellow over green.',
				'<div style="background: #ffcccc; border: 1px solid black"><div style="float: left; width: 49%"><h3>Left</h3>' . $table . '</div><div style="float: right; width: 49%; background: #ccffcc"><h3 style="background: yellow">Right</h3>' . $table . '</div><div style="clear: both"></div></div>',
			],
			[
				'The right float has its own green background and border: the green and its border stay in the right half, and "Left" shows on white.',
				'<div style="border: 1px solid black"><div style="float: left; width: 49%"><h3>Left</h3><p>Text in the left float</p></div><div style="float: right; width: 49%; background: #ccffcc; border: 1px solid green"><h3>Right</h3>' . $table . '</div><div style="clear: both"></div></div>',
			],
			[
				'A blue float inside a green float, holding the kept yellow heading: the green, blue and yellow stay in the right half, and "Left" shows on white.',
				'<div style="border: 1px solid black"><div style="float: left; width: 49%"><h3>Left</h3><p>Text in the left float</p></div><div style="float: right; width: 49%; background: #ccffcc"><div style="float: right; width: 60%; background: #ccccff"><h3 style="background: yellow">Inner</h3>' . $table . '</div><div style="clear: both"></div></div><div style="clear: both"></div></div>',
			],
			[
				'No floats: a yellow heading kept with its table in a pink box, filled across the box as before.',
				'<div style="background: #ffcccc; border: 1px solid black"><h3 style="background: yellow">Heading</h3>' . $table . '</div>',
			],
		];
	}

	/**
	 * Each layout under its caption, with headings kept with their tables
	 */
	public function generatePdf()
	{
		$html = '<style>
			body { font-size: 9pt; }
			h1 { font-size: 13pt; margin: 0 0 2mm 0; }
			h3 { font-size: 11pt; margin: 1mm 0; }
			p.caption { margin: 5mm 0 1mm 0; }
			td { border: 0.2mm solid #888888; }
		</style>
		<h1>Headings kept with tables inside floats</h1>';

		foreach ($this->cases() as $case) {
			$html .= '<p class="caption">' . $case[0] . '</p>' . $case[1];
		}

		$this->mpdf = $this->createMpdf(['use_kwt' => true]);

		$this->mpdf->WriteHTML($html);
	}

}
