<?php

namespace Mpdf\Writer;

use Mpdf\Strict;
use Mpdf\Mpdf;

final class FormWriter
{

	use Strict;

	/**
	 * @var \Mpdf\Mpdf
	 */
	private $mpdf;

	/**
	 * @var \Mpdf\Writer\BaseWriter
	 */
	private $writer;

	public function __construct(Mpdf $mpdf, BaseWriter $writer)
	{
		$this->mpdf = $mpdf;
		$this->writer = $writer;
	}

	public function writeFormObjects() // _putformobjects
	{
		$initialColor = $this->mpdf->initialColor();

		foreach ($this->mpdf->formobjects as $file => $info) {

			$this->writer->object();

			$this->mpdf->formobjects[$file]['n'] = $this->mpdf->n;

			// A group only where something in the form is translucent: some renderers, printing on macOS among
			// them, drop what the page paints after a form that has one
			$transparencyGroup = !empty($info['transparency']) && $this->mpdf->transparencyAllowed();

			$this->writer->write('<</Type /XObject');
			$this->writer->write('/Subtype /Form');
			if ($transparencyGroup) {
				$this->writer->write('/Group ' . ($this->mpdf->n + 1) . ' 0 R');
			}
			$this->writer->write('/BBox [' . $info['x'] . ' ' . $info['y'] . ' ' . ($info['w'] + $info['x']) . ' ' . ($info['h'] + $info['y']) . ']');
			// The graphics states and fonts it names are in the dictionary the pages share
			$this->writer->write('/Resources 2 0 R');

			if ($this->mpdf->compress) {
				$this->writer->write('/Filter /FlateDecode');
			}

			$data = $initialColor . $info['data'];
			$data = $this->mpdf->compress ? gzcompress($data) : $data;
			$this->writer->write('/Length ' . $this->writer->streamLength($data) . '>>');
			$this->writer->stream($data);

			unset($this->mpdf->formobjects[$file]['data']);

			$this->writer->write('endobj');

			if (!$transparencyGroup) {
				continue;
			}

			// Required for SVG transparency (opacity) to work
			$this->writer->object();
			$this->writer->write('<</Type /Group');
			$this->writer->write('/S /Transparency');
			$this->writer->write('>>');
			$this->writer->write('endobj');
		}
	}
}
