<?php

namespace Issues;

class Issue2127Test extends \Mpdf\BaseMpdfTest
{

	/**
	 * AddPage() turns the page it is asked to when @page rules are in use
	 */
	public function testAddPageOrientationIsKeptWhenPageCssIsUsed()
	{
		$this->mpdf->WriteHTML('<style>@page :first { margin-top: 30mm; } @page { margin-top: 10mm; }</style><p>one</p>');
		$this->mpdf->AddPage('L');
		$this->mpdf->WriteHTML('<p>two</p>');
		$this->mpdf->AddPage('P');
		$this->mpdf->WriteHTML('<p>three</p>');

		$this->assertOrientations(['P', 'L', 'P']);
	}

	/**
	 * A <pagebreak> turns the page it asks to when @page rules are in use
	 */
	public function testPagebreakOrientationIsKeptWhenPageCssIsUsed()
	{
		$this->mpdf->WriteHTML('<style>@page { margin-top: 10mm; }</style><p>one</p>'
			. '<pagebreak orientation="L" /><p>two</p><pagebreak orientation="P" /><p>three</p>');

		$this->assertOrientations(['P', 'L', 'P']);
	}

	/**
	 * Text running on from a page turned by AddPage() goes onto pages turned the same way
	 */
	public function testPagesRunOnInTheOrientationAskedFor()
	{
		$this->mpdf->WriteHTML('<style>@page { margin-top: 10mm; }</style><p>one</p>');
		$this->mpdf->AddPage('L');
		$this->mpdf->WriteHTML(str_repeat('<p>two</p>', 30));

		$this->assertGreaterThan(2, $this->mpdf->page);
		$this->assertOrientations(array_merge(['P'], array_fill(0, $this->mpdf->page - 1, 'L')));
	}

	/**
	 * A <pagebreak> with a sheet size turns the new sheet the way it asks
	 */
	public function testPagebreakSheetSizeKeepsTheOrientationAskedFor()
	{
		$this->mpdf->WriteHTML('<style>@page { margin-top: 10mm; }</style><p>one</p>'
			. '<pagebreak sheet-size="A5" orientation="L" /><p>two</p>');

		$this->assertOrientations(['P', 'L']);
		$this->assertEqualsWithDelta(210, $this->mpdf->pageDim[2]['w'], 0.1);
		$this->assertEqualsWithDelta(148, $this->mpdf->pageDim[2]['h'], 0.1);
	}

	/**
	 * A named page with no size of its own takes the orientation asked for
	 */
	public function testNamedPageWithoutSizeTakesTheOrientationAskedFor()
	{
		$this->mpdf->WriteHTML('<style>@page plain { margin-top: 20mm; }</style><p>one</p>'
			. '<pagebreak page-selector="plain" orientation="L" /><p>two</p>');

		$this->assertOrientations(['P', 'L']);
	}

	/**
	 * A page leaving a named landscape page for one with no size goes back to the document's orientation
	 */
	public function testLeavingANamedLandscapePageGoesBackToTheDefaultOrientation()
	{
		$this->mpdf->WriteHTML('<style>@page wide { size: landscape; } @page plain { margin-top: 20mm; }</style>'
			. '<p>one</p><div style="page: wide">two</div><div style="page: plain">three</div>'
			. '<pagebreak page-selector="wide" /><p>four</p><pagebreak page-selector="plain" /><p>five</p>');

		$this->assertOrientations(['P', 'L', 'P', 'L', 'P']);
	}

	/**
	 * A size or sheet size given by a named @page rule wins over the orientation AddPage() and <pagebreak> ask for
	 *
	 * @dataProvider explicitSizeProvider
	 *
	 * @param string $size The named page's CSS size declaration
	 * @param string $orientation The orientation asked for
	 * @param string $expected
	 */
	public function testExplicitPageSizeWins($size, $orientation, $expected)
	{
		$this->mpdf->WriteHTML('<style>@page sized { ' . $size . '; margin: 10mm; }</style><p>one</p>'
			. '<pagebreak page-selector="sized" orientation="' . $orientation . '" /><p>two</p>');
		$this->mpdf->AddPage($orientation);
		$this->mpdf->WriteHTML('<p>three</p>');

		$this->assertOrientations(['P', $expected, $expected]);
	}

	/**
	 * Explicit page and sheet sizes, each with the orientation that goes against it
	 *
	 * @return array
	 */
	public function explicitSizeProvider()
	{
		return [
			'portrait' => ['size: portrait', 'L', 'P'],
			'landscape' => ['size: landscape', 'P', 'L'],
			'width and height' => ['size: 150mm 100mm', 'P', 'L'],
			'portrait sheet' => ['sheet-size: A5', 'L', 'P'],
			'landscape sheet' => ['sheet-size: A5-L', 'P', 'L'],
		];
	}

	/**
	 * Each page is turned the given way, landscape when it is wider than it is tall
	 *
	 * @param string[] $expected One P or L for each page
	 */
	private function assertOrientations($expected)
	{
		$actual = [];
		foreach ($this->mpdf->pageDim as $page => $dim) {
			$actual[$page - 1] = $dim['w'] > $dim['h'] ? 'L' : 'P';
		}

		$this->assertSame($expected, $actual);
	}

}
