<?php

namespace Mpdf\Html;

/**
 * Tags splits HTML at its tags, reading a value quoted after "=" whole, and rebuilds it keeping only the named tags
 */
class TagsTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * HTML and the pieces it splits into, text and tag content alternating
	 *
	 * @return array
	 */
	public static function splitProvider()
	{
		return [
			'plain tags' => ['a<b>c</b>d', ['a', 'b', 'c', '/b', 'd']],
			'a ">" in double quotes' => ['<p title="1 > 0">x</p>', ['', 'p title="1 > 0"', 'x', '/p', '']],
			'a "<" and ">" in single quotes' => ["<p title='a<b>c'>x", ['', "p title='a<b>c'", 'x']],
			'a space before the quote' => ['<p title= "a>b">x', ['', 'p title= "a>b"', 'x']],
			'a quote not after "=" is ordinary' => ["<p title=don't>x</p>", ['', "p title=don't", 'x', '/p', '']],
			'an unclosed quote is ordinary' => ['<p title="a>x</p>', ['', 'p title="a', 'x', '/p', '']],
		];
	}

	/**
	 * HTML is split at its tags, a quoted value kept whole inside its tag
	 *
	 * @dataProvider splitProvider
	 *
	 * @param string $html
	 * @param string[] $expected
	 */
	public function testSplit($html, array $expected)
	{
		$this->assertSame($expected, Tags::split($html));
	}

	/**
	 * HTML, and how it is rebuilt keeping b, i and br
	 *
	 * @return array
	 */
	public static function keepOnlyProvider()
	{
		return [
			'kept tags lose their attributes' => ['<b class="x">a</b> <I>b</I>', '<b>a</b> <i>b</i>'],
			'another tag prints as text' => ['a <span>b</span>', 'a &lt;span&gt;b&lt;/span&gt;'],
			'text is escaped, its entities kept' => ['"a" & b &amp; c', '&quot;a&quot; &amp; b &amp; c'],
			'a tag not starting with its name is text' => ['< b>a', '&lt; b&gt;a'],
			'a longer name is another tag' => ['<bold>a', '&lt;bold&gt;a'],
			'an attribute value stays inside its tag' => ['<i title="<b>">a</i>', '<i>a</i>'],
			'a void element closes itself' => ['a<br>b<br/>c</br>', 'a<br />b<br />c'],
			'tags left open are closed' => ['<b><i>a', '<b><i>a</i></b>'],
			'an end tag closes those inside it' => ['<b><i>a</b>b</i>', '<b><i>a</i></b>b'],
			'an end tag closing nothing is dropped' => ['a</b>', 'a'],
			'invalid UTF-8 is replaced' => ["a\xFFb", "a\xEF\xBF\xBDb"],
		];
	}

	/**
	 * Only the named tags are kept; everything else prints as text
	 *
	 * @dataProvider keepOnlyProvider
	 *
	 * @param string $html
	 * @param string $expected
	 */
	public function testKeepOnly($html, $expected)
	{
		$this->assertSame($expected, Tags::keepOnly($html, ['b', 'i', 'br']));
	}

}
