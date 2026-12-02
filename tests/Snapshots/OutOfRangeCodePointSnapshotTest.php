<?php

namespace Snapshots;

/**
 * Code points past U+10FFFF, the last one Unicode has, in a character reference or a list-style-type: U+ marker
 * (mpdf/mpdf#2231). A reference became four bytes that are not UTF-8 and its paragraph was dropped, and a marker past
 * PHP_INT_MAX was read through a float that happened to find a glyph.
 *
 * @group snapshot
 */
class OutOfRangeCodePointSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'out-of-range-code-point';
	}

	/**
	 * Character references, each with a caption saying what its paragraph should show
	 *
	 * @return array
	 */
	protected function references()
	{
		return [
			['&amp;#x10FFFF;', 'One&#x10FFFF;Two', 'the last code point: One, missing-glyph boxes, then Two.'],
			['&amp;#x110000;', 'One&#x110000;Two', 'one past the last code point: One?Two.'],
			['&amp;#1114112;', 'One&#1114112;Two', 'the same, in decimal: One?Two.'],
			['&amp;#xFFFFFFFFFFFFFFFFFF;', 'One&#xFFFFFFFFFFFFFFFFFF;Two', 'past PHP_INT_MAX: One?Two.'],
		];
	}

	/**
	 * The list styles, each with a caption saying which marker its items should have
	 *
	 * @return array
	 */
	protected function markers()
	{
		return [
			['U+2022', 'a bullet before each item.'],
			['U+110000', 'one past the last code point: a dash before each item.'],
			['U+FFFFFFFFFFFFFFFFFF', 'past PHP_INT_MAX: a dash before each item, not a question mark.'],
		];
	}

	/**
	 * A paragraph for each character reference and a two-item list for each list style, under a caption saying what
	 * it should show
	 */
	public function generatePdf()
	{
		$html = '<style>
			body { font-size: 10pt; }
			h1 { font-size: 13pt; margin: 0 0 2mm 0; }
			p.caption { margin: 4mm 0 1mm 0; color: #555555; }
			p.case, ul { margin: 0; border: 0.2mm solid #999999; }
		</style>
		<h1>Code points past U+10FFFF</h1>';

		foreach ($this->references() as $case) {
			$html .= '<p class="caption">' . $case[0] . ', ' . $case[2] . '</p><p class="case">' . $case[1] . '</p>';
		}

		foreach ($this->markers() as $case) {
			$html .= '<p class="caption">list-style-type: ' . $case[0] . ', ' . $case[1] . '</p>'
				. '<ul style="list-style-type: ' . $case[0] . '"><li>One</li><li>Two</li></ul>';
		}

		$this->mpdf = $this->createMpdf();

		$this->mpdf->WriteHTML($html);
	}

}
