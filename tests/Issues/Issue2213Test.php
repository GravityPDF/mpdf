<?php

namespace Issues;

/**
 * Text rotated by 90 degrees in a header cell keeps its vertical-align where the header is repeated on later pages
 */
class Issue2213Test extends \Mpdf\BaseMpdfTest
{

	/**
	 * The rotated text sits at the same height in the repeated header on page 2 as in the header on page 1
	 *
	 * @dataProvider provideVerticalAlign
	 */
	public function testRotatedHeaderCellKeepsItsVerticalAlignWhenTheHeaderIsRepeated($verticalAlign)
	{
		$th = '<th style="height: 3cm; width: 8mm; vertical-align: ' . $verticalAlign . '; text-rotate: 90">Day</th>';
		$html = '<table><thead><tr><th>Name</th>' . $th . '</tr></thead><tbody>';
		for ($i = 0; $i < 80; $i++) {
			$html .= '<tr><td>Row ' . $i . '</td><td>x</td></tr>';
		}
		$html .= '</tbody></table>';

		$this->mpdf->WriteHTML($html);

		$this->assertGreaterThan(1, count($this->mpdf->pages));
		$this->assertEqualsWithDelta(
			$this->rotationOriginY($this->mpdf->pages[1]),
			$this->rotationOriginY($this->mpdf->pages[2]),
			1.0
		);
	}

	/**
	 * Each vertical-align a cell can take
	 *
	 * @return array
	 */
	public function provideVerticalAlign()
	{
		return [
			['top'],
			['middle'],
			['bottom'],
		];
	}

	/**
	 * The y of the origin the page's first 90 degree rotation moves to
	 *
	 * @param string $page The page's content stream
	 * @return float
	 */
	private function rotationOriginY($page)
	{
		$this->assertSame(1, preg_match('/q 0\.00000 1\.00000 -1\.00000 0\.00000 [\d.]+ ([\d.]+) cm/', $page, $m));

		return (float) $m[1];
	}

}
