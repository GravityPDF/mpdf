<?php

namespace Snapshots;

/**
 * Table of contents entries show the text they were given, markup and ampersands included
 *
 * @group snapshot
 */
class TocEntryTextSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'toc-entry-text';
	}

	/**
	 * A table of contents, then a page of entries made by a heading, the tag and the method, each captioned with how
	 * the table should show it
	 */
	public function generatePdf()
	{
		$this->mpdf = $this->createMpdf();
		$this->mpdf->h2toc = ['H2' => 0];

		$this->mpdf->WriteHTML('<style>
				body { font-size: 10pt; }
				h2, h3 { font-size: 12pt; margin: 4mm 0 1mm 0; }
				p.caption { font-size: 8pt; color: #666666; margin: 0 0 1mm 0; }
			</style>
			<tocpagebreak toc-preHTML="&lt;h1&gt;Contents&lt;/h1&gt;" />
			<p class="caption">The table on the first page lists three entries, each written as the text
			"&lt;b&gt;Name&lt;/b&gt; &amp;amp; more", with the angle brackets and "&amp;amp;" printed as text.</p>
			<h2>&lt;b&gt;Heading&lt;/b&gt; &amp;amp; more</h2>
			<p>An entry made from this heading by h2toc.</p>
			<h3>Tag</h3>
			<tocentry content="&lt;b&gt;Tag&lt;/b&gt; &amp;amp; more" />
			<p>An entry made by the tocentry tag.</p>
			<h3>Method</h3>');

		$this->mpdf->TOC_Entry('<b>Method</b> &amp; more');
		$this->mpdf->WriteHTML('<p>An entry made by TOC_Entry().</p>');
	}

}
