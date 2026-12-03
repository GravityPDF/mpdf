<?php

namespace Mpdf\Image;

use Mpdf\Mpdf;

/**
 * PDF/A-1 forbids transparency, PDF/A-2 and PDF/A-3 allow it (mpdf/mpdf#2221)
 */
class PdfaTransparencyTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * The PDF/A versions that allow transparency
	 *
	 * @return array[]
	 */
	public function transparentVersions()
	{
		return [
			'PDF/A-2b' => ['2-B'],
			'PDF/A-3b' => ['3-B'],
		];
	}

	/**
	 * A truecolour PNG keeps its alpha channel as a soft mask
	 *
	 * @dataProvider transparentVersions
	 *
	 * @param string $version
	 */
	public function testAnAlphaChannelIsKeptAsASoftMask($version)
	{
		$this->assertStringContainsString('/SMask', $this->render($version, $this->truecolourPng()));
	}

	/**
	 * A palette PNG whose tRNS chunk gives its entries an alpha keeps it as a soft mask too
	 *
	 * @dataProvider transparentVersions
	 *
	 * @param string $version
	 */
	public function testAPaletteAlphaIsKeptAsASoftMask($version)
	{
		$this->assertStringContainsString('/SMask', $this->render($version, $this->palettePng()));
	}

	/**
	 * The alpha channel is kept under the CMYK colour space restriction as well
	 *
	 * @dataProvider transparentVersions
	 *
	 * @param string $version
	 */
	public function testAnAlphaChannelIsKeptWhenTheImageIsConvertedToCmyk($version)
	{
		$this->assertStringContainsString('/SMask', $this->render($version, $this->truecolourPng(), ['restrictColorSpace' => 3]));
	}

	/**
	 * Nothing was taken out of the image, so there is nothing to warn about and the document is output without
	 * PDFAauto
	 *
	 * @dataProvider transparentVersions
	 *
	 * @param string $version
	 */
	public function testNoWarningIsRaisedWithoutPdfaAuto($version)
	{
		$mpdf = $this->document($version, $this->truecolourPng(), ['PDFAauto' => false]);

		$this->assertSame([], $mpdf->PDFAXwarnings);
		$this->assertStringContainsString('/SMask', $mpdf->Output('', 'S'));
	}

	/**
	 * PDF/A-1 still loses the alpha channel
	 */
	public function testPdfA1RemovesTheAlphaChannel()
	{
		$this->assertStringNotContainsString('/SMask', $this->render('1-B', $this->truecolourPng()));
	}

	/**
	 * PDF/A-1 without PDFAauto still refuses the image
	 */
	public function testPdfA1WithoutPdfaAutoReportsTheAlphaChannel()
	{
		$mpdf = $this->document('1-B', $this->truecolourPng(), ['PDFAauto' => false]);

		$this->assertStringContainsString('Transparency (alpha channel) not permitted', implode("\n", $mpdf->PDFAXwarnings));
	}

	/**
	 * Draws the PNG into a PDF/A document of the given version and outputs it
	 *
	 * @param string $version
	 * @param string $png
	 * @param mixed[] $config
	 *
	 * @return string the PDF
	 */
	private function render($version, $png, array $config = [])
	{
		return $this->document($version, $png, $config)->Output('', 'S');
	}

	/**
	 * Draws the PNG into a PDF/A document of the given version
	 *
	 * @param string $version
	 * @param string $png
	 * @param mixed[] $config
	 *
	 * @return Mpdf
	 */
	private function document($version, $png, array $config = [])
	{
		$mpdf = new Mpdf(array_merge(['PDFA' => true, 'PDFAauto' => true, 'PDFAversion' => $version], $config));
		$mpdf->WriteHTML('<img src="data:image/png;base64,' . base64_encode($png) . '">');

		return $mpdf;
	}

	/**
	 * A 4x4 truecolour PNG, opaque red on the left half and fully transparent on the right
	 *
	 * @return string
	 */
	private function truecolourPng()
	{
		$image = imagecreatetruecolor(4, 4);
		imagealphablending($image, false);
		imagesavealpha($image, true);
		imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
		imagefilledrectangle($image, 0, 0, 1, 3, imagecolorallocatealpha($image, 255, 0, 0, 0));

		return $this->encode($image);
	}

	/**
	 * A 4x4 palette PNG, opaque red on the left half and half transparent blue on the right
	 *
	 * @return string
	 */
	private function palettePng()
	{
		$image = imagecreate(4, 4);
		imagecolorallocatealpha($image, 255, 0, 0, 0);
		imagefilledrectangle($image, 2, 0, 3, 3, imagecolorallocatealpha($image, 0, 0, 255, 64));

		return $this->encode($image);
	}

	/**
	 * Encodes a GD image as PNG
	 *
	 * @param resource|\GdImage $image
	 *
	 * @return string the image as a PNG
	 */
	private function encode($image)
	{
		ob_start();
		imagepng($image);

		return ob_get_clean();
	}

}
