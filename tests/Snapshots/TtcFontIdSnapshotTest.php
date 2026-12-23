<?php

namespace Snapshots;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Fonts\TempFontDirectory;
use Mpdf\Mpdf;
use Mpdf\TrueTypeCollection;

/**
 * Text in the first and the second font of a TrueType Collection is drawn in that font: TTCfontID 2 no longer reads
 * the collection's first font.
 *
 * @group snapshot
 */
class TtcFontIdSnapshotTest extends Snapshot
{

	use TempFontDirectory;

	/**
	 * Pack DejaVu Sans and DejaVu Serif into a collection, in a directory of its own
	 */
	protected function set_up()
	{
		parent::set_up();

		$this->makeTempFontDirectory('ttc-snapshot');
		TrueTypeCollection::write(
			[__DIR__ . '/../../ttfonts/DejaVuSans.ttf', __DIR__ . '/../../ttfonts/DejaVuSerif.ttf'],
			$this->fontDir . '/dejavu-pair.ttc'
		);
	}

	/**
	 * Remove the collection
	 */
	protected function tear_down()
	{
		$this->removeTempFontDirectory();

		parent::tear_down();
	}

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'ttc-font-id';
	}

	/**
	 * A line in each font of the collection, under a caption naming the face it should be drawn in
	 */
	public function generatePdf()
	{
		$fontDirs = (new ConfigVariables())->getDefaults();
		$fonts = (new FontVariables())->getDefaults();

		$this->mpdf = new Mpdf([
			'fontDir' => array_merge($fontDirs['fontDir'], [$this->fontDir]),
			'fontdata' => $fonts['fontdata'] + [
				'ttcpairfirst' => ['R' => 'dejavu-pair.ttc', 'TTCfontID' => ['R' => 1]],
				'ttcpairsecond' => ['R' => 'dejavu-pair.ttc', 'TTCfontID' => ['R' => 2]],
			],
		]);

		$this->mpdf->WriteHTML('<style>
			body { font-family: dejavusans; font-size: 10pt; }
			p.caption { margin: 6mm 0 1mm 0; color: #555555; }
			p.sample { font-size: 28pt; margin: 0; }
		</style>
		<h1>TrueType Collection fonts by TTCfontID</h1>
		<p>One collection holding DejaVu Sans then DejaVu Serif, read by two families.</p>

		<p class="caption">TTCfontID 1: should be DejaVu Sans, without serifs.</p>
		<p class="sample" style="font-family: ttcpairfirst;">Hamburgefonstiv 0123</p>

		<p class="caption">TTCfontID 2: should be DejaVu Serif, with serifs, not the same face as above.</p>
		<p class="sample" style="font-family: ttcpairsecond;">Hamburgefonstiv 0123</p>');
	}

}
