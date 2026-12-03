<?php

namespace Snapshots;

/**
 * A single quoted attribute value that contains double quotes is read whole: a QR code made from JSON in single
 * quotes matches the one made from the same JSON written with &quot;, and a class name written inside another
 * attribute's value does not replace the element's real class.
 *
 * @group snapshot
 */
class SingleQuotedAttributeSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'single-quoted-attribute';
	}

	/**
	 * Each case under a caption saying what should be drawn
	 */
	public function generatePdf()
	{
		$html = '<style>
			body { font-size: 9pt; }
			h1 { font-size: 13pt; margin: 0 0 2mm 0; }
			p { margin: 3mm 0 1mm 0; }
			.real { background-color: #66CC66; padding: 2mm; }
			.fake { background-color: #CC3333; padding: 2mm; }
		</style>
		<h1>Single quoted attribute values containing double quotes</h1>

		<p>Both QR codes encode {"t":1,"d":5} and should be identical. The left one has its code in single quotes, the right one in double quotes with &amp;quot;.</p>
		<barcode code=\'{"t":1,"d":5}\' type="qr" size="0.8" />
		<barcode code="{&quot;t&quot;:1,&quot;d&quot;:5}" type="qr" size="0.8" />

		<p>A green box: the class="fake" inside the single quoted title must not replace class="real".</p>
		<div class="real" title=\'x class="fake"\'>class="real"</div>

		<p>A green box: the same with the single quoted value first.</p>
		<div title=\'x class="fake"\' class="real">class="real"</div>';

		$this->mpdf = new \Mpdf\Mpdf();
		$this->mpdf->WriteHTML($html);
	}

}
