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

		preg_match_all('#/Dest \[(\d+) 0 R /XYZ 0 ([\d.]+) null\]#', $this->annotations($pdf)[0], $destinations, PREG_SET_ORDER);

		/* A table of contents links each entry twice: its text and its page number */
		$this->assertCount($toc ? 4 : 2, $destinations);

		foreach ($destinations as $i => $destination) {
			$this->assertSame($i < count($destinations) / 2 ? $pages[1] : $pages[3], $destination[1]);
			/* Both headings sit at the top margin of their page, give or take their own margins */
			$this->assertEqualsWithDelta((297 - 20) * Mpdf::SCALE, (float) $destination[2], 20);
		}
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
