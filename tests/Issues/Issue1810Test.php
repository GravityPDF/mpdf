<?php

namespace Issues;

class Issue1810Test extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * A table with overflow: wrap whose cells hold non-breaking spaces must
	 * render without warnings in core-font mode, where text is single-byte.
	 */
	public function testTableOverflowWrapWithNonBreakingSpacesDoesNotWarn()
	{
		$warnings = [];

		set_error_handler(function ($errno, $errstr) use (&$warnings) {
			$warnings[] = $errstr;

			return true;
		});

		try {
			$mpdf = new \Mpdf\Mpdf(['mode' => 'c']);
			$mpdf->WriteHTML(
				'<table border="1" style="overflow:wrap;"><tr>'
				. '<td>Row 1</td><td>This&nbsp;cell&nbsp;has&nbsp;non-breaking-spaces</td><td>This is data</td>'
				. '</tr></table>'
			);
			$mpdf->Output('', 'S');
		} finally {
			restore_error_handler();
		}

		$this->assertSame([], $warnings);
	}

}
