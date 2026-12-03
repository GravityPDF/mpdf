<?php

namespace Mpdf;

/**
 * Whether an href is classified as a named destination or an external target.
 *
 * Asserted against the emitted PDF because the two render identically — a misclassified link is
 * clickable and simply goes to page 1.
 */
class LinkTest extends BaseMpdfTest
{

	use PageStreams;

	/**
	 * The PDF default border is 1pt, so a link dictionary without /Border gets a box drawn around it by viewers that
	 * honour the default (poppler does; Ghostscript and Chrome do not).
	 *
	 * @dataProvider hrefProvider
	 */
	public function testALinkIsWrittenWithoutABorder($href)
	{
		$this->mpdf->WriteHTML(sprintf('<p><a href="%s">link</a></p>', $href));

		$output = $this->mpdf->Output(null, 'S');

		$this->assertSame(1, preg_match('/<<\/Type \/Annot \/Subtype \/Link.*?endobj/s', $output, $match));

		$link = $match[0];

		/* The entry has to land inside the dictionary: written after the closing `>>` it is ignored. */
		$this->assertStringContainsString(' /Border [0 0 0]', substr($link, 0, strrpos($link, '>>')));
	}

	public function hrefProvider()
	{
		return [
			'page' => ['@1'],
			'named anchor' => ['#target'],
			'uri' => ['https://example.com/page'],
		];
	}

	/**
	 * @dataProvider externalHrefProvider
	 */
	public function testAnHttpHrefIsWrittenAsAUri($href)
	{
		$this->mpdf->WriteHTML(sprintf('<p><a href="%s">link</a></p>', $href));

		$output = $this->mpdf->Output(null, 'S');

		$this->assertStringContainsString('/URI (' . $href . ')', $output);
		$this->assertStringNotContainsString('/Dest', $output);
	}

	public function externalHrefProvider()
	{
		return [
			// The regression: no dot anywhere, so each was read as a named anchor.
			'dotless host' => ['http://localhost/entry?id=1'],
			'dotless host with port' => ['http://localhost:8080/entry?id=1'],
			'single label host' => ['https://intranet/page'],
			'uppercase scheme' => ['HTTP://localhost/entry'],
			'tel' => ['tel:+441234567890'],
			'sms' => ['sms:+441234567890'],
			'dotless mailto' => ['mailto:admin@localhost'],
			'dotless ftp' => ['ftp://localhost/file'],
			'dotless ftps' => ['ftps://localhost/file'],

			// Already worked, by accident of the dot.
			'dotted host' => ['https://example.com/page'],
			'dotted mailto' => ['mailto:someone@example.com'],
		];
	}

	/** Unlisted schemes keep their old behaviour. Pinned so widening the list is a deliberate choice. */
	public function testADotlessHrefUnderAnUnlistedSchemeIsUnchanged()
	{
		$this->mpdf->WriteHTML('<p><a href="file:///tmp/report">download</a></p>');

		$output = $this->mpdf->Output(null, 'S');

		$this->assertStringContainsString('/Dest', $output);
		$this->assertStringNotContainsString('/URI', $output);
	}

	/**
	 * Images and meters resolve their link's href when their tag opens, apart from the text runs in printbuffer().
	 *
	 * @dataProvider objectProvider
	 */
	public function testAnObjectInsideADotlessLinkIsWrittenAsAUri($object)
	{
		$this->mpdf->WriteHTML(sprintf('<p><a href="tel:+441234567890">%s</a></p>', $object));

		$output = $this->mpdf->Output(null, 'S');

		$this->assertStringContainsString('/URI (tel:+441234567890)', $output);
		$this->assertStringNotContainsString('/Dest', $output);
	}

	/**
	 * An object inside a link to a named anchor still jumps to that anchor's page.
	 *
	 * @dataProvider objectProvider
	 */
	public function testAnObjectInsideAnAnchorLinkStillNamesADestination($object)
	{
		$this->mpdf->WriteHTML(sprintf('<p><a href="#target">%s</a></p>', $object));
		$this->mpdf->AddPage();
		$this->mpdf->WriteHTML('<p><a name="target"></a>here</p>');

		$output = $this->mpdf->Output(null, 'S');

		$this->assertStringContainsString('/Dest [' . $this->pageObjects($output)[1] . ' 0 R', $output);
		$this->assertStringNotContainsString('/URI', $output);
	}

	/**
	 * A text circle draws no link yet (#920), but it must not register a dotless URL as an internal link either.
	 */
	public function testATextCircleInsideADotlessLinkRegistersNoInternalLink()
	{
		$this->mpdf->WriteHTML('<p><a href="tel:+441234567890"><textcircle r="10mm" top-text="Call us" style="font-size: 10pt" /></a></p>');

		$this->assertSame([], $this->mpdf->internallink);
	}

	/**
	 * One of each object tag whose link is drawn.
	 *
	 * @return array
	 */
	public function objectProvider()
	{
		return [
			'image' => ['<img src="' . $this->pngImage() . '" width="20" />'],
			'meter' => ['<meter value="0.5"></meter>'],
		];
	}

	public function testAHashHrefStillNamesADestination()
	{
		/* Only "#name" is pinned: a bare "name" is rewritten by GetFullPath, so it depends on basepath. */
		$this->mpdf->WriteHTML('<p><a href="#chapter1">link</a></p>');

		$output = $this->mpdf->Output(null, 'S');

		$this->assertStringContainsString('/Dest', $output);
		$this->assertStringNotContainsString('/URI', $output);
	}

	public function testABareNameStillNamesADestination()
	{
		/* Cleared because an earlier test's $_SERVER can leave one, and GetFullPath would then make the name a URL. */
		$this->mpdf->basepath = '';
		$this->mpdf->WriteHTML('<p><a href="chapter1">link</a></p>');

		$output = $this->mpdf->Output(null, 'S');

		$this->assertStringContainsString('/Dest', $output);
		$this->assertStringNotContainsString('/URI', $output);
	}

	public function testANamedAnchorResolvesToItsOwnPage()
	{
		$this->mpdf->WriteHTML('<p><a href="#target">to target</a></p>');
		$this->mpdf->AddPage();
		$this->mpdf->WriteHTML('<p><a name="target"></a>here</p>');

		$output = $this->mpdf->Output(null, 'S');

		/* Page objects run 3, 5, 7... so page two is `5 0 R`; an unmatched anchor would be `1 0 R`. */
		$this->assertStringContainsString('/Dest [5 0 R', $output);
		$this->assertStringNotContainsString('/Dest [1 0 R', $output);
	}

	public function testAnAtPrefixedHrefStaysAPageReference()
	{
		$this->mpdf->WriteHTML('<p><a href="@1">page one</a></p>');

		$output = $this->mpdf->Output(null, 'S');

		$this->assertStringContainsString('/Dest [3 0 R', $output);
		$this->assertStringNotContainsString('/URI', $output);
	}

	public function testAnAtPrefixedHrefPointsAtTheNumberedPage()
	{
		$this->mpdf->WriteHTML('<p><a href="@3">page three</a></p>');
		$this->mpdf->AddPage();
		$this->mpdf->AddPage();

		$output = $this->mpdf->Output(null, 'S');

		/* Page three is `7 0 R`, following the 3, 5, 7... numbering above. */
		$this->assertStringContainsString('/Dest [7 0 R', $output);
		$this->assertStringNotContainsString('/URI', $output);
	}
}
