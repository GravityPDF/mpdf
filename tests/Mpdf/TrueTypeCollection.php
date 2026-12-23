<?php

namespace Mpdf;

/**
 * Builds a TrueType Collection from single fonts, so tests can read collection members without shipping a .ttc
 */
class TrueTypeCollection
{

	/**
	 * Write a TrueType Collection of the fonts in $files, each copied in whole with its table offsets moved to where
	 * it now starts. Nothing is shared between them, which the format allows but does not require.
	 *
	 * @param string[] $files
	 * @param string $destination
	 */
	public static function write(array $files, $destination)
	{
		$header = 'ttcf' . pack('NN', 0x00010000, count($files));
		$start = strlen($header) + 4 * count($files);
		$body = '';

		foreach ($files as $file) {
			$font = file_get_contents($file);
			$header .= pack('N', $start);

			$numTables = unpack('n', substr($font, 4, 2));
			for ($i = 0; $i < $numTables[1]; $i++) {
				$record = 12 + 16 * $i + 8;
				$offset = unpack('N', substr($font, $record, 4));
				$font = substr_replace($font, pack('N', $offset[1] + $start), $record, 4);
			}

			$font .= str_repeat("\0", (4 - strlen($font) % 4) % 4);
			$body .= $font;
			$start += strlen($font);
		}

		file_put_contents($destination, $header . $body);
	}

}
