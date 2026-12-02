<?php

namespace Mpdf;

/**
 * A table of contents entry shows as plain text, however it was made
 */
class TocEntryContentTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	use PageStreams;

	/**
	 * Markup in the entry is written out as text rather than read as HTML
	 *
	 * @dataProvider entries
	 *
	 * @param callable $write Writes the document, with one entry
	 */
	public function testMarkupInAnEntryIsText($write)
	{
		$mpdf = $this->mpdf();
		$write($mpdf);

		$this->assertStringContainsString('<b>Entry</b> &amp; more', $this->pageContents($this->output($mpdf))[0]);
	}

	/**
	 * An invalid UTF-8 byte in an entry given to TOC_Entry() leaves the rest of the entry in place
	 */
	public function testAnEntryWithInvalidUtf8KeepsItsText()
	{
		$mpdf = $this->mpdf();
		$mpdf->WriteHTML('<tocpagebreak />');
		$mpdf->TOC_Entry("Before \xFF after");
		$mpdf->WriteHTML('<p>Body</p>');

		$page = $this->pageContents($this->output($mpdf))[0];

		$this->assertStringContainsString('Before', $page);
		$this->assertStringContainsString('after', $page);
	}

	/**
	 * An entry from a <tocentry>, from a heading through h2toc, and from a call to TOC_Entry()
	 *
	 * @return array[]
	 */
	public function entries()
	{
		return [
			'<tocentry>' => [
				static function (Mpdf $mpdf) {
					$mpdf->WriteHTML('<tocpagebreak /><tocentry content="&lt;b&gt;Entry&lt;/b&gt; &amp;amp; more" /><p>Body</p>');
				},
			],
			'h2toc' => [
				static function (Mpdf $mpdf) {
					$mpdf->h2toc = ['H1' => 0];
					$mpdf->WriteHTML('<tocpagebreak /><h1>&lt;b&gt;Entry&lt;/b&gt; &amp;amp; more</h1>');
				},
			],
			'TOC_Entry()' => [
				static function (Mpdf $mpdf) {
					$mpdf->WriteHTML('<tocpagebreak />');
					$mpdf->TOC_Entry('<b>Entry</b> &amp; more');
					$mpdf->WriteHTML('<p>Body</p>');
				},
			],
		];
	}

}
