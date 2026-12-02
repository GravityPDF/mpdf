<?php

namespace Mpdf\Fonts;

use Mpdf\Mpdf;
use Mpdf\Strict;

/**
 * Replaces the page number aliases, {PAGENO}, {nbpg} and {nb}, in body text drawn in SIP and SMP fonts, once the page
 * numbers are known.
 */
class SubsetPageAliases
{

	use Strict;

	/**
	 * @var \Mpdf\Mpdf
	 */
	private $mpdf;

	/**
	 * @param \Mpdf\Mpdf $mpdf
	 */
	public function __construct(Mpdf $mpdf)
	{
		$this->mpdf = $mpdf;
	}

	/**
	 * Replaces page number aliases in the text a page draws in SIP and SMP fonts.
	 *
	 * Such text is written as hex strings of the codes its characters hold in the font's subsets, not as the Unicode
	 * Mpdf::aliasReplace() looks for. The first subset gives ASCII its own codes, so an alias reads as itself there; the
	 * further subsets give the same codes to other characters, and core fonts write literal strings that can hold the
	 * same hex, so the content stream is followed to know which font each hex string is drawn in.
	 *
	 * @param string $content A page's content stream
	 * @param string[] $aliases The page numbers, by alias
	 *
	 * @return string
	 */
	public function replace($content, array $aliases)
	{
		// Only the pages that select a SIP or SMP font's first subset can hold an alias in one
		$fontKeys = [];
		foreach ($this->mpdf->fonts as $key => $font) {
			if ((!empty($font['sip']) || !empty($font['smp'])) && strpos($content, '/F' . $font['subsetfontids'][0] . ' ') !== false) {
				$fontKeys[$font['subsetfontids'][0]] = $key;
			}
		}

		// An empty alias, as AliasNbPages('') sets, would match everywhere
		unset($aliases['']);

		// However spacing splits an alias, its first character is written as that character's hex, so a page without
		// it holds no alias
		$firstHex = array_unique(array_map(function ($alias) {
			return strtoupper(bin2hex(substr($alias, 0, 1)));
		}, array_keys($aliases)));

		if (!$fontKeys || !$this->containsAny($content, $firstHex)) {
			return $content;
		}

		$fontId = null;
		$savedFontIds = [];

		return preg_replace_callback(
			'~\((?:[^\\\\()]++|\\\\.)*+\)|/F(\d+) [\d.]+ Tf|(?<![\w/])([qQ])(?!\w)|<[0-9A-F]*>(?:-?\d+<[0-9A-F]*>)*~s',
			function ($matches) use (&$fontId, &$savedFontIds, $fontKeys, $aliases, $firstHex) {
				if ($matches[0] === 'q') {
					$savedFontIds[] = $fontId;
				} elseif ($matches[0] === 'Q') {
					$fontId = array_pop($savedFontIds);
				} elseif ($matches[0][0] === '/') {
					$fontId = (int) $matches[1];
				} elseif ($matches[0][0] === '<' && isset($fontKeys[$fontId]) && $this->containsAny($matches[0], $firstHex)) {
					return $this->replaceAliasesInSubsetRun($matches[0], $this->mpdf->fonts[$fontKeys[$fontId]], $aliases);
				}

				return $matches[0];
			},
			$content
		);
	}

	/**
	 * Whether a string holds any of the needles
	 *
	 * @param string $haystack
	 * @param string[] $needles
	 *
	 * @return bool
	 */
	private function containsAny($haystack, array $needles)
	{
		foreach ($needles as $needle) {
			if (strpos($haystack, $needle) !== false) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Replaces page number aliases in a run of hex strings drawn in the first subset of a SIP or SMP font.
	 *
	 * Letter spacing and justification put each character in a string of its own, followed by its spacing as a TJ
	 * adjustment, so the run is read as characters and adjustments and an alias can span strings. The page number
	 * takes the place of the alias and the adjustments inside it, with the one between its last two characters set
	 * between each of its own, as drawing the number would have.
	 *
	 * @param string $run Hex strings, with any TJ adjustments between them
	 * @param array $font The SIP or SMP font
	 * @param string[] $aliases The page numbers, by alias
	 *
	 * @return string
	 */
	private function replaceAliasesInSubsetRun($run, array &$font, array $aliases)
	{
		// A character is held as its one-byte code, and an adjustment as an int
		$items = [];
		preg_match_all('/<([0-9A-F]*)>|-?\d+/', $run, $parts, PREG_SET_ORDER);
		foreach ($parts as $part) {
			if (!isset($part[1])) {
				$items[] = (int) $part[0];
			} elseif ($part[1] !== '') {
				foreach (str_split(hex2bin($part[1])) as $byte) {
					$items[] = $byte;
				}
			}
		}

		$characters = array_filter($items, 'is_string');
		$positions = array_keys($characters);
		$pattern = '/' . implode('|', array_map(function ($alias) {
			return preg_quote((string) $alias, '/');
		}, array_keys($aliases))) . '/';
		preg_match_all($pattern, implode('', $characters), $matches, PREG_OFFSET_CAPTURE);

		// Worked out first to last, so the number's characters take their codes in reading order, and spliced last to
		// first, so the positions of the earlier aliases still hold
		$splices = [];
		foreach ($matches[0] as $match) {
			list($alias, $at) = $match;
			$codes = $this->firstSubsetCodes($font, (string) $aliases[$alias]);
			if ($codes === null) {
				continue;
			}

			$length = strlen($alias);
			$first = $positions[$at];
			$last = $positions[$at + $length - 1];
			$gap = [];
			if ($length > 1) {
				$beforeLast = $positions[$at + $length - 2];
				$gap = array_slice($items, $beforeLast + 1, $last - $beforeLast - 1);
			}

			$replacement = [];
			for ($i = 0; $i < strlen($codes); $i++) {
				if ($i) {
					$replacement = array_merge($replacement, $gap);
				}
				$replacement[] = $codes[$i];
			}

			$splices[] = [$first, $last - $first + 1, $replacement];
		}

		if (!$splices) {
			return $run;
		}

		foreach (array_reverse($splices) as $splice) {
			array_splice($items, $splice[0], $splice[1], $splice[2]);
		}

		$run = '<';
		foreach ($items as $item) {
			$run .= is_int($item) ? '>' . $item . '<' : strtoupper(bin2hex($item));
		}

		return $run . '>';
	}

	/**
	 * The codes of a string's characters in the first subset of a SIP or SMP font, placing those not yet in a subset
	 *
	 * @param array $font The SIP or SMP font
	 * @param string $text
	 *
	 * @return string|null One byte per character, or null where a character is in, or would go to, a further subset
	 */
	private function firstSubsetCodes(array &$font, $text)
	{
		$codes = '';
		foreach ($this->mpdf->UTF8StringToArray($text, false) as $c) {
			// A character the font lacks is drawn as its missing glyph, as Mpdf::UTF8toSubset() draws it
			if (!$this->mpdf->_charDefined($font['cw'], $c)) {
				$c = 0;
			}

			// Checked before placing it, as placing a character once the first subset is full opens another
			if (isset($font['subsetCodes'][$c]) ? $font['subsetCodes'][$c][0] !== 0 : count($font['subsets'][0]) >= 255) {
				return null;
			}

			list(, $code) = $this->mpdf->subsetPosition($font, $c);

			$codes .= chr($code);
		}

		return $codes;
	}

}
