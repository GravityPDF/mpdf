<?php

namespace Mpdf\Utils;

class UtfString
{

	/**
	 * Converts all the &#nnn; and &#xhhh; in a string to Unicode
	 *
	 * @since mPDF 5.7
	 * @param string $str
	 * @param bool $lo
	 *
	 * @return string
	 */
	public static function strcode2utf($str, $lo = true)
	{
		$str = preg_replace_callback('/\&\#(\d+)\;/m', function ($matches) use ($lo) {
			return static::code2utf($matches[1], $lo ? 1 : 0);
		}, $str);
		$str = preg_replace_callback('/\&\#x([0-9a-fA-F]+)\;/m', function ($matches) use ($lo) {
			return static::codeHex2utf($matches[1], $lo ? 1 : 0);
		}, $str);

		return $str;
	}

	/**
	 * @param int $num
	 * @param bool $lo
	 *
	 * @return string
	 */
	public static function code2utf($num, $lo = true)
	{
		// Returns the utf string corresponding to the unicode value
		if ($num < 128) {
			return $lo
				? chr($num)
				: '&#' . $num . ';';
		}

		if ($num < 2048) {
			return chr(($num >> 6) + 192) . chr(($num & 63) + 128);
		}

		if ($num < 65536) {
			return chr(($num >> 12) + 224) . chr((($num >> 6) & 63) + 128) . chr(($num & 63) + 128);
		}

		if ($num <= 0x10FFFF) {
			return chr(($num >> 18) + 240) . chr((($num >> 12) & 63) + 128) . chr((($num >> 6) & 63) + 128) . chr(($num & 63) + 128);
		}

		return '?';
	}

	/**
	 * @param string $hex
	 * @param bool $lo
	 *
	 * @return string
	 */
	public static function codeHex2utf($hex, $lo = true)
	{
		$num = static::hexToCodePoint($hex);
		if ($num === null) {
			return '?';
		}
		if (($num < 128) && !$lo) {
			return '&#x' . $hex . ';';
		}

		return static::code2utf($num, $lo);
	}

	/**
	 * Reads a hexadecimal code point without handing hexdec() a number it would return as a float
	 *
	 * @param string $hex Hexadecimal digits
	 *
	 * @return int|null The code point, or null when it is past U+10FFFF
	 */
	public static function hexToCodePoint($hex)
	{
		$hex = ltrim($hex, '0');
		if (strlen($hex) > 6) {
			return null;
		}

		$num = (int) hexdec($hex);

		return $num <= 0x10FFFF ? $num : null;
	}

}
