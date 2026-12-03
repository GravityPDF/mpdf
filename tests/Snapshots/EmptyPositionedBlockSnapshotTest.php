<?php

namespace Snapshots;

/**
 * An empty positioned block whose border comes from a style sheet is drawn as it is, not auto-sized:
 * the style sheet also borders the inner <div>, which the auto-fit loop used to scale down to a speck.
 *
 * @group snapshot
 */
class EmptyPositionedBlockSnapshotTest extends Snapshot
{
	/**
	 * @return string A unique identifier / name for the snapshot
	 */
	public function getId()
	{
		return 'empty-positioned-block';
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
			div { border: 0.6mm solid #cc0000; }
			div.sample { position: absolute; left: 20mm; width: 80mm; }
		</style>

		<h1>mPDF</h1>
		<h2>An empty positioned block with a border</h2>

		<div class="sample" style="top: 55mm"></div>
		<div class="sample" style="top: 80mm"> </div>
		<div class="sample" style="top: 105mm; overflow: visible"></div>
		<div class="sample" style="top: 130mm; height: 8mm; overflow: auto">This sentence is longer than an eighty millimetre box eight millimetres high can hold at this size, so it is scaled down to fit.</div>
		<?php
		$html = ob_get_clean();

		$this->mpdf = new \Mpdf\Mpdf(['mode' => 'c']);
		$this->mpdf->WriteHTML($html);

		// Written on their own, so that no <div> carries the style sheet's border into them
		$captions = [
			47 => 'Empty: one thick red line 80mm wide.',
			72 => 'Only whitespace: the same line.',
			97 => 'Empty with overflow: visible, which never auto-sized: the same line.',
			122 => 'With text and overflow: auto, which is still fitted: a red box 80mm wide holding the sentence.',
		];
		foreach ($captions as $top => $caption) {
			$this->mpdf->WriteFixedPosHTML($caption, 20, $top, 170, 6, 'visible');
		}
	}
}
