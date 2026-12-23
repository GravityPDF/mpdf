<?php

namespace Issues;

class Issue1864Test extends \Mpdf\BaseMpdfTest
{

	/**
	 * A border-color written as a colour function with spaces after its commas draws the border in that colour
	 *
	 * @dataProvider borderStyleProvider
	 *
	 * @param string $style
	 */
	public function testBorderColorFunctionWithSpaces($style)
	{
		$this->mpdf->SetCompression(false);
		$this->mpdf->WriteHTML('<table><tr><td style="border-width: 1px; border-color: hsl(0, 100%, 50%); border-style: ' . $style . '">Testing</td></tr></table>');
		$this->mpdf->WriteHTML('<div style="border-width: 1px; border-color: rgb(255, 0, 0); border-style: ' . $style . '">Testing</div>');

		$this->assertStringContainsString('1.000 0.000 0.000 RG', $this->mpdf->OutputBinaryData());
	}

	/**
	 * Every border style, including those that shade the colour
	 *
	 * @return array[]
	 */
	public function borderStyleProvider()
	{
		return [
			['solid'],
			['dashed'],
			['double'],
			['groove'],
			['ridge'],
			['inset'],
			['outset'],
		];
	}

}
