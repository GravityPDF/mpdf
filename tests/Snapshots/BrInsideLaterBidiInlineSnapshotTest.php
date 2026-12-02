<?php

namespace Snapshots;

/**
 * A <br> inside an inline element with dir keeps the element's direction on the line after it, also when an earlier
 * element on the line had a direction of its own (mpdf/mpdf#2240)
 *
 * @group snapshot
 */
class BrInsideLaterBidiInlineSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'br-inside-later-bidi-inline';
	}

	/**
	 * Each case's right-to-left paragraph, under a caption saying how its two lines should read
	 *
	 * @return array
	 */
	protected function cases()
	{
		return [
			[
				'<span dir="ltr">ABC</span> <span dir="ltr">one two!<br>three four!</span>',
				'Left-to-right element after another: "ABC one two!" on the first line, and "three four!" on the second, with the "!" at the right end.',
			],
			[
				'<span dir="ltr">ABC</span> <span dir="ltr">one عربي two<br>three سطر four</span>',
				'Arabic word among English ones: "three", the Arabic word, then "four" from left to right on the second line, as on the first.',
			],
			[
				'<span dir="ltr">ABC</span> <span dir="rtl">عربي <span dir="ltr">one two!<br>three four!</span></span>',
				'Left-to-right element inside a right-to-left one: "three four!" on the second line, with the "!" at the right end.',
			],
		];
	}

	/**
	 * Right-to-left paragraphs whose second element breaks its line with <br>, each under a caption saying how its two
	 * lines should read
	 */
	public function generatePdf()
	{
		$html = '<style>
			body { font-size: 10pt; }
			h1 { font-size: 13pt; margin: 0 0 2mm 0; }
			p.caption { margin: 4mm 0 1mm 0; font-size: 8pt; }
			div.case { font-family: dejavusans; direction: rtl; width: 80mm; border: 0.2mm solid #999999; padding: 1mm; font-size: 14pt; }
		</style>
		<h1>A line break inside a later element with dir</h1>';

		foreach ($this->cases() as $case) {
			$html .= '<p class="caption">' . $case[1] . '</p><div class="case">' . $case[0] . '</div>';
		}

		$this->mpdf = $this->createMpdf();

		$this->mpdf->WriteHTML($html);
	}

}
