<?php

namespace Issues;

use Mpdf\PageStreams;

/**
 * With use_kwt, a heading kept with its table inside a float paints no background over the float beside it
 */
class Issue2143Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	use PageStreams;

	/**
	 * Half the width of an A4 page, in points
	 */
	const MIDDLE = 297.64;

	/**
	 * The heading kept with its table in the right float: every fill stays in the right half
	 */
	public function testKeptHeadingInRightFloatStaysRight()
	{
		$fills = $this->fills('<div style="border: 1px solid black">
			<div style="float: left; width: 49%"><h1>Left</h1></div>
			<div style="float: right; width: 49%">
				<h1 style="background-color: yellow">Right</h1>
				<table><tr><td>Cell</td></tr></table>
			</div>
		</div>');

		$this->assertNotEmpty($fills);
		foreach ($fills as $fill) {
			$this->assertGreaterThan(self::MIDDLE, $fill[0]);
		}
	}

	/**
	 * The heading kept with its table in the left float: every fill stays in the left half
	 */
	public function testKeptHeadingInLeftFloatStaysLeft()
	{
		$fills = $this->fills('<div style="border: 1px solid black">
			<div style="float: left; width: 49%">
				<h1 style="background-color: yellow">Left</h1>
				<table><tr><td>Cell</td></tr></table>
			</div>
			<div style="float: right; width: 49%"><h1>Right</h1></div>
		</div>');

		$this->assertNotEmpty($fills);
		foreach ($fills as $fill) {
			$this->assertLessThan(self::MIDDLE, $fill[0] + $fill[1]);
		}
	}

	/**
	 * The heading kept with its table in a float inside a float: the fills of both floats and the heading stay in the
	 * outer float's half
	 */
	public function testKeptHeadingInNestedFloatStaysInItsFloat()
	{
		$fills = $this->fills('<div style="border: 1px solid black">
			<div style="float: left; width: 49%"><h1>Left</h1></div>
			<div style="float: right; width: 49%; background-color: #ccffcc">
				<div style="float: right; width: 60%; background-color: #ccccff">
					<h1 style="background-color: yellow">Inner</h1>
					<table><tr><td>Cell</td></tr></table>
				</div>
			</div>
		</div>');

		$this->assertNotEmpty($fills);
		foreach ($fills as $fill) {
			$this->assertGreaterThan(self::MIDDLE, $fill[0]);
		}
	}

	/**
	 * The filled rectangles the HTML draws on its first page with use_kwt on, each as its left edge and width in points
	 *
	 * @param string $html
	 *
	 * @return array[]
	 */
	private function fills($html)
	{
		preg_match_all('/^([\d.]+) [\d.]+ ([\d.]+) -[\d.]+ re f/m', $this->pages($this->render($html, ['use_kwt' => true]))[0], $fills, PREG_SET_ORDER);

		return array_map(function ($fill) {
			return [(float) $fill[1], (float) $fill[2]];
		}, $fills);
	}

}
