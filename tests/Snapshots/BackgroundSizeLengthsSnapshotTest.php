<?php

namespace Snapshots;

/**
 * background-size lengths and percentages, in the body and in a footer
 *
 * @group snapshot
 */
class BackgroundSizeLengthsSnapshotTest extends Snapshot
{

	/**
	 * @return string A unique identifier / name for the snapshot
	 */
	public function getId()
	{
		return 'background-size-lengths';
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
		ob_start();
		?>
		<style>
			div.box {
				border: 0.2mm solid #000000;
				margin-bottom: 3mm;
				background-repeat: no-repeat;
				background-position: center center;
			}

			div.landscape { width: 70mm; height: 20mm; }
			div.portrait { width: 25mm; height: 45mm; }

			/* 292 x 83, so much wider than it is tall */
			div.wide { background-image: url('img/bayeux2.jpg'); }

			/* 100 x 116, so slightly taller than it is wide */
			div.tall { background-image: url('img/bg.jpg'); }

			div.stretched { background-size: 100% 100%; }
			div.narrow { background-size: 20mm auto; }
			div.short { background-size: auto 10mm; }
			div.exact { background-size: 40mm 10mm; }
		</style>

		<h1>mPDF</h1>
		<h2>background-size lengths and percentages</h2>

		<p>100% 100% stretches the image to fill the first box. In the second box the image is 20mm wide, a
			little over a quarter of the box, and in the third it is 10mm tall, under a quarter of the box. In the
			fourth it is stretched to 40mm by 10mm, half the height of the box.</p>

		<div class="box landscape wide stretched"></div>
		<div class="box landscape tall narrow"></div>
		<div class="box portrait wide short"></div>
		<div class="box landscape wide exact"></div>

		<h3>In a footer</h3>
		<p>The footer draws its backgrounds tile by tile instead of through a pattern. The image in the first
			box is 20mm wide and in the second 10mm tall.</p>
		<?php
		$html = ob_get_clean();

		$box = 'border: 0.2mm solid #000000; margin-bottom: 2mm; background-repeat: no-repeat;';

		$footer = '<div style="width: 40mm; height: 12mm; ' . $box . ' background-size: 20mm auto; background-image: url(\'img/bayeux2.jpg\')"></div>'
			. '<div style="width: 30mm; height: 15mm; ' . $box . ' background-size: auto 10mm; background-image: url(\'img/bg.jpg\')"></div>';

		$this->mpdf = new \Mpdf\Mpdf(['margin_bottom' => 40, 'margin_footer' => 6]);
		$this->mpdf->SetBasePath(__DIR__ . '/../data');

		$this->mpdf->SetHTMLFooter($footer);
		$this->mpdf->WriteHTML($html);
	}

}
