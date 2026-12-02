<?php

namespace Mpdf;

/**
 * Index entries keep b, strong, i, em, u, sup, sub, small and br, without attributes; other markup prints as text
 */
class IndexEntryMarkupTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * A bold main entry stays bold, and the text after the colon is still its sub-entry
	 */
	public function testFormattedMainEntryKeepsItsSubEntry()
	{
		$mpdf = $this->index('<indexentry content="&lt;b&gt;Mammal&lt;/b&gt;:elephants" />');

		$this->assertSame('<b>Mammal</b>:elephants', $mpdf->Reference[0]['t']);
		$this->assertSame('B', $this->styleOf($mpdf, 'Mammal'));
		$this->assertSame('', $this->styleOf($mpdf, '- elephants'));
	}

	/**
	 * Formatting tags lose their attributes
	 */
	public function testFormattingTagsLoseTheirAttributes()
	{
		$mpdf = $this->index(
			'<indexentry content="&lt;b class=&quot;x&quot; style=&quot;color: red&quot;&gt;Bold&lt;/b&gt; and &lt;EM id=&quot;e&quot;&gt;slanted&lt;/em&gt;" />'
		);

		$this->assertSame('<b>Bold</b> and <em>slanted</em>', $mpdf->Reference[0]['t']);
		$this->assertSame('B', $this->styleOf($mpdf, 'Bold'));
		$this->assertSame('I', $this->styleOf($mpdf, 'slanted'));
	}

	/**
	 * A line break, however written, breaks the line without attributes; a </br> is dropped
	 */
	public function testLineBreakBreaksTheEntry()
	{
		$mpdf = $this->index(
			'<indexentry content="&lt;b&gt;First&lt;br class=&quot;x&quot;&gt;Second&lt;/br&gt;&lt;br/&gt;Third&lt;/b&gt; &lt;BR /&gt;Fourth" />'
		);

		$this->assertSame('<b>First<br />Second<br />Third</b> <br />Fourth', $mpdf->Reference[0]['t']);
		$this->assertSame('B', $this->styleOf($mpdf, 'First'));
		$this->assertSame('B', $this->styleOf($mpdf, 'Second'));
		$this->assertSame('B', $this->styleOf($mpdf, 'Third'));
		$this->assertSame('', $this->styleOf($mpdf, 'Fourth'));
		$this->assertLessThan(
			$mpdf->drawnY[array_search('Second', $mpdf->drawnText, true)],
			$mpdf->drawnY[array_search('First', $mpdf->drawnText, true)],
			'"Second" should be drawn on a line below "First"'
		);
	}

	/**
	 * Non-formatting tags, encoded as in a content attribute. None holds a colon, which would start a sub-entry, so the image path is relative rather than absolute: a Windows drive letter carries one
	 */
	public function otherTags()
	{
		return [
			'img' => ['<img src="tests/data/img/bg.jpg" />'],
			'a' => ['<a href="page.html">link</a>'],
			'annotation' => ['<annotation content="note" />'],
			'tocentry' => ['<tocentry content="Contents" />'],
			'barcode' => ['<barcode code="123" />'],
			'style' => ['<style>p { font-weight= bold }</style>'],
			'span' => ['<span class="red">red</span>'],
		];
	}

	/**
	 * Any other tag prints as text and adds no element
	 *
	 * @dataProvider otherTags
	 */
	public function testOtherTagsPrintAsText($tag)
	{
		$mpdf = $this->index('<indexentry content="' . htmlspecialchars('Entry ' . $tag) . '" />');

		$this->assertStringContainsString('Entry ' . $tag, $this->indexText($mpdf));
		$this->assertSame([], $mpdf->images);
		$this->assertSame([], $mpdf->PageAnnots);
	}

	/**
	 * Tag-like or incomplete markup, with the text it prints as
	 */
	public function malformedMarkup()
	{
		return [
			'a stray angle bracket' => ['a < b > c', 'a < b > c'],
			'a tag never ended' => ['Entry <img src="x.jpg"', 'Entry <img src="x.jpg"'],
			'an angle bracket in a quoted value' => ['Entry <img title="x>y">z', 'Entry <img title="x>y">z'],
			'a quoted tag' => ['Entry "<img src=x>"', 'Entry "<img src=x>"'],
			'character references' => ['Entry &#60;img src=x&#62;', 'Entry <img src=x>'],
		];
	}

	/**
	 * Malformed markup prints as text
	 *
	 * @dataProvider malformedMarkup
	 */
	public function testMalformedMarkupPrintsAsText($content, $printed)
	{
		$mpdf = $this->index('<indexentry content="' . htmlspecialchars($content) . '" />');

		$this->assertStringContainsString($printed, $this->indexText($mpdf));
		$this->assertSame([], $mpdf->images);
	}

	/**
	 * An open tag is closed at the end of its entry and a stray end tag dropped, so formatting stops there
	 */
	public function testFormattingStaysInsideItsEntry()
	{
		$mpdf = $this->index(
			'<indexentry content="&lt;b&gt;Alpha" /><indexentry content="Beta&lt;/i&gt;" /><indexentry content="&lt;b&gt;&lt;i&gt;Gamma&lt;/b&gt;" /><indexentry content="Delta" />'
		);

		$this->assertSame(
			['<b>Alpha</b>', 'Beta', 'Delta', '<b><i>Gamma</i></b>'],
			array_column($mpdf->Reference, 't')
		);
		$this->assertSame('B', $this->styleOf($mpdf, 'Alpha'));
		$this->assertSame('', $this->styleOf($mpdf, 'Beta'));
		$this->assertSame('BI', $this->styleOf($mpdf, 'Gamma'));
		$this->assertSame('', $this->styleOf($mpdf, 'Delta'));
	}

	/**
	 * Entries sort on their text, ignoring formatting, and a repeated entry is listed once with both pages
	 */
	public function testEntriesSortAndMergeAsBefore()
	{
		$mpdf = $this->index(
			'<indexentry content="Zebra" /><indexentry content="&lt;b&gt;apple&lt;/b&gt;" /><indexentry content="Tom &amp; Jerry" />'
			. '<indexentry content="mango" /><pagebreak /><p>Again</p><indexentry content="&lt;b&gt;apple&lt;/b&gt;" />'
			. '<indexentry content="Tom &amp;amp; Jerry" /><indexentry content="Zebra" />'
		);

		$this->assertSame(
			['<b>apple</b>', 'mango', 'Tom &amp; Jerry', 'Zebra'],
			array_column($mpdf->Reference, 't')
		);
		$this->assertSame([[1, 2], [1], [1, 2], [1, 2]], array_column($mpdf->Reference, 'p'));
		$this->assertMatchesRegularExpression('/Tom & Jerry\s+1, 2/u', $this->indexText($mpdf));
	}

	/**
	 * IndexEntry() called directly is rebuilt the same way
	 */
	public function testDirectEntryIsRebuilt()
	{
		$mpdf = $this->recorder();
		$mpdf->WriteHTML('<p>Page</p>');
		$mpdf->IndexEntry('<strong title="t">Strong</strong> <a href="page.html">link</a> & more');
		$mpdf->IndexEntry('<strong>Strong</strong> &lt;a href="page.html"&gt;link&lt;/a&gt; &amp; more');
		$this->insertIndex($mpdf);

		$this->assertSame(
			['<strong>Strong</strong> &lt;a href=&quot;page.html&quot;&gt;link&lt;/a&gt; &amp; more'],
			array_column($mpdf->Reference, 't')
		);
		$this->assertStringContainsString('<a href="page.html">link</a> & more', $this->indexText($mpdf));
	}

	/**
	 * Both sides of a cross reference, from the tag or the method, are rebuilt the same way
	 */
	public function testCrossReferenceIsRebuilt()
	{
		$image = 'tests/data/img/bg.jpg';
		$mpdf = $this->recorder();
		$mpdf->WriteHTML('<p>Page</p><indexentry content="&lt;i&gt;Fish&lt;/i&gt;" xref="Sea" />');
		$mpdf->IndexEntry('<u>Bird</u>', '<img src="' . $image . '" />Sky');
		$this->insertIndex($mpdf);

		$this->assertSame(
			['<u>Bird</u> - see &lt;img src=&quot;' . $image . '&quot; /&gt;Sky', '<i>Fish</i> - see Sea'],
			array_column($mpdf->Reference, 't')
		);
		$this->assertSame('I', $this->styleOf($mpdf, 'Fish'));
		$this->assertStringContainsString('<img src="' . $image . '" />Sky', $this->indexText($mpdf));
		$this->assertSame([], $mpdf->images);
	}

	/**
	 * An entry with an invalid UTF-8 byte, made directly so nothing cleans it first, keeps the rest of its text
	 */
	public function testInvalidUtf8KeepsTheRestOfTheEntry()
	{
		$mpdf = $this->recorder();
		$mpdf->WriteHTML('<p>Page</p>');
		$mpdf->IndexEntry("<b>Broken</b> \xff entry");
		$this->insertIndex($mpdf);

		$this->assertSame("<b>Broken</b> \xef\xbf\xbd entry", $mpdf->Reference[0]['t']);
		$this->assertSame('B', $this->styleOf($mpdf, 'Broken'));
		$this->assertStringContainsString('entry', $this->indexText($mpdf));
	}

	/**
	 * An entry starting with "<" is filed under it
	 */
	public function testLetterDividerPrintsTheCharacter()
	{
		$mpdf = $this->index('<indexentry content="&lt;span&gt;Entry" />');

		$this->assertContains('<', $this->indexLines($mpdf));
	}

	/**
	 * A document with $html on its first page, and its index on the last
	 */
	private function index($html)
	{
		$mpdf = $this->recorder();
		$mpdf->WriteHTML('<p>Page</p>' . $html);
		$this->insertIndex($mpdf);

		return $mpdf;
	}

	/**
	 * A text-recording document with compression off
	 */
	private function recorder()
	{
		$mpdf = new TextRecordingMpdf(['mode' => 'utf-8']);
		$mpdf->compress = false;

		return $mpdf;
	}

	/**
	 * Starts a page for the index, inserts it, and finishes the document
	 */
	private function insertIndex(TextRecordingMpdf $mpdf)
	{
		$mpdf->WriteHTML('<pagebreak /><indexinsert />');
		$mpdf->Output('', 'S');
	}

	/**
	 * The lines drawn on the index's page
	 */
	private function indexLines(TextRecordingMpdf $mpdf)
	{
		$lines = [];
		foreach ($mpdf->drawnText as $i => $text) {
			if ($mpdf->drawnBoxes[$i][0] === $mpdf->page) {
				$lines[] = $text;
			}
		}

		return $lines;
	}

	/**
	 * The text drawn on the index's page, joined
	 */
	private function indexText(TextRecordingMpdf $mpdf)
	{
		return implode('', $this->indexLines($mpdf));
	}

	/**
	 * The font style of the index line starting $text: B, I, BI or ''
	 */
	private function styleOf(TextRecordingMpdf $mpdf, $text)
	{
		foreach ($mpdf->drawnText as $i => $drawn) {
			if (strpos($drawn, $text) === 0 && $mpdf->drawnBoxes[$i][0] === $mpdf->page) {
				return $mpdf->drawnFontStyles[$i];
			}
		}

		$this->fail("The index should draw '$text'; it drew " . json_encode($this->indexLines($mpdf)));
	}
}
