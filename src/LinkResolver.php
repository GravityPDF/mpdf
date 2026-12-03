<?php

namespace Mpdf;

/**
 * Turns an href into what a link annotation points at, so text, images and other objects inside one link agree.
 */
class LinkResolver
{

	use Strict;

	/**
	 * @var \Mpdf\Mpdf
	 */
	private $mpdf;

	/**
	 * @param \Mpdf\Mpdf $mpdf
	 */
	public function __construct(Mpdf $mpdf)
	{
		$this->mpdf = $mpdf;
	}

	/**
	 * The link target for an href: a new internal link when it names an anchor in this document, otherwise the href.
	 *
	 * @param string $href
	 *
	 * @return int|string
	 */
	public function resolve($href)
	{
		if (!$this->isNamedAnchorReference($href)) {
			return $href;
		}

		// Every reference gets its own link, so a repeated name is keyed with extra leading "#"s
		while (array_key_exists($href, $this->mpdf->internallink)) {
			$href = '#' . $href;
		}

		$this->mpdf->internallink[$href] = $this->mpdf->AddLink();

		return $this->mpdf->internallink[$href];
	}

	/**
	 * Whether an href names a destination in this document (written as /Dest) rather than a target
	 * outside it (/URI).
	 *
	 * A dot is taken to mean a file or host name. That alone would read a dotless URL such as http://localhost/
	 * or tel:123 as an anchor that matches nothing, so known schemes are checked too.
	 *
	 * @param string $href
	 *
	 * @return bool
	 */
	private function isNamedAnchorReference($href)
	{
		if (strpos($href, '@') === 0) {
			return false; // "@3", an explicit page number
		}

		if (strpos($href, '.') !== false) {
			return false;
		}

		return !preg_match('/^(?:https?|ftps?|mailto|tel|sms):/i', $href);
	}

}
