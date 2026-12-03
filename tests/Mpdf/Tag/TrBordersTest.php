<?php

namespace Mpdf\Tag;

use Mpdf\Mpdf;

class TrBordersTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * Renders a collapsed two-by-two table whose cells all have a black border, the first row styled with $rowStyle
	 *
	 * @param string $rowStyle
	 * @return string the uncompressed PDF
	 */
	private function render($rowStyle)
	{
		$mpdf = new Mpdf();
		$mpdf->compress = false;
		$mpdf->WriteHTML(
			'<style>table { border-collapse: collapse } td { border: 1px solid #000000 }</style>'
			. '<table>'
			. '<tr' . ($rowStyle ? ' style="' . $rowStyle . '"' : '') . '><td>a</td><td>b</td></tr>'
			. '<tr><td>c</td><td>d</td></tr>'
			. '</table>'
		);

		return $mpdf->Output('', 'S');
	}

	/**
	 * Collapsed cell borders are stroked one segment at a time
	 *
	 * @param string $pdf
	 * @return array[]
	 */
	private function segments($pdf)
	{
		$matches = [];
		preg_match_all('/([\d.]+) ([\d.]+) m ([\d.]+) ([\d.]+) l S/', $pdf, $matches, PREG_SET_ORDER);

		return $matches;
	}

	/**
	 * The segments drawn level, which are the top and bottom borders of the cells
	 *
	 * @param string $pdf
	 * @return int
	 */
	private function horizontalSegments($pdf)
	{
		$horizontal = 0;
		foreach ($this->segments($pdf) as $segment) {
			if ($segment[2] === $segment[4]) {
				$horizontal++;
			}
		}

		return $horizontal;
	}

	/**
	 * How many segments are stroked in the red the row borders use; one colour change can cover several strokes
	 *
	 * @param string $pdf
	 * @return int
	 */
	private function redSegments($pdf)
	{
		$matches = [];
		preg_match_all('/([\d.]+ [\d.]+ [\d.]+) RG|[\d.]+ [\d.]+ m [\d.]+ [\d.]+ l S/', $pdf, $matches, PREG_SET_ORDER);

		$red = 0;
		$colour = '';
		foreach ($matches as $match) {
			if (!empty($match[1])) {
				$colour = $match[1];
			} elseif ($colour === '1.000 0.000 0.000') {
				$red++;
			}
		}

		return $red;
	}

	/**
	 * A row that names one side used to be handed the other sides as null, which resolved to a border of zero width
	 * and switched off the top and bottom borders the cells had asked for. See mpdf/mpdf#2224.
	 */
	public function testARowBorderOnOneSideLeavesTheCellBordersAlone()
	{
		$this->assertSame(
			$this->horizontalSegments($this->render('')),
			$this->horizontalSegments($this->render('border-left: 2px solid #ff0000'))
		);
	}

	/**
	 * The left border takes the place of the first cell's own, so no segment is added or lost
	 */
	public function testARowBorderOnOneSideLeavesTheCountOfSegmentsAlone()
	{
		$this->assertSame(
			count($this->segments($this->render(''))),
			count($this->segments($this->render('border-left: 2px solid #ff0000')))
		);
	}

	/**
	 * Reading the sides a row did not set raised "Undefined array key" on PHP 8
	 */
	public function testARowBorderOnOneSideRaisesNoWarnings()
	{
		$raised = [];
		set_error_handler(function ($errno, $errstr) use (&$raised) {
			$raised[] = $errstr;

			return true;
		});

		try {
			$this->render('border-left: 2px solid #ff0000');
		} finally {
			restore_error_handler();
		}

		$this->assertSame([], $raised);
	}

	/**
	 * The left border the row sets is drawn
	 */
	public function testARowBorderOnTheLeftIsStillDrawn()
	{
		$this->assertSame(1, $this->redSegments($this->render('border-left: 2px solid #ff0000')));
	}

	/**
	 * Tr::close() reads trborder-right but tested trborder-left, so a row that named only its right side never
	 * reached the code that draws it. See mpdf/mpdf#1623.
	 */
	public function testARowBorderOnTheRightIsDrawn()
	{
		$this->assertSame(1, $this->redSegments($this->render('border-right: 2px solid #ff0000')));
	}

	/**
	 * The row's right border goes on its last cell only, and the other cell borders stay as they were
	 */
	public function testARowBorderOnTheRightLeavesTheCountOfSegmentsAlone()
	{
		$this->assertSame(
			count($this->segments($this->render(''))),
			count($this->segments($this->render('border-right: 2px solid #ff0000')))
		);
	}

	/**
	 * Td::open() applied a row's borders only when the row also set a left one, so a top or bottom border on its own
	 * was dropped
	 *
	 * @dataProvider topAndBottomProvider
	 *
	 * @param string $side
	 * @param int $segments
	 */
	public function testARowBorderOnTheTopOrBottomAloneIsDrawn($side, $segments)
	{
		$this->assertSame($segments, $this->redSegments($this->render('border-' . $side . ': 2px solid #ff0000')));
	}

	/**
	 * The first row's sides and the red segments each draws: the bottom edge is shared with the row below, whose
	 * cells stroke it again
	 *
	 * @return array[]
	 */
	public function topAndBottomProvider()
	{
		return [
			'top' => ['top', 2],
			'bottom' => ['bottom', 4],
		];
	}

	/**
	 * Without a row border nothing red is drawn, which is what the counts above rest on
	 */
	public function testARowWithNoBorderOfItsOwnDrawsNone()
	{
		$this->assertSame(0, $this->redSegments($this->render('')));
	}

}
