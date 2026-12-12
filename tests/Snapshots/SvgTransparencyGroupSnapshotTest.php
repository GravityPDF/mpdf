<?php

namespace Snapshots;

/**
 * SVGs that paint nothing translucent are written without a transparency group, those that do keep theirs, and the
 * content after each is drawn either way (mpdf/mpdf#2232)
 *
 * @group snapshot
 */
class SvgTransparencyGroupSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'svg-transparency-group';
	}

	/**
	 * The SVGs, each with a caption saying what it should show
	 *
	 * @return array
	 */
	private function cases()
	{
		$stripes = '<rect width="300" height="50" fill="#ffffff" />'
			. '<rect width="100" height="50" fill="#14386b" />'
			. '<rect x="200" width="100" height="50" fill="#f0d878" />';

		return [
			'Opaque, written without a transparency group' => [
				['<circle cx="25" cy="25" r="20" fill="#d02020" /><rect x="60" y="10" width="220" height="30" fill="none" stroke="#000000" stroke-width="3" />', 'A red circle and a black outlined rectangle.'],
				[$stripes . '<rect x="10" y="10" width="280" height="30" fill="#d02020" />', 'A solid red bar over blue, white and yellow stripes, hiding the stripes behind it.'],
				['<linearGradient id="opaque"><stop offset="0" stop-color="#d02020" /><stop offset="1" stop-color="#2020d0" /></linearGradient><rect width="300" height="50" fill="url(#opaque)" />', 'A gradient from red at the left to blue at the right.'],
			],
			'Translucent, keeping its transparency group' => [
				[$stripes . '<rect x="10" y="10" width="280" height="30" fill="#d02020" opacity="0.4" />', 'opacity="0.4": a pale red bar the stripes show through.'],
				[$stripes . '<rect x="10" y="10" width="280" height="30" fill="#d02020" fill-opacity="0.4" />', 'fill-opacity="0.4": the same pale red bar the stripes show through.'],
				[$stripes . '<linearGradient id="fade"><stop offset="0" stop-color="#d02020" /><stop offset="1" stop-color="#d02020" stop-opacity="0" /></linearGradient><rect x="10" y="10" width="280" height="30" fill="url(#fade)" />', 'A stop-opacity gradient: red at the left fading out to the stripes at the right.'],
			],
		];
	}

	/**
	 * Each SVG under its caption, with a bordered table after it that should be drawn in full
	 */
	public function generatePdf()
	{
		$html = '<style>
			body { font-size: 9pt; }
			h1 { font-size: 13pt; margin: 0 0 1mm 0; }
			h2 { font-size: 10pt; margin: 4mm 0 1mm 0; }
			p { margin: 2mm 0 1mm 0; }
			table { border-collapse: collapse; margin-top: 1mm; }
			td { border: 0.3mm solid #000000; padding: 1mm 3mm; }
		</style>
		<h1>SVG transparency groups</h1>
		<p>Each SVG is followed by a bordered table reading "Drawn after the SVG", which should be drawn in full.</p>';

		foreach ($this->cases() as $heading => $cases) {
			$html .= '<h2>' . $heading . '</h2>';
			foreach ($cases as $case) {
				$html .= '<p>' . $case[1] . '</p>'
					. '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="50" viewBox="0 0 300 50">' . $case[0] . '</svg>'
					. '<table><tr><td>Drawn after the SVG</td></tr></table>';
			}
		}

		$opaque = '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="50"><rect width="300" height="50" fill="#14386b" /><rect x="10" y="10" width="280" height="30" fill="#d02020" /></svg>';
		$html .= '<h2>Opaque, painted translucent, keeping its transparency group</h2>'
			. '<p>An &lt;img&gt; with opacity 0.4: a pale red bar on a pale blue one, with no blue showing through the red.</p>'
			. '<img src="data:image/svg+xml;base64,' . base64_encode($opaque) . '" style="opacity: 0.4" />'
			. '<table><tr><td>Drawn after the SVG</td></tr></table>';

		$this->mpdf = new \Mpdf\Mpdf();
		$this->mpdf->WriteHTML($html);
	}
}
