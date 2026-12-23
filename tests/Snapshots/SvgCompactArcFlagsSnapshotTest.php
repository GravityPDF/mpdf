<?php

namespace Snapshots;

/**
 * SVG arc flags written without separators, as in "a10 10 0 0120 0", draw the same arcs as flags set apart by spaces
 * (mpdf/mpdf#2262)
 *
 * @group snapshot
 */
class SvgCompactArcFlagsSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'svg-compact-arc-flags';
	}

	/**
	 * Each case's spaced path data, the compact path data drawn over it, and a caption saying what should be seen
	 *
	 * @return array
	 */
	private function cases()
	{
		return [
			['M10 30 a20 20 0 0 1 40 0 20 20 0 0 0 40 0 20 20 0 0 1 40 0 20 20 0 0 0 40 0', 'M10 30 a20 20 0 0140 0 20 20 0 0040 0 20 20 0 0140 0 20 20 0 0040 0', 'Four relative arcs, "0140 0" and "0040 0": a wave of two humps and two dips.'],
			['M20 40 A22 22 0 1 1 60 40', 'M20 40 A22 22 0 1160 40', 'An absolute arc, "1160 40": the larger part of a circle, opening downwards.'],
			['M100 50 a25 25 -30 0 1 50 -25', 'M100 50 a25 25 -30 0150-25', 'The SVG specification\'s "a25 25 -30 0150-25": one arc rising to the right.'],
			['M10 40 a20 20 0 0 1 30.5 -20.5', 'M10 40 a20 20 0 0130.5-20.5', 'Decimal coordinates, "0130.5-20.5": one arc rising to the right.'],
			['M10 30 a20 20 0 0 1 40 0', 'M10 30 a20 20 0 0140 0 20 20 0 2 1 40 0', 'A second arc with a flag of 2 is dropped: one hump, nothing after it.'],
		];
	}

	/**
	 * Each case's spaced path in wide grey with the compact path in thin red over it, under its caption
	 */
	public function generatePdf()
	{
		$html = '<style>
			body { font-size: 9pt; }
			h1 { font-size: 13pt; margin: 0 0 1mm 0; }
			p { margin: 3mm 0 1mm 0; }
		</style>
		<h1>Compact SVG arc flags</h1>
		<p>Each SVG draws the path with its flags spaced out in wide grey, and the compact form in thin red over it. The red line should run along the middle of the grey one for its whole length.</p>';

		foreach ($this->cases() as $case) {
			$html .= '<p>' . $case[2] . '</p>'
				. '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="60" viewBox="0 0 200 60">'
				. '<rect width="200" height="60" fill="none" stroke="#999999" stroke-width="0.5" />'
				. '<path d="' . $case[0] . '" fill="none" stroke="#bbbbbb" stroke-width="6" />'
				. '<path d="' . $case[1] . '" fill="none" stroke="#d02020" stroke-width="1.5" />'
				. '</svg>';
		}

		$this->mpdf = $this->createMpdf();
		$this->mpdf->WriteHTML($html);
	}
}
