<?php

namespace Snapshots;

/**
 * Justified Arabic text written with MultiCell() in a font that uses kashida is stretched by lengthening the joins
 * between letters as well as by widening the spaces (mpdf/mpdf#2184)
 *
 * @group snapshot
 */
class MultiCellKashidaSnapshotTest extends Snapshot
{

	/**
	 * The fixture's name
	 *
	 * @return string
	 */
	public function getId()
	{
		return 'multicell-kashida';
	}

	/**
	 * Each case's font, directionality and text, under a caption saying how its lines should look
	 *
	 * @return array
	 */
	protected function cases()
	{
		$pangram = 'نص حكيم له سر قاطع وذو شأن عظيم مكتوب على ثوب أخضر ومغلف بجلد أزرق';

		return [
			[
				'xbriyaz',
				'rtl',
				$pangram . ' ' . $pangram,
				'XB Riyaz: every line but the last reaches both sides of the box. The third line, which has the most room to fill, lengthens the joins between letters (kashida) instead of leaving wide gaps between its words.',
			],
			[
				'dejavusans',
				'rtl',
				'Test مَرْحَباً بِكُمْ في اخْتِبارٍ طَويلٍ للتَّحَقُّقِ من تَبْريرِ النَّصِّ العَرَبيِّ 12345',
				'DejaVu Sans, Arabic with diacritics after a Latin word and before digits: every line but the last reaches both sides of the box, the joins between letters are drawn longer (kashida) so the gaps between words stay narrow, and the diacritics sit over and under their letters.',
			],
		];
	}

	/**
	 * A justified MultiCell() box for each case, under a caption saying how its lines should look
	 */
	public function generatePdf()
	{
		$this->mpdf = $this->createMpdf();
		$this->mpdf->WriteHTML('<h1 style="font-size: 13pt">Justified Arabic text in MultiCell()</h1>');

		foreach ($this->cases() as $case) {
			$this->mpdf->SetFont('dejavusans', '', 8);
			$this->mpdf->MultiCell(0, 4, $case[3]);
			$this->mpdf->Ln(1);

			$this->mpdf->SetFont($case[0], '', 16);
			$this->mpdf->MultiCell(60, 9, $case[2], 1, 'J', 0, '', $case[1]);
			$this->mpdf->Ln(5);
		}
	}

}
