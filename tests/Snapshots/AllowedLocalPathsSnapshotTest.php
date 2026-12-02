<?php

namespace Snapshots;

/**
 * With `allowedLocalPaths` set to one folder, only images inside it are drawn. An image outside it, reached with ../
 * or given as an absolute path, shows the missing-image placeholder, and a data: URI is drawn as it carries its own
 * content.
 *
 * @group snapshot
 */
class AllowedLocalPathsSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'allowed-local-paths';
	}

	/**
	 * Each image, under a caption saying what should be drawn
	 */
	public function generatePdf()
	{
		$images = realpath(__DIR__ . '/../data/img');
		$dataUri = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($images . '/bg.jpg'));

		$cases = [
			['global.gif', 'An image inside the allowed folder: drawn, a grid of coloured squares.'],
			['../bg.jpg', 'An image outside the allowed folder, reached with ../: the missing-image placeholder, a small red cross, not the yellow flowers.'],
			[str_replace('\\', '/', $images) . '/bay eux.jpg', 'An image outside the allowed folder, given as an absolute path: the missing-image placeholder, not the Bayeux tapestry.'],
			[$dataUri, 'A data: URI: the yellow flowers are drawn, as the image carries its own content.'],
		];

		$html = '<style>
			body { font-size: 9pt; }
			h1 { font-size: 13pt; margin: 0 0 2mm 0; }
			p { margin: 3mm 0 1mm 0; }
			img { height: 20mm; border: 0.2mm solid #999999; }
		</style>
		<h1>allowedLocalPaths set to one folder</h1>';

		foreach ($cases as $case) {
			$html .= '<p>' . $case[1] . '</p><img src="' . $case[0] . '">';
		}

		$this->mpdf = $this->createMpdf(['allowedLocalPaths' => [$images . '/gif']]);
		$this->mpdf->SetBasePath($images . '/gif/');

		$this->mpdf->WriteHTML($html);
	}

}
