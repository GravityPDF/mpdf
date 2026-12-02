<?php

namespace Mpdf\Utils;

/**
 * Character references and U+ code points past U+10FFFF become '?' without hexdec() returning a float, which PHP 8.6
 * gives a notice for and which then warned again wherever the float was used as a string offset (mpdf/mpdf#2231)
 */
class UtfStringTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * @dataProvider characterReferenceProvider
	 *
	 * @param string $input
	 * @param string $expected
	 */
	public function testCharacterReferencesAreConvertedWithoutDiagnostics($input, $expected)
	{
		$diagnostics = [];
		set_error_handler(function ($errno, $errstr) use (&$diagnostics) {
			$diagnostics[] = $errstr;

			return true;
		});

		try {
			$converted = UtfString::strcode2utf($input);
		} finally {
			restore_error_handler();
		}

		$this->assertSame([], $diagnostics);
		$this->assertSame($expected, $converted);
	}

	/**
	 * Character references, each with the UTF-8 it should become
	 *
	 * @return array
	 */
	public function characterReferenceProvider()
	{
		return [
			'ASCII' => ['&#x41;', 'A'],
			'BMP' => ['&#x20AC;', "\xE2\x82\xAC"],
			'astral' => ['&#x1F600;', "\xF0\x9F\x98\x80"],
			'last code point' => ['&#x10FFFF;', "\xF4\x8F\xBF\xBF"],
			'leading zeros' => ['&#x0000000000000041;', 'A'],
			'one past the last code point' => ['&#x110000;', '?'],
			'decimal one past the last code point' => ['&#1114112;', '?'],
			'past four UTF-8 bytes' => ['&#x200000;', '?'],
			'PHP_INT_MAX' => ['&#x7FFFFFFFFFFFFFFF;', '?'],
			'past PHP_INT_MAX' => ['&#x10000000000000000;', '?'],
			'far past PHP_INT_MAX' => ['&#xFFFFFFFFFFFFFFFFFFFFFFFF;', '?'],
		];
	}

	/**
	 * @dataProvider codePointProvider
	 *
	 * @param string $hex
	 * @param int|null $expected
	 */
	public function testHexToCodePoint($hex, $expected)
	{
		$this->assertSame($expected, UtfString::hexToCodePoint($hex));
	}

	/**
	 * Hexadecimal digits, each with the code point they should read as, or null for none
	 *
	 * @return array
	 */
	public function codePointProvider()
	{
		return [
			'zero' => ['0', 0],
			'bullet' => ['2022', 0x2022],
			'lower case' => ['25ba', 0x25BA],
			'leading zeros' => ['00000000002022', 0x2022],
			'last code point' => ['10FFFF', 0x10FFFF],
			'one past the last code point' => ['110000', null],
			'seven digits' => ['1000000', null],
			'past PHP_INT_MAX' => ['FFFFFFFFFFFFFFFFFF', null],
		];
	}

}
