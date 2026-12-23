<?php

namespace Snapshots;

/**
 * An SVG arc with a zero radius is drawn as a straight line to its endpoint, as the SVG specification says, rather
 * than dividing by zero (mpdf/mpdf#2265)
 *
 * @group snapshot
 */
class SvgZeroRadiusArcSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'svg-zero-radius-arc';
	}

	/**
	 * Each case's path drawn with lines, the same path drawn with zero-radius arcs, and a caption saying what should
	 * be seen
	 *
	 * @return array
	 */
	private function cases()
	{
		return [
			['M10 50 L40 10 70 50 100 10', 'M10 50 a0 20 0 0 1 30 -40 20 0 0 0 1 30 40 a0 0 0 0 1 30 -40', 'Relative arcs with a zero rx, a zero ry and both zero: a zigzag of three straight lines.'],
			['M110 10 L140 50 170 10 L190 30', 'M110 10 A0 20 0 0 1 140 50 20 0 0 0 1 170 10 l20 20', 'Absolute arcs, then a relative line from where they end: a zigzag of three straight lines.'],
			['M20 10 H70 L80 20 V40 L70 50 H20 L10 40 V20 Z', 'M20 10 H70 a0 10 0 0 1 10 10 V40 a10 0 0 0 1 -10 10 H20 a0 0 0 0 1 -10 -10 V20 A0 10 0 0 1 20 10 Z', 'A box whose corners are zero-radius arcs: an octagon with straight cut corners.'],
		];
	}

	/**
	 * Each case's line path in wide grey with the arc path in thin red over it, under its caption
	 */
	public function generatePdf()
	{
		$html = '<style>
			body { font-size: 9pt; }
			h1 { font-size: 13pt; margin: 0 0 1mm 0; }
			p { margin: 3mm 0 1mm 0; }
		</style>
		<h1>Zero-radius SVG arcs</h1>
		<p>Each SVG draws a path of straight lines in wide grey, and the same path written with zero-radius arcs in thin red over it. The red line should run along the middle of the grey one for its whole length.</p>';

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
