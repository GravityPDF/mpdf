<?php

namespace Issues;

class Issue2008Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * A single quoted value keeps the double quotes inside it instead of ending at the first one
	 */
	public function testSingleQuotedAttributeValueContainingDoubleQuotesIsPreserved()
	{
		$mpdf = new \Mpdf\Mpdf();
		$mpdf->WriteHTML('<bookmark content=\'He said "hi"\' />Body');

		$this->assertSame('He said "hi"', $mpdf->BMoutlines[0]['t']);
	}

	/**
	 * A QR code's JSON in single quotes reaches the barcode whole, along with the attribute after it
	 */
	public function testBarcodeCodeInSingleQuotesContainingDoubleQuotesIsNotTruncated()
	{
		$mpdf = new \Mpdf\Mpdf();
		$mpdf->WriteHTML(
			'<barcode code=\'{"t":1,"d":5}\' type="qr"/>',
			\Mpdf\HTMLParserMode::DEFAULT_MODE,
			true,
			false
		);

		$textBuffer = '';
		foreach ($mpdf->textbuffer as $text) {
			$textBuffer .= $text[0];
		}

		$this->assertStringContainsString('s:4:"code";s:13:"{"t":1,"d":5}"', $textBuffer);
		$this->assertStringContainsString('s:5:"btype";s:2:"QR"', $textBuffer);
	}

	/**
	 * Each bookmark tag is read to the title and level the attributes give, whatever the quoting
	 *
	 * @dataProvider bookmarkProvider
	 *
	 * @param string $tag
	 * @param string $title
	 * @param string $level
	 */
	public function testBookmarkAttributes($tag, $title, $level)
	{
		$mpdf = new \Mpdf\Mpdf();
		$mpdf->WriteHTML('<bookmark content="Top" level="0" />' . $tag . 'Body');

		$this->assertSame($title, $mpdf->BMoutlines[1]['t']);
		$this->assertSame($level, $mpdf->BMoutlines[1]['l']);
	}

	/**
	 * Bookmark tags mixing quote styles, with the title and level each should give
	 *
	 * @return array
	 */
	public function bookmarkProvider()
	{
		return [
			'double quotes in the middle' => ['<bookmark content=\'a "b" c\' level="1" />', 'a "b" c', '1'],
			'single quoted level after' => ['<bookmark content=\'a "b" c\' level=\'1\' />', 'a "b" c', '1'],
			'single quoted value last' => ['<bookmark level="1" content=\'a "b" c\' />', 'a "b" c', '1'],
			'apostrophe in double quotes' => ['<bookmark content="it\'s" level=\'1\' />', 'it\'s', '1'],
			'unquoted values' => ['<bookmark content=plain level=1 />', 'plain', '1'],
			'attribute text inside a value' => ['<bookmark level="1" content=\'set level="0" here\' />', 'set level="0" here', '1'],
			'equals and double quotes' => ['<bookmark content=\'x="y"\' level="1" />', 'x="y"', '1'],
		];
	}

}
