<?php

namespace Issues;

/**
 * Starting or ending columns moves down by the last line's height, which counted an image on that line twice
 */
class Issue2263Test extends \Mpdf\BaseMpdfTest
{

	/**
	 * An 80mm wide image of the given height
	 *
	 * @param int $height Height in mm
	 *
	 * @return string
	 */
	private function getImage($height)
	{
		return '<img src="' . __DIR__ . '/../data/img/bayeux2.jpg" style="width: 80mm; height: ' . $height . 'mm" />';
	}

	/**
	 * Closing columns that end with a tall image leaves the cursor on the page, so the next heading stays on page 1
	 */
	public function testClosingColumnsEndingWithImageKeepsCursorOnPage()
	{
		$text = str_repeat('The quick brown fox jumps over the lazy dog. ', 60);

		$this->mpdf->WriteHTML('<columns column-count="2" column-gap="7" /><p>' . $text . '</p>' . $this->getImage(120) . '<columns column-count="1" />');

		$this->assertSame(1, $this->mpdf->page);
		$this->assertLessThan($this->mpdf->PageBreakTrigger, $this->mpdf->y);

		$this->mpdf->WriteHTML('<h1>Next heading</h1>');

		$this->assertSame(1, $this->mpdf->page);
	}

	/**
	 * Opening columns after an image moves down by about one line, not by the image's height again
	 */
	public function testOpeningColumnsAfterImageAdvancesByOneLine()
	{
		$this->mpdf->WriteHTML('<p>Text</p>' . $this->getImage(60));

		$y = $this->mpdf->y;

		$this->mpdf->WriteHTML('<columns column-count="2" />');

		$this->assertLessThan($y + 10, $this->mpdf->y);
	}

	/**
	 * Opening columns after a line of text still moves down by that line's full height
	 *
	 * @param string $html Content written before the columns
	 *
	 * @dataProvider textProvider
	 */
	public function testOpeningColumnsAfterTextAdvancesByLastLineHeight($html)
	{
		$this->mpdf->WriteHTML($html);

		$y = $this->mpdf->y;

		$this->mpdf->WriteHTML('<columns column-count="2" />');

		$this->assertEqualsWithDelta($y + $this->mpdf->lasth, $this->mpdf->y, 0.0001);
	}

	/**
	 * Content whose last line holds only text
	 *
	 * @return array
	 */
	public function textProvider()
	{
		return [
			'plain' => ['<p>Text</p>'],
			'larger inline text' => ['<p>Text <span style="font-size: 30pt">large</span></p>'],
			'superscript' => ['<p>Text<sup>2</sup></p>'],
			'text after image' => ['<p>' . $this->getImage(60) . '</p><p>Text <span style="font-size: 30pt">large</span></p>'],
			'larger inline text with bookmark' => ['<p>Text <bookmark content="Mark" /><span style="font-size: 30pt">large</span></p>'],
		];
	}

}
