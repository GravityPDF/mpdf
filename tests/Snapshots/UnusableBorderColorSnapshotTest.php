<?php

namespace Snapshots;

/**
 * Borders whose colour is transparent or one mPDF doesn't recognise (mpdf/mpdf#1509, mpdf/mpdf#1580)
 *
 * @group snapshot
 */
class UnusableBorderColorSnapshotTest extends Snapshot
{

	/**
	 * @return string A unique identifier / name for the snapshot
	 */
	public function getId()
	{
		return 'unusable-border-color';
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
			div.box { padding: 2mm; margin-bottom: 3mm; width: 80mm; background-color: #ffff99; }
			div.red { border: 2mm solid #ff0000; }
		</style>

		<h1>mPDF</h1>
		<h2>Borders in a colour that can't be drawn</h2>

		<p>A transparent border takes its width but draws nothing, so each yellow box below a red one has no
			border line. Its text sits 2mm further in than the background's edge.</p>

		<div class="box red">red border</div>
		<div class="box" style="border: 2mm solid transparent">solid transparent border: no line</div>
		<div class="box red">red border</div>
		<div class="box" style="border: 2mm dashed transparent; border-radius: 3mm">dashed transparent border with rounded corners: no line</div>
		<div class="box red">red border</div>

		<p>The image's transparent border draws nothing; the second image has a red border.</p>
		<img src="img/bayeux2.jpg" style="width: 40mm; border: 2mm solid transparent">
		<img src="img/bayeux2.jpg" style="width: 40mm; border: 2mm solid #ff0000">

		<p>A colour mPDF doesn't recognise, such as windowtext from Word's HTML, draws black. The box after the
			red one has a black bottom border only.</p>
		<div class="box red">red border</div>
		<div class="box" style="border-bottom: 2mm solid windowtext">black bottom border</div>
		<?php
		$html = ob_get_clean();

		$this->mpdf = new \Mpdf\Mpdf();
		$this->mpdf->SetBasePath(__DIR__ . '/../data');
		$this->mpdf->WriteHTML($html);
	}

}
