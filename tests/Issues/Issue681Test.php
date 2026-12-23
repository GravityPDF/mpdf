<?php

namespace Issues;

/**
 * Internal link targets in documents with right-to-left text (mpdf/mpdf#681, mpdf/mpdf#1350).
 *
 * Any right-to-left character turns on bidi processing, which removed the empty chunk carrying an
 * <a name> target, so links to it pointed at no page.
 */
class Issue681Test extends \Mpdf\BaseMpdfTest
{

	/**
	 * Builds a UTF-8 document; core fonts never reach the bidi code.
	 */
	protected function set_up()
	{
		parent::set_up();

		$this->mpdf->cleanup();
		$this->mpdf = new \Mpdf\Mpdf();
	}

	/**
	 * Every link to the target resolves to page two, where the target is.
	 *
	 * @dataProvider documentsWithRightToLeftText
	 */
	public function testInternalLinkTargetSurvivesBidiProcessing($html)
	{
		$this->mpdf->WriteHTML($html);

		$this->assertArrayHasKey('target', $this->mpdf->internallink);
		$this->assertSame(2, $this->mpdf->internallink['target']['PAGE']);
		$this->assertNotEmpty($this->mpdf->links);

		foreach ($this->mpdf->links as $link) {
			$this->assertSame(2, $link[0]);
		}

		$output = $this->mpdf->Output('', 'S');

		/* Page objects run 3, 5, 7... so page two is `5 0 R`; an unmatched target is `1 0 R`. */
		$this->assertStringContainsString('/Dest [5 0 R', $output);
		$this->assertStringNotContainsString('/Dest [1 0 R', $output);
	}

	/**
	 * Documents with right-to-left text and a link to a target on page two.
	 */
	public function documentsWithRightToLeftText()
	{
		return [
			'Arabic paragraph before the target' => ['<a href="#target">Link</a><p>العربية</p><pagebreak /><a name="target">Target</a>'],
			'right-to-left body' => ['<body dir="rtl"><a href="#target">اذهب</a><pagebreak /><h2><a name="target"></a>الهدف</h2></body>'],
			'target inside Arabic text' => ['<p>نص <a href="#target">رابط</a></p><pagebreak /><p>قبل <a name="target">الهدف</a> بعد</p>'],
			'several links to one target' => ['<a href="#target">1</a> <a href="#target">2</a><p>عربي</p><pagebreak /><a name="target">T</a>'],
			'Hebrew text' => ['<a href="#target">Link</a><p>עברית</p><pagebreak /><a name="target">Target</a>'],
			'target inside a right-to-left span' => ['<a href="#target">Link</a><pagebreak /><p>abc <span dir="rtl"><a name="target"></a>עברית</span> abc</p>'],
			'target inside isolate control characters' => ['<a href="#target">Link</a><pagebreak /><p>&#x2067;<a name="target"></a>abc&#x2069; עברית</p>'],
			'target at the end of a right-to-left paragraph' => ['<a href="#target">Link</a><pagebreak /><p dir="rtl">نص عربي<a name="target"></a></p>'],
			'target after isolate control characters' => ['<a href="#target">Link</a><pagebreak /><p>&#x2067;عربي&#x2069;<a name="target"></a></p>'],
		];
	}

}
