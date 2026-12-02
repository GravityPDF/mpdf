<?php

namespace Snapshots;

/**
 * Words hyphenated automatically in a narrow column break at every point their language's patterns allow, whatever
 * SHYcharmin is: it sets the shortest word hyphenated, not the shortest pattern looked up. Languages whose patterns
 * include single letters, such as Italian 1b or Polish a1, are hyphenated too.
 *
 * @group snapshot
 */
class HyphenationPatternLengthSnapshotTest extends HyphenationColumnsSnapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'hyphenation-pattern-length';
	}

	/**
	 * The document's title
	 *
	 * @return string
	 */
	protected function title()
	{
		return 'Automatic hyphenation pattern lengths';
	}

	/**
	 * English words under a raised SHYcharmin, and words in languages that rely on single-letter patterns, each with
	 * the lines it should break into
	 *
	 * @return array
	 */
	protected function cases()
	{
		return [
			['en', 5, 'English, SHYcharmin 5', [
				'animation' => 'lines anima- and tion, not ani- and mation.',
				'capabilities' => 'lines capabili- and ties, not capa- and bilities.',
			]],
			['it', 2, 'Italian, SHYcharmin 2', [
				'bicicletta' => 'lines bici- and cletta, not biciclet and ta with no hyphen.',
				'cioccolato' => 'lines ciocco- and lato, not cioccol and ato with no hyphen.',
			]],
			['es', 2, 'Spanish, SHYcharmin 2', [
				'biblioteca' => 'lines biblio- and teca, not bibliote and ca with no hyphen.',
			]],
			['pl', 2, 'Polish, SHYcharmin 2', [
				'kolorowy' => 'lines kolo- and rowy, not ko- and lorowy.',
				'komputery' => 'lines kompu- and tery, not kom- and putery.',
			]],
			['ru', 2, 'Russian, SHYcharmin 2', [
				'компьютер' => 'lines ком- and пьютер, not компь and ютер with no hyphen.',
			]],
		];
	}

}
