<?php

namespace Snapshots;

/**
 * Starting or ending columns moves down by one line. When the last line held only an image, that move used to be the
 * image's height again, leaving a gap as tall as the image (mpdf/mpdf#2263).
 *
 * @group snapshot
 */
class ColumnsAfterImageSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'columns-after-image';
	}

	/**
	 * A 30mm tall grey image on a line of its own
	 *
	 * @return string
	 */
	private function image()
	{
		return '<img src="' . __DIR__ . '/../data/img/grey-gradient.jpg" style="width: 50mm; height: 30mm" />';
	}

	/**
	 * Column sets that end with an image, start after an image, and hold only text, each followed by a caption
	 * saying where it should sit
	 */
	public function generatePdf()
	{
		$text = str_repeat('The quick brown fox jumps over the lazy dog. ', 8);

		$this->mpdf = $this->createMpdf(['mode' => 'c']);

		$this->mpdf->WriteHTML('<style>
			body { font-size: 10pt; }
			h2 { font-size: 12pt; margin: 4mm 0 1mm 0; }
			p { margin: 0; }
			p.caption { border-top: 0.3mm solid red; color: #990000; }
		</style>');

		$this->mpdf->WriteHTML('<h2>Columns that end with an image</h2>'
			. '<columns column-count="2" column-gap="7" /><p>' . $text . '</p>' . $this->image()
			. '<columns column-count="1" />'
			. '<p class="caption">This red line should be one text line below the bottom of the grey image, not 30mm lower.</p>');

		$this->mpdf->WriteHTML('<h2>Columns that start after an image</h2>'
			. '<p>Text before the image.</p>' . $this->image()
			. '<columns column-count="2" column-gap="7" />'
			. '<p style="color: #990000">This text should start one text line below the bottom of the grey image, not 30mm lower.</p>'
			. '<p>' . $text . '</p><columns column-count="1" />');

		$this->mpdf->WriteHTML('<h2>Columns of text only</h2>'
			. '<columns column-count="2" column-gap="7" /><p>' . $text . '</p><columns column-count="1" />'
			. '<p class="caption">This red line should be one text line below the column text.</p>');
	}

}
