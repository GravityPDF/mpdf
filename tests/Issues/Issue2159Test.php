<?php

namespace Issues;

class Issue2159Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * The last content page carries the body background once, under its block's background, when a table of contents
	 * is inserted
	 *
	 * @dataProvider tocProvider
	 *
	 * @param string $toc The markup that asks for the table of contents
	 * @param array $config
	 */
	public function testTableOfContentsDoesNotCoverLastPageBackground($toc, $config)
	{
		$mpdf = new \Mpdf\Mpdf($config);
		$mpdf->WriteHTML('<body style="background-color: gray">' . $toc
			. '<tocentry content="Section"><div style="background-color: red">Section</div></body>');
		$mpdf->Close();

		$pages = array_values(array_filter($mpdf->pages, function ($page) {
			return strpos($page, '1.000 0.000 0.000 rg') !== false;
		}));

		$this->assertCount(1, $pages);
		$this->assertSame(1, substr_count($pages[0], '1.000 0.000 0.000 rg'));
		$this->assertSame(1, substr_count($pages[0], '0.502 0.502 0.502 rg'));
		$this->assertLessThan(strpos($pages[0], '1.000 0.000 0.000 rg'), strpos($pages[0], '0.502 0.502 0.502 rg'));
	}

	/**
	 * A table of contents marked with and without a name, and one inserted after an odd last page with mirrored margins
	 *
	 * @return array
	 */
	public function tocProvider()
	{
		return [
			'unnamed' => ['<tocpagebreak>', []],
			'named' => ['<tocpagebreak name="contents">', []],
			'mirrored margins' => ['<tocpagebreak>', ['mirrorMargins' => true]],
		];
	}

}
