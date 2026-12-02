<?php

namespace Snapshots;

/**
 * Thai with the dictionary line breaking turned off (mpdf/mpdf#1899)
 *
 * @group snapshot
 */
class DictionaryLineBreakingOffSnapshotTest extends Snapshot
{

	/**
	 * @return string A unique identifier / name for the snapshot
	 */
	public function getId()
	{
		return 'dictionary-line-breaking-off';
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
			p.note { color: #606060; }
			div.narrow { width: 45mm; border: 0.2mm solid #808080; font-family: garuda; font-size: 16pt; margin: 2mm 0 6mm 0; }
		</style>

		<h1>mPDF</h1>
		<h2>Thai with dictionary line breaking turned off</h2>

		<p class="note">With useDictionaryLBR off, Thai breaks only at spaces, or where a word does not fit.
			Each box holds an abbreviation ending in a full stop followed by a long word. The abbreviation stays
			at the start of the second line with the word it belongs to; it used to be left at the end of the first
			line, as a break was offered after every full stop.</p>

		<div class="narrow">ที่อยู่ จ.ขอนแก่นทดสอบข้อความภาษาไทย</div>
		<div class="narrow">บ้านเลขที่ ถ.มิตรภาพทดสอบข้อความ</div>
		<?php
		$html = ob_get_clean();

		$this->mpdf = new \Mpdf\Mpdf(['mode' => 'utf-8', 'useDictionaryLBR' => false]);
		$this->mpdf->WriteHTML($html);
	}

}
