<?php

namespace Mpdf;

/**
 * A run of spaces inside a quoted attribute value is part of the value, as it is in a browser: only the spaces between
 * tags are collapsed to one (mpdf/mpdf#2208)
 */
class AttributeWhitespaceTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	use DrawnStyles;

	/**
	 * An image whose file name holds two spaces in a row is found, after other content as well as first
	 *
	 * @dataProvider imageHtml
	 *
	 * @param string $before
	 */
	public function testAnImagePathKeepsItsSpaces($before)
	{
		// No file of the name with one space exists to be found in its place
		$folder = sys_get_temp_dir() . '/mpdf_attribute_spaces_' . uniqid('', true);
		mkdir($folder);
		$image = $folder . '/Photo  Name.jpg';
		copy(__DIR__ . '/../data/img/bayeux2.jpg', $image);

		try {
			$mpdf = $this->drawDocument($before . '<img src="' . $image . '" width="50" />', ['showImageErrors' => true]);

			$this->assertCount(1, $mpdf->images);
		} finally {
			unlink($image);
			rmdir($folder);
		}
	}

	/**
	 * What comes before the image
	 *
	 * @return array[]
	 */
	public function imageHtml()
	{
		return [
			'first' => [''],
			'after a paragraph' => ['<p>Before the image</p>'],
		];
	}

	/**
	 * A bookmark is titled with its content as written
	 */
	public function testABookmarkKeepsItsSpaces()
	{
		$mpdf = $this->drawDocument('<bookmark content="Total:   42" /><p>x</p>');

		$this->assertSame('Total:   42', $mpdf->BMoutlines[0]['t']);
	}

	/**
	 * A text field shows its value as written, and the text between the tags is still collapsed
	 */
	public function testATextFieldKeepsItsSpaces()
	{
		$mpdf = $this->drawDocument('<p><input type="text" value="a   b"></p><p>c   d</p>');

		$this->assertSame(['a   b', 'c d'], array_map('trim', $mpdf->drawnText));
	}

	/**
	 * Spaces, linefeeds and tabs between tags are collapsed, while a value in either quotes and a pre block keep theirs
	 */
	public function testOnlyTheSpacesOutsideTagsAndPreAreCollapsed()
	{
		$mpdf = new Mpdf(['mode' => 'c']);

		$html = "<p   title=\"a   b\" class='c   d'>\n\te   f  </p><pre>g   h</pre>";

		$this->assertSame('<p   title="a   b" class=\'c   d\'> e f </p><pre>g   h</pre>', $mpdf->AdjustHTML($html));
	}

	/**
	 * A tag ends at its first ">", as WriteHTML() reads it, so the text it draws after a quote never closed, or after a
	 * ">" inside a value, is still collapsed
	 */
	public function testTextAfterAMalformedTagIsCollapsed()
	{
		$mpdf = new Mpdf(['mode' => 'c']);

		$html = '<p title="x>Hello     world</p><p class="a">Next</p><p title="a >   b">c   d</p>';

		$this->assertSame('<p title="x>Hello world</p><p class="a">Next</p><p title="a > b">c d</p>', $mpdf->AdjustHTML($html));
	}

}
