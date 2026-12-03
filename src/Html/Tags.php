<?php

namespace Mpdf\Html;

/**
 * Finds the tags in HTML, a value quoted after "=" read whole, so a "<" or ">" inside it does not end the tag
 */
class Tags
{

	/**
	 * An "=", and the quoted value after it if there is one, read whole so a ">" inside it, as in
	 * style="content: '>'", does not end the tag. Any other quote, or one never closed, is an ordinary character
	 */
	const QUOTED_VALUE_PATTERN = '=\s*+(?:"[^"]*+"|\'[^\']*+\')?';

	/**
	 * A tag's content between its angle brackets
	 */
	const CONTENT_PATTERN = '(?:[^>=]++|' . self::QUOTED_VALUE_PATTERN . ')*+';

	/**
	 * A tag, with its content between the angle brackets captured
	 */
	const TAG_PATTERN = '<(' . self::CONTENT_PATTERN . ')>';

	/**
	 * Splits HTML into text and the content of its tags, text first and the two alternating
	 *
	 * @param string $html
	 *
	 * @return string[]
	 */
	public static function split($html)
	{
		return preg_split('/' . self::TAG_PATTERN . '/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
	}

	/**
	 * HTML rebuilt with only the named tags, without their attributes. Other tags and the text are escaped, keeping
	 * existing entities. Open tags are closed at the end and stray end tags dropped, so nothing leaks past it
	 *
	 * @param string $html
	 * @param string[] $names Lower-case tag names. br, hr and wbr are written self-closing
	 *
	 * @return string
	 */
	public static function keepOnly($html, array $names)
	{
		$rebuilt = '';
		$open = [];

		foreach (self::split((string) $html) as $k => $part) {
			if ($k % 2 === 0) {
				$rebuilt .= self::escapeText($part);
				continue;
			}

			// A browser reads "< b>" as text, so the name must come first
			if (!preg_match('/^(\/?)([a-z]+)(?:[\s\/]|$)/i', $part, $tag) || !in_array(strtolower($tag[2]), $names, true)) {
				$rebuilt .= self::escapeText('<' . $part . '>');
				continue;
			}

			$name = strtolower($tag[2]);
			if (in_array($name, ['br', 'hr', 'wbr'], true)) {
				// Void elements have no end tag
				$rebuilt .= $tag[1] ? '' : '<' . $name . ' />';
				continue;
			}

			if (!$tag[1]) {
				$open[] = $name;
				$rebuilt .= '<' . $name . '>';
				continue;
			}

			// An end tag also closes any element opened inside it, as in a browser
			$at = array_search($name, $open, true);
			if ($at !== false) {
				foreach (array_reverse(array_splice($open, $at)) as $closed) {
					$rebuilt .= '</' . $closed . '>';
				}
			}
		}

		foreach (array_reverse($open) as $closed) {
			$rebuilt .= '</' . $closed . '>';
		}

		return $rebuilt;
	}

	/**
	 * Text escaped as HTML, keeping existing entities and replacing invalid UTF-8
	 *
	 * @param string $text
	 *
	 * @return string
	 */
	private static function escapeText($text)
	{
		return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
	}

	/**
	 * Replaces what the given pattern matches outside tags: any tag the pattern does not match from its "<" is skipped
	 * whole, so nothing inside an attribute value is replaced. A tag ends at its first ">", as WriteHTML() reads it, so
	 * a ">" inside a quoted value, or a quote never closed, leaves what follows as text, as WriteHTML() draws it.
	 * Comments are not skipped
	 *
	 * @param string $html
	 * @param string $pattern Without delimiters or backtracking verbs such as (*SKIP). Its groups keep their numbers
	 * @param string $replacement As preg_replace() takes it
	 * @param string $modifiers
	 *
	 * @return string|null Null when the pattern fails, as preg_replace() returns it
	 */
	public static function replaceOutsideTags($html, $pattern, $replacement, $modifiers = '')
	{
		// A plain search stops at the first match, and saves stepping over every tag when there is none
		if (!preg_match('/' . $pattern . '/' . $modifiers, $html)) {
			return $html;
		}

		$otherTag = '<[^>]*+>(*SKIP)(*FAIL)';

		return preg_replace('/(?:' . $pattern . ')|' . $otherTag . '/' . $modifiers, $replacement, $html);
	}

}
