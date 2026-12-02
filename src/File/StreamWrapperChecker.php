<?php

namespace Mpdf\File;

use Mpdf\Exception\AssetFetchingException;
use Mpdf\Mpdf;
use Mpdf\Utils\Path;

final class StreamWrapperChecker
{

	private $mpdf;

	public function __construct(Mpdf $mpdf)
	{
		$this->mpdf = $mpdf;
	}

	/**
	 * Whether a path uses a stream wrapper that isn't allowed. If the path starts with more than one wrapper, each of
	 * them is checked
	 *
	 * @param string $filename
	 * @return bool
	 * @since 7.1.8
	 */
	public function hasBlacklistedStreamWrapper($filename)
	{
		if (strpos($filename, '://') === false) {
			return false;
		}

		$registered = array_map('strtolower', stream_get_wrappers());
		$allowed = $this->getWhitelistedStreamWrappers();

		while (($wrapper = Path::wrapper($filename)) !== null) {
			if (in_array($wrapper, $registered, true) && !in_array($wrapper, $allowed, true)) {
				return true;
			}

			$filename = substr($filename, strlen($wrapper) + 3);
		}

		return false;
	}

	/**
	 * Prevents insecure PHP object injection through phar:// wrapper
	 *
	 * The path is checked as given, and again after it's resolved against the base path
	 *
	 * @see https://github.com/mpdf/mpdf/issues/949
	 * @see https://github.com/mpdf/mpdf/issues/1381
	 *
	 * @param string $path
	 * @param string|null $originalSrc
	 *
	 * @throws \Mpdf\Exception\AssetFetchingException If any of these paths uses a stream wrapper that isn't allowed,
	 *                                                 or is on a network share not listed in `allowedLocalPaths`
	 */
	public function assertAllowed($path, $originalSrc)
	{
		// Check the paths as given, then the path resolved against the base path
		$this->assertUsable($path);
		$this->assertUsable((string) $originalSrc);

		$resolved = $path;
		$this->mpdf->GetFullPath($resolved);

		if ($resolved !== $path) {
			$this->assertUsable($resolved);
		}
	}

	/**
	 * The reason a path can't be used, or null if it can. A path can't be used if it goes through a stream wrapper
	 * that isn't allowed, or is on a network share not listed in `allowedLocalPaths`
	 *
	 * @param string $path
	 *
	 * @return string|null
	 */
	public function refusal($path)
	{
		if ($this->hasBlacklistedStreamWrapper($path)) {
			return 'File contains an invalid stream. Only ' . implode(', ', $this->getWhitelistedStreamWrappers()) . ' streams are allowed.';
		}

		if (Path::isNetworkShare($path) && !Path::isOnListedShare($path, $this->mpdf->allowedLocalPaths)) {
			return sprintf('File "%s" is on a network share not listed in "allowedLocalPaths". List the share to read it', $path);
		}

		return null;
	}

	/**
	 * Throws if a path can't be used. An empty path is skipped
	 *
	 * @param string $path
	 *
	 * @throws \Mpdf\Exception\AssetFetchingException
	 */
	private function assertUsable($path)
	{
		$refusal = $path === '' ? null : $this->refusal($path);

		if ($refusal !== null) {
			throw new AssetFetchingException($refusal);
		}
	}

	/**
	 * The allowed stream wrappers, in lower case. phar is always removed, whatever case it's written in
	 *
	 * @return string[]
	 */
	public function getWhitelistedStreamWrappers()
	{
		return array_diff(array_map('strtolower', $this->mpdf->whitelistStreamWrappers), ['phar']);
	}

}
