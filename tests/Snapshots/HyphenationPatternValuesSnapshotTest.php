<?php

namespace Snapshots;

/**
 * Words hyphenated automatically in a narrow column break only where their language's patterns allow: patterns
 * holding letters such as ü or ß put their values between the right letters, and where patterns overlap the highest
 * value decides.
 *
 * @group snapshot
 */
class HyphenationPatternValuesSnapshotTest extends HyphenationColumnsSnapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'hyphenation-pattern-values';
	}

	/**
	 * The document's title
	 *
	 * @return string
	 */
	protected function title()
	{
		return 'Automatic hyphenation patterns';
	}

	/**
	 * German and English words, each with the lines it should break into
	 *
	 * @return array
	 */
	protected function cases()
	{
		return [
			['de', 2, 'SHYlang de', [
				'Frühstück' => 'lines Früh- and stück, not Frühs- and tück.',
				'Spätherbst' => 'lines Spät- and herbst, not Späth- and erbst.',
				'Übergrößenträger' => 'lines Über-, größen- and träger.',
				'Bergsteigerdorf' => 'lines Berg-, steiger- and dorf, not Bergs-, teiger- and dorf.',
				'Museumscafé' => 'lines Muse-, ums- and café.',
				'Silbentrennung' => 'lines Silben-, tren- and nung, not Silbent-, ren- and nung.',
			]],
			['en', 2, 'SHYlang en', [
				'hyphenation' => 'lines hyphen- and ation, not hyphe- and nation.',
			]],
		];
	}

}
