<?php

namespace Issues;

use Mpdf\PageStreams;

/**
 * A table column with a percentage width takes no room the other columns need for their content
 */
class Issue2205Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	use PageStreams;

	/**
	 * A width="100%" column leaves the other columns their minimum width, so the words of a nested table stay whole
	 *
	 * @dataProvider provideBadgeText
	 *
	 * @param string $badge
	 */
	public function testPercentageColumnDoesNotTakeTheMinimumWidthOfTheOtherColumns($badge)
	{
		$runs = $this->textRuns('<table width="100%"><tr>
			<td style="white-space: nowrap; width: 1px;">Status label:</td>
			<td><table><tr><td>' . $badge . '</td></tr></table></td>
			<td width="100%">&nbsp;</td>
		</tr></table>');

		$this->assertSame(array_merge(['Status label:'], explode(' ', $badge), [' ']), $runs);
	}

	/**
	 * Badge texts, each drawn as one run per word
	 *
	 * @return array
	 */
	public function provideBadgeText()
	{
		return [
			['CREATED'],
			['IN PROGRESS'],
			['AWAITING VALIDATION'],
		];
	}

	/**
	 * A percentage share smaller than the column's content keeps the column at its minimum width
	 */
	public function testPercentageColumnKeepsItsMinimumWidth()
	{
		$runs = $this->textRuns('<table width="100%"><tr>
			<td width="5%">EAN13P2</td>
			<td>Description</td>
		</tr></table>');

		$this->assertSame(['EAN13P2', 'Description'], $runs);
	}

	/**
	 * The text the HTML draws on its first page, one entry per Tj
	 *
	 * @param string $html
	 *
	 * @return string[]
	 */
	private function textRuns($html)
	{
		preg_match_all('/\((.*?)\) Tj/', $this->pages($this->render($html))[0], $m);

		return $m[1];
	}

}
