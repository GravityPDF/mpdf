<?php

namespace Mpdf;

/**
 * A keep-with-table block is held back with the table after it, and moved with that table to the next page when
 * the table does not fit. The destinations made inside the block move with it.
 */
class KeepWithTableTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{
	use PageStreams;

	/**
	 * mpdf/mpdf#2233: the destinations of a kept block that did not move stayed marked as kept, so the next kept
	 * block that did move took them along to its own page
	 *
	 * @dataProvider headingProvider
	 *
	 * @param string $heading HTML for a kept heading named by %s
	 * @param bool $toc Whether the links to the headings come from a table of contents
	 */
	public function testAnEarlierDestinationStaysPutWhenALaterKeptTableMoves($heading, $toc)
	{
		$mpdf = $this->mpdf(['use_kwt' => true, 'margin_top' => 20, 'h2toc' => $toc ? ['H2' => 0] : []]);

		$mpdf->WriteHTML($toc
			? '<tocpagebreak links="on" />'
			: '<p><a href="#STAYS">Stays</a> <a href="#MOVES">Moves</a></p><pagebreak />');

		$mpdf->WriteHTML(sprintf($heading, 'STAYS') . '<table><tr><td>Fits on page 2</td></tr></table>');

		$mpdf->WriteHTML('<pagebreak /><p>Page 3</p>');
		$mpdf->SetY(270);
		$mpdf->WriteHTML(sprintf($heading, 'MOVES') . '<table><tr><td style="height: 40mm">Moves to page 4</td></tr></table>');

		$pdf = $this->output($mpdf);
		$pages = $this->pageObjects($pdf);
		$contents = $this->pages($pdf);

		$this->assertStringContainsString('(STAYS)', $contents[1]);
		$this->assertStringContainsString('(MOVES)', $contents[3]);

		$destinations = $this->destinations($pdf);

		/* A table of contents links each entry twice: its text and its page number */
		$each = $toc ? 2 : 1;
		$this->assertSame(array_merge(array_fill(0, $each, $pages[1]), array_fill(0, $each, $pages[3])), array_column($destinations, 1));

		foreach ($destinations as $destination) {
			/* Both headings sit at the top margin of their page, give or take their own margins */
			$this->assertEqualsWithDelta((297 - 20) * Mpdf::SCALE, (float) $destination[2], 20);
		}
	}

	/**
	 * A kept block with no table after it is never printed, so its destinations stayed marked as kept until a later
	 * kept block's table moved and took them along
	 */
	public function testADestinationInAKeptBlockWithoutATableStaysPutWhenALaterKeptTableMoves()
	{
		$mpdf = $this->mpdf(['use_kwt' => true, 'margin_top' => 20]);

		$mpdf->WriteHTML('<p><a href="#STAYS">Stays</a> <a href="#MOVES">Moves</a></p><pagebreak /><p>Page 2</p>');
		$mpdf->SetY(200);
		$mpdf->WriteHTML('<div keep-with-table="1"><a name="STAYS"></a>STAYS</div><p>No table</p>');
		$mpdf->SetY(265);
		$mpdf->WriteHTML('<div keep-with-table="1"><a name="MOVES"></a>MOVES</div><table><tr><td style="height: 40mm">Moves to page 3</td></tr></table>');

		$pdf = $this->output($mpdf);
		$pages = $this->pageObjects($pdf);

		$contents = $this->pages($pdf);

		$this->assertStringContainsString('(MOVES)', $contents[2]);

		$destinations = $this->destinations($pdf);

		$this->assertSame([$pages[1], $pages[2]], array_column($destinations, 1));
		$this->assertEqualsWithDelta((297 - 200) * Mpdf::SCALE, (float) $destinations[0][2], 1);
	}

	/**
	 * The page object and top of each link destination on the first page, in the order the links are drawn
	 *
	 * @param string $pdf
	 *
	 * @return array Matches of [, page object number, top in points]
	 */
	private function destinations($pdf)
	{
		preg_match_all('#/Dest \[(\d+) 0 R /XYZ 0 ([\d.]+) null\]#', $this->annotations($pdf)[0], $destinations, PREG_SET_ORDER);

		return $destinations;
	}

	/**
	 * The ways a kept heading makes a destination
	 *
	 * @return array
	 */
	public function headingProvider()
	{
		return [
			'automatic table of contents entry' => ['<h2 keep-with-table="1">%s</h2>', true],
			'tocentry' => ['<div keep-with-table="1"><tocentry content="%1$s" />%1$s</div>', true],
			'named anchor' => ['<div keep-with-table="1"><a name="%1$s"></a>%1$s</div>', false],
		];
	}
}
