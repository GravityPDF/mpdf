<?php

namespace Issues;

class Issue2101Test extends \Mpdf\BaseMpdfTest
{

	/**
	 * A zero page size is ignored, as a browser ignores it, so the table is laid out on the default sheet instead of
	 * dividing by the page's zero width
	 */
	public function testZeroPageSizeIsIgnored()
	{
		$this->mpdf->WriteHTML('<style>
			@page {
				size: 0mm;
				margin: 0;
			}
		</style>
		<table><tr><td>XXXXXXXXXXXXX</td></tr></table>');

		$this->assertSame(210, (int) round($this->mpdf->pgwidth));
		$this->assertStringStartsWith('%PDF-', $this->mpdf->OutputBinaryData());
	}

}
