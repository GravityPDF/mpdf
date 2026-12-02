<?php

namespace Issues;

use Mpdf\Mpdf;

class Issue2214Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * Ending columns works out an offset for every column, including one that holds breakpoints but printed nothing
	 *
	 * The default font sets the lines where the issue's content leaves a column empty; core fonts do not, so this
	 * does not use BaseMpdfTest's core-font mode
	 *
	 * @dataProvider columnContentProvider
	 *
	 * @param int $columns
	 * @param int $words
	 * @param int $repeat
	 */
	public function testEndingColumnsWithAnEmptyColumnRenders($columns, $words, $repeat)
	{
		$item = '<h4>Voice</h4><p>' . str_repeat('Description ', $words) . '</p><br />';

		$mpdf = new Mpdf();
		$mpdf->WriteHTML(
			'<columns column-count="' . $columns . '" column-gap="15" />'
			. str_repeat($item, $repeat)
			. '<columns column-count="1" /><p>After the columns</p>'
		);

		$this->assertStringStartsWith('%PDF-', $mpdf->OutputBinaryData());
	}

	/**
	 * Column counts and item counts that leave the last column(s) with a breakpoint at the top and nothing printed
	 *
	 * @return array
	 */
	public function columnContentProvider()
	{
		return [
			'two columns, second one empty' => [2, 8, 7],
			'two columns on the second page, second one empty' => [2, 8, 21],
			'three columns, second and third empty' => [3, 3, 8],
			'three columns, third empty' => [3, 3, 16],
		];
	}

}
