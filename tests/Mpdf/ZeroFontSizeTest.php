<?php

namespace Mpdf;

class ZeroFontSizeTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	use PageStreams;

	const ARABIC = 'مرحبا بالعالم';

	/**
	 * The content stream of the first page the HTML renders to
	 *
	 * @param string $html
	 *
	 * @return string
	 */
	private function contentStream($html)
	{
		$pages = $this->pages($this->render($html, ['mode' => 'utf-8']));

		return $pages[0];
	}

	/**
	 * Character and word spacing are written to the content stream as a per mille of the font size,
	 * so a font size of zero used to end the document with a division by zero on PHP 8. See
	 * mpdf/mpdf#1888.
	 */
	public function testShapedTextAtAZeroFontSizeIsWritten()
	{
		$stream = $this->contentStream('<p style="font-family: dejavusans; font-size: 0">' . self::ARABIC . '</p>');

		$this->assertStringContainsString('0.000 Tf', $stream);
		$this->assertStringContainsString('TJ', $stream);
		$this->assertStringNotContainsString('INF', $stream);
		$this->assertStringNotContainsString('NAN', $stream);
	}

	/**
	 * The same division sets the inter-word adjustment of justified text that is spaced out
	 */
	public function testJustifiedSpacedTextAtAZeroFontSizeIsWritten()
	{
		$stream = $this->contentStream(
			'<p style="font-family: dejavusans; font-size: 0; text-align: justify; letter-spacing: 1px">'
			. str_repeat('hello world ', 30)
			. '</p>'
		);

		$this->assertStringContainsString('0.000 Tf', $stream);
		$this->assertStringContainsString(') 0(', $stream);
	}

	/**
	 * Spaced, shaped text at an ordinary size is drawn as it was
	 */
	public function testShapedTextAtANormalFontSizeIsStillWritten()
	{
		$stream = $this->contentStream(
			'<p style="font-family: dejavusans; font-size: 12pt; letter-spacing: 1px">' . self::ARABIC . '</p>'
		);

		$this->assertStringContainsString('12.000 Tf', $stream);
		$this->assertStringContainsString('TJ', $stream);
	}

}
