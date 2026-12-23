<?php

namespace Issues;

/**
 * A table nested in a tfoot, or in a thead or tbody of a table with a tfoot, stays linked to the row it is in when the
 * footer rows move to the end of the table
 */
class Issue2011Test extends \Mpdf\BaseMpdfTest
{

	/**
	 * The document renders without "Trying to access array offset on null"
	 *
	 * @dataProvider nestedTableHtmlProvider
	 */
	public function testNestedTableInTfoot($html)
	{
		$this->mpdf->WriteHTML($html);

		$this->assertStringStartsWith('%PDF-', $this->mpdf->OutputBinaryData());
	}

	/**
	 * The snippet from the issue, and a table with nested tables in its thead, tfoot and tbody
	 *
	 * @return array
	 */
	public function nestedTableHtmlProvider()
	{
		return [
			['<table><tfoot><tr><td><table><tr><td></td></tr></table></td></tr></tfoot></table>'],
			[
				'<table><thead><tr><td><table><tr><td>head</td></tr></table></td></tr></thead>'
				. '<tfoot><tr><td><table><tr><td>foot</td></tr></table></td></tr></tfoot>'
				. '<tbody><tr><td>body</td></tr><tr><td><table><tr><td>body</td></tr></table></td></tr></tbody></table>'
			],
		];
	}

}
