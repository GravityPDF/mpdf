<?php

namespace Snapshots;

/**
 * A PDF/A-2b document keeps the transparency of its PNG images (mpdf/mpdf#2221)
 *
 * @group snapshot
 */
class PdfaPngTransparencySnapshotTest extends Snapshot
{

	/**
	 * @return string A unique identifier / name for the snapshot
	 */
	public function getId()
	{
		return 'pdfa-png-transparency';
	}

	/**
	 * Generate a PDF document by initializing the Mpdf object on $this->mpdf and
	 * loading it with content
	 *
	 * @return   void
	 * @internal Don't call any $this->mpdf->Output*() method
	 */
	public function generatePdf()
	{
		$truecolour = 'data:image/png;base64,' . base64_encode($this->png(6, function ($x, $y) {
			$alpha = (int) round(255 * $x / 63);

			return $this->inCircle($x, $y) ? chr(208) . chr(32) . chr(32) . chr($alpha) : "\0\0\0\0";
		}));

		$palette = 'data:image/png;base64,' . base64_encode($this->png(3, function ($x, $y) {
			return $this->inCircle($x, $y) ? chr(1) : chr(0);
		}, "\0\0\0" . chr(32) . chr(64) . chr(192), "\0" . chr(160)));

		ob_start();
		?>
		<style>
			p.note { color: #606060; }
			div.panel { background: #f0d040; padding: 4mm; margin-bottom: 6mm; }
		</style>

		<h1>mPDF</h1>
		<h2>PNG transparency in PDF/A-2b</h2>

		<p class="note">A red disc fading from transparent on the left to opaque on the right, on a yellow
			panel. Outside the disc the panel shows through; it used to be drawn black, as the
			transparency was taken out of the image.</p>
		<div class="panel"><img src="<?= $truecolour ?>" width="40mm"></div>

		<p class="note">A palette image: a blue disc, partly see-through, with nothing around it. The panel
			shows through around the disc and, faintly, through it; it used to be a solid blue disc on
			black.</p>
		<div class="panel"><img src="<?= $palette ?>" width="40mm"></div>
		<?php
		$html = ob_get_clean();

		$this->mpdf = new \Mpdf\Mpdf(['PDFA' => true, 'PDFAauto' => true, 'PDFAversion' => '2-B']);
		$this->mpdf->WriteHTML($html);
	}

	/**
	 * Whether a pixel of a 64x64 image falls inside the disc drawn in its middle
	 *
	 * @param int $x
	 * @param int $y
	 *
	 * @return bool
	 */
	private function inCircle($x, $y)
	{
		return pow($x - 31.5, 2) + pow($y - 31.5, 2) <= 28 * 28;
	}

	/**
	 * Writes a 64x64 8-bit PNG byte by byte, so the image is the same whichever GD build is installed
	 *
	 * @param int $colourType 6 for RGBA, 3 for a palette
	 * @param callable $pixel the bytes of the pixel at x, y
	 * @param string $palette PLTE payload, for a palette image
	 * @param string $transparency tRNS payload, for a palette image
	 *
	 * @return string
	 */
	private function png($colourType, $pixel, $palette = '', $transparency = '')
	{
		$raw = '';
		for ($y = 0; $y < 64; $y++) {
			$raw .= "\0";
			for ($x = 0; $x < 64; $x++) {
				$raw .= $pixel($x, $y);
			}
		}

		$png = "\x89PNG\r\n\x1a\n" . $this->chunk('IHDR', pack('NNCCCCC', 64, 64, 8, $colourType, 0, 0, 0));
		if ($palette !== '') {
			$png .= $this->chunk('PLTE', $palette) . $this->chunk('tRNS', $transparency);
		}

		return $png . $this->chunk('IDAT', gzcompress($raw)) . $this->chunk('IEND', '');
	}

	/**
	 * Wraps data in a PNG chunk
	 *
	 * @param string $type
	 * @param string $data
	 *
	 * @return string the PNG chunk, with its length and CRC
	 */
	private function chunk($type, $data)
	{
		return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
	}

}
