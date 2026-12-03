<?php

namespace Snapshots;

/**
 * Words hyphenated automatically, each alone in a column too narrow for more than a syllable or two, under a caption
 * giving the lines it should break into
 */
abstract class HyphenationColumnsSnapshot extends Snapshot
{

	/**
	 * The document's title
	 *
	 * @return string
	 */
	abstract protected function title();

	/**
	 * Sections of words: each a hyphenation language, its SHYcharmin, a heading, and the words, each with its caption
	 *
	 * @return array
	 */
	abstract protected function cases();

	/**
	 * Each section under its heading, its words in narrow columns under their captions
	 */
	public function generatePdf()
	{
		$this->mpdf = $this->createMpdf();

		$this->mpdf->WriteHTML('<style>
			body { font-size: 9pt; }
			h1 { font-size: 13pt; margin: 0 0 1mm 0; }
			h2 { font-size: 10pt; margin: 3mm 0 1mm 0; }
			p { margin: 2mm 0 0.5mm 0; }
			div.column { width: 14mm; font-size: 11pt; hyphens: auto; border: 0.2mm solid #999999; }
		</style>
		<h1>' . $this->title() . '</h1>');

		foreach ($this->cases() as $section) {
			list($lang, $charmin, $heading, $words) = $section;

			$this->mpdf->SHYlang = $lang;
			$this->mpdf->SHYcharmin = $charmin;

			$html = '<h2>' . $heading . '</h2>';
			foreach ($words as $word => $lines) {
				$html .= '<p>' . $word . ': ' . $lines . '</p><div class="column">' . $word . '</div>';
			}

			$this->mpdf->WriteHTML($html);
		}
	}

}
