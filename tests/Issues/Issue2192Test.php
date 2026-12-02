<?php

namespace Issues;

use Mpdf\Mpdf;

/**
 * Text in a SIP/SMP font is written as hex strings of the codes its characters hold in the font's subsets, which the
 * replacement of {PAGENO}, {nbpg} and {nb} has to read as well as the Unicode other fonts are written in
 */
class Issue2192Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	use \Mpdf\PageStreams;

	/**
	 * The aliases are replaced in body text written in a subset font
	 */
	public function testPageNumberAliasesAreReplacedInBodyWithSubsetFont()
	{
		$mpdf = $this->subsetFontMpdf();
		$mpdf->WriteHTML('<p>{PAGENO} of {nbpg}</p><pagebreak /><p>{PAGENO} of {nb}</p>');

		$pages = $this->pages($mpdf->OutputBinaryData());

		$this->assertTrue($mpdf->fonts['freemono']['smp']);
		$this->assertSame(['1 of 2'], $this->texts($pages[0]));
		$this->assertSame(['2 of 2'], $this->texts($pages[1]));
	}

	/**
	 * Justified and letter-spaced text puts each character in a hex string of its own, followed by the spacing; the
	 * page number takes the alias's place and each of its digits keeps that spacing
	 */
	public function testAliasesSplitByCharacterSpacingAreReplaced()
	{
		$mpdf = $this->subsetFontMpdf();
		$mpdf->WriteHTML('<p style="letter-spacing: 2pt">{PAGENO} of {nb}</p><pagebreak /><p style="letter-spacing: 2pt">{nbpg}</p>');
		for ($i = 3; $i <= 10; $i++) {
			$mpdf->AddPage();
		}

		$pages = $this->pages($mpdf->OutputBinaryData());

		$this->assertSame(['1 of 10'], $this->texts($pages[0]));
		$this->assertStringContainsString('[<31>-181<20>-363<6F>-181<66>-181<20>-363<31>-181<30>-181] TJ', $pages[0]);
		$this->assertStringContainsString('[<31>-181<30>-181] TJ', $pages[1]);
	}

	/**
	 * Justified text keeps the alias whole between word spaces
	 */
	public function testAliasesInJustifiedTextAreReplaced()
	{
		$mpdf = $this->subsetFontMpdf();
		$mpdf->WriteHTML('<p style="text-align: justify">Page {PAGENO} of {nb} ' . str_repeat('lorem ipsum dolor sit amet ', 4) . '</p>');

		$texts = $this->texts($this->pages($mpdf->OutputBinaryData())[0]);

		$this->assertStringStartsWith('Page 1 of 1 lorem', $texts[0]);
	}

	/**
	 * A page number with characters past ASCII is written with the codes they are given in the subset
	 */
	public function testPageNumbersPastAsciiAreWrittenInTheSubset()
	{
		$mpdf = $this->subsetFontMpdf(['pagenumPrefix' => 'Página ']);
		$mpdf->WriteHTML('<p>{PAGENO}</p>');

		$pages = $this->pages($mpdf->OutputBinaryData());

		$subset = $mpdf->fonts['freemono']['subsets'][0];
		$text = '';
		foreach (str_split(implode('', $this->texts($pages[0]))) as $byte) {
			$text .= html_entity_decode('&#' . $subset[ord($byte)] . ';', ENT_QUOTES, 'UTF-8');
		}

		$this->assertSame('Página 1', $text);
	}

	/**
	 * Only text drawn in the first subset of a SIP/SMP font is read as ASCII: a core font writes its text in a literal
	 * string that can hold the alias's hex spelled out, and the further subsets give the same codes to other
	 * characters
	 */
	public function testHexOutsideTheFirstSubsetIsLeftAlone()
	{
		$codePoints = [];
		$mpdf = $this->subsetFontMpdf();
		$mpdf->WriteHTML('<p>x</p>');
		$cw = $mpdf->fonts['freemono']['cw'];
		for ($c = 0x100; count($codePoints) < 252; $c++) {
			if (ord($cw[2 * $c]) || ord($cw[2 * $c + 1])) {
				$codePoints[] = $c;
			}
		}

		// The 128th character on fills the second subset from code 1, so these four take the codes of "{nb}" there
		$lookalikes = [$codePoints[249], $codePoints[236], $codePoints[224], $codePoints[251]];
		$characters = array_map(function ($c) {
			return html_entity_decode('&#' . $c . ';', ENT_QUOTES, 'UTF-8');
		}, $codePoints);
		$lookalike = implode('', array_map(function ($c) {
			return html_entity_decode('&#' . $c . ';', ENT_QUOTES, 'UTF-8');
		}, $lookalikes));

		$mpdf = $this->subsetFontMpdf();
		$mpdf->WriteHTML('<p>' . implode('', $characters) . '</p><p>' . $lookalike . '</p><p><span style="font-family: chelvetica">&lt;7B6E627D&gt; {nb}</span></p>');

		$page = $this->pages($mpdf->OutputBinaryData())[0];

		$font = $mpdf->fonts['freemono'];
		$this->assertSame([[1, 0x7B], [1, 0x6E], [1, 0x62], [1, 0x7D]], array_map(function ($c) use ($font) {
			return $font['subsetCodes'][$c];
		}, $lookalikes), 'The lookalike characters no longer take the codes of "{nb}" in the second subset');
		$this->assertStringContainsString('/F' . $font['subsetfontids'][1] . ' 11 Tf <7B6E627D>', $page);
		$this->assertStringContainsString('(<7B6E627D> 1)', $page);
	}

	/**
	 * A page number character the font cannot draw is written as its missing glyph, as the text around it would be,
	 * and is not added to the subset
	 */
	public function testPageNumberCharactersTheFontLacksAreDrawnAsTheMissingGlyph()
	{
		$mpdf = $this->subsetFontMpdf();
		$mpdf->pagenumPrefix = '中';
		$mpdf->WriteHTML('<p>Page {PAGENO}</p>');

		$page = $this->pages($mpdf->OutputBinaryData())[0];

		$this->assertStringContainsString('<50616765200031> Tj', $page);
		$this->assertCount(128, $mpdf->fonts['freemono']['subsets'][0]);
	}

	/**
	 * An uncompressed document in a SMP font
	 *
	 * @param array $config
	 *
	 * @return \Mpdf\Mpdf
	 */
	private function subsetFontMpdf($config = [])
	{
		$mpdf = new Mpdf($config + ['default_font' => 'freemono']);
		$mpdf->SetCompression(false);

		return $mpdf;
	}

	/**
	 * The hex strings of each text object that draws any, joined and decoded byte for byte
	 *
	 * @param string $page
	 *
	 * @return string[]
	 */
	private function texts($page)
	{
		preg_match_all('/BT (.*?) ET/s', $page, $objects);

		$texts = [];
		foreach ($objects[1] as $object) {
			if (preg_match_all('/<([0-9A-F]+)>/', $object, $strings)) {
				$texts[] = hex2bin(implode('', $strings[1]));
			}
		}

		return $texts;
	}

}
