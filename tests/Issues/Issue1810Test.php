<?php

namespace Issues;

use Mpdf\Mpdf;
use Mpdf\PageStreams;

class Issue1810Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	use PageStreams;

	/**
	 * A table with overflow: wrap whose cells hold non-breaking spaces must
	 * render without warnings in core-font mode, where text is single-byte.
	 */
	public function testTableOverflowWrapWithNonBreakingSpacesDoesNotWarn()
	{
		$this->assertDrawsSilently(function (Mpdf $mpdf) {
			$mpdf->WriteHTML(
				'<table border="1" style="overflow:wrap;"><tr>'
				. '<td>Row 1</td><td>This&nbsp;cell&nbsp;has&nbsp;non-breaking-spaces</td><td>This is data</td>'
				. '</tr></table>'
			);
		});
	}

}
