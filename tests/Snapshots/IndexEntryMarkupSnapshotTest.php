<?php

namespace Snapshots;

/**
 * Index entries keep b, strong, i, em, u, sup, sub, small and br, without attributes; other markup prints as text
 *
 * @group snapshot
 */
class IndexEntryMarkupSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'index-entry-markup';
	}

	/**
	 * Entries captioned with how the index should show them, then the index
	 */
	public function generatePdf()
	{
		$html = '<style>
				body { font-size: 10pt; }
				h1 { font-size: 13pt; margin: 0 0 2mm 0; }
				p.caption { font-size: 8pt; color: #666666; margin: 3mm 0 1mm 0; }
				.red { color: red; }
			</style>
			<h1>Formatting in index entries</h1>

			<p class="caption">The index on the next page lists, under A, "Amphibians" in bold with "- frogs" and "- newts"
			under it in plain text.</p>
			<p>Amphibians<indexentry content="&lt;b&gt;Amphibians&lt;/b&gt;:frogs" /><indexentry content="&lt;b&gt;Amphibians&lt;/b&gt;:newts" /></p>

			<p class="caption">Under C, "CO2" with the 2 lowered, "Celsius" in italics and "Copper" underlined, none of them
			red, as the attributes of their tags are dropped.</p>
			<p>Chemistry<indexentry content="CO&lt;sub class=&quot;red&quot;&gt;2&lt;/sub&gt;" /><indexentry content="&lt;em style=&quot;color: red&quot;&gt;Celsius&lt;/em&gt;" /><indexentry content="&lt;u&gt;Copper&lt;/u&gt;" /></p>

			<p class="caption">Under &lt;, two entries that print their markup as text: one starting with an image tag and
			one starting with a span.</p>
			<p>Markup<indexentry content="&lt;img src=&quot;../data/img/bg.jpg&quot; /&gt; Picture" /><indexentry content="&lt;span class=&quot;red&quot;&gt;Span&lt;/span&gt;" /></p>

			<p class="caption">Under B, "Bold" in bold, then "Brass" in plain text, as the bold tag left open in the first
			entry is closed at its end.</p>
			<p>Brass<indexentry content="&lt;b&gt;Bold" /><indexentry content="Brass" /></p>

			<p class="caption">Under L, "Line one", then "line two" on the next line, indented, as the line break in the entry is kept.</p>
			<p>Lines<indexentry content="Line one&lt;br class=&quot;red&quot; /&gt;line two" /></p>

			<p class="caption">Under T, "Tom &amp; Jerry" once, with an ampersand.</p>
			<p>Tom<indexentry content="Tom &amp;amp; Jerry" /><indexentry content="Tom &amp; Jerry" /></p>

			<pagebreak />
			<indexinsert />';

		$this->mpdf = $this->createMpdf();

		$this->mpdf->WriteHTML($html);
	}

}
