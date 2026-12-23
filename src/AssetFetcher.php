<?php

namespace Mpdf;

use Mpdf\File\LocalContentLoaderInterface;
use Mpdf\File\StreamWrapperChecker;
use Mpdf\Http\ClientInterface;
use Mpdf\Exception\AssetFetchingException;
use Mpdf\Log\Context as LogContext;
use Mpdf\PsrHttpMessageShim\Request;
use Mpdf\PsrLogAwareTrait\PsrLogAwareTrait;
use Mpdf\Utils\Path;
use Psr\Log\LoggerInterface;

class AssetFetcher implements \Psr\Log\LoggerAwareInterface, \Mpdf\AssetFetcherInterface
{

	use PsrLogAwareTrait;

	private $mpdf;

	private $contentLoader;

	private $http;

	public function __construct(Mpdf $mpdf, LocalContentLoaderInterface $contentLoader, ClientInterface $http, LoggerInterface $logger)
	{
		$this->mpdf = $mpdf;
		$this->contentLoader = $contentLoader;
		$this->http = $http;
		$this->logger = $logger;
	}

	/**
	 * Reads a local file from disk, opens a path through another allowed stream wrapper, such as s3://, with PHP, and
	 * fetches an http or https URL through the HTTP client
	 *
	 * @param string $path
	 * @param string|false|null $originalSrc The path as written, before the base path resolved it
	 *
	 * @return string
	 *
	 * @throws \Mpdf\Exception\AssetFetchingException If a path uses a stream wrapper that isn't allowed, or is a file
	 *                                                 outside `allowedLocalPaths`
	 */
	public function fetchDataFromPath($path, $originalSrc = null)
	{
		// ServiceFactory checks too, through CheckedAssetFetcher. This covers an AssetFetcher built directly
		(new StreamWrapperChecker($this->mpdf))->assertAllowed($path, $originalSrc);

		$this->mpdf->GetFullPath($path);

		$data = (string) $this->fetchLocalContent($path, $originalSrc);

		if ($data !== '') {
			return $data;
		}

		// Say why an original source on disk was passed over. Only an absolute one is checked, as PHP would look up a
		// relative one in the working directory rather than under the base path
		if ($originalSrc && $this->mpdf->basepathIsLocal && $this->isAbsolute($originalSrc)) {
			$outside = $this->fileOutsideFolders($originalSrc);

			if ($outside !== null) {
				$this->logger->warning(sprintf('File "%s" is outside "allowedLocalPaths", so it was not read from disk', $outside), ['context' => LogContext::REMOTE_CONTENT]);
			}
		}

		if ($this->isPathLocal($path)) {
			return '';
		}

		// A file on a listed share is only read from disk, so a missing one isn't requested over HTTP
		if (!Path::isLocal($path) && !Path::isOnListedShare($path, $this->mpdf->allowedLocalPaths)) {
			return $this->usesOtherStreamWrapper($path) ? (string) $this->loadIfOpenable($path, 'through its stream wrapper') : $this->fetchRemoteContent($path);
		}

		$outside = $this->fileOutsideFolders($path);

		if ($outside !== null) {
			throw new AssetFetchingException(sprintf('File "%s" is outside "allowedLocalPaths"', $outside));
		}

		// A missing file comes back empty, so a caller can try another path
		return '';
	}

	/**
	 * Whether a path is absolute: it starts at the root, with a drive letter, with file://, or on a network share
	 *
	 * @param string $path
	 *
	 * @return bool
	 */
	private function isAbsolute($path)
	{
		return Path::isFileUrl($path) || strspn($path, '/\\', 0, 1) === 1 || preg_match('@^[a-z]:[/\\\\]@i', $path) === 1;
	}

	/**
	 * The path, as written or percent-decoded, that's an existing file outside `allowedLocalPaths`, or null if
	 * neither is. Always null with no folders listed
	 *
	 * @param string $path
	 *
	 * @return string|null
	 */
	private function fileOutsideFolders($path)
	{
		if ($this->mpdf->allowedLocalPaths === null) {
			return null;
		}

		foreach ($this->candidates($path) as $candidate) {
			if (Path::resolveOnDisk($candidate) !== false && !$this->isPathLocal($candidate)) {
				return $candidate;
			}
		}

		return null;
	}

	/**
	 * Reads an asset from disk: the original source first if the base path is local, then the resolved path. Returns
	 * an empty string if neither can be read
	 *
	 * @param string $path
	 * @param string|null $originalSrc
	 *
	 * @return string
	 */
	public function fetchLocalContent($path, $originalSrc)
	{
		if ($originalSrc && $this->mpdf->basepathIsLocal && ($file = $this->fileToRead($originalSrc)) !== false) {
			$data = $this->loadIfOpenable($file, 'with local basepath');

			if ($data !== null) {
				return $data;
			}
		}

		foreach ($this->candidates($path) as $candidate) {
			if ($candidate && ($file = $this->fileToRead($candidate)) !== false) {
				$data = $this->loadIfOpenable($file, 'with non-local basepath');

				if ($data !== null) {
					return $data;
				}
			}
		}

		return '';
	}

	/**
	 * Loads a file through the content loader if it can be opened, or returns null, so a loader from the container is
	 * never handed a missing file
	 *
	 * @param string $file
	 * @param string $how How it was found, for the debug log
	 *
	 * @return string|null
	 */
	private function loadIfOpenable($file, $how)
	{
		$check = @fopen($file, 'rb');

		if (!$check) {
			return null;
		}

		fclose($check);
		$this->logger->debug(sprintf('Fetching content of file "%s" %s', $file, $how), ['context' => LogContext::REMOTE_CONTENT]);

		return (string) $this->contentLoader->load($file);
	}

	/**
	 * Whether a path goes through a registered stream wrapper other than http and https, such as s3:// or ftp://. The
	 * wrapper has already been checked against `whitelistStreamWrappers`
	 *
	 * @param string $path
	 *
	 * @return bool
	 */
	private function usesOtherStreamWrapper($path)
	{
		$wrapper = Path::wrapper($path);

		return $wrapper !== null && !in_array($wrapper, ['http', 'https'], true) && in_array($wrapper, array_map('strtolower', \stream_get_wrappers()), true);
	}

	/**
	 * The path as written and percent-decoded. A path taken from a URL, such as a stylesheet's url(), may have its
	 * spaces and brackets percent-encoded
	 *
	 * @param string $path
	 *
	 * @return string[]
	 */
	private function candidates($path)
	{
		return array_unique([$path, rawurldecode($path)]);
	}

	public function fetchRemoteContent($path)
	{
		$data = '';

		try {

			$this->logger->debug(sprintf('Fetching remote content of file "%s"', $path), ['context' => LogContext::REMOTE_CONTENT]);

			/** @var \Mpdf\PsrHttpMessageShim\Response $response */
			$response = $this->http->sendRequest(new Request('GET', $path));

			if (!str_starts_with((string) $response->getStatusCode(), '2')) {

				$message = sprintf('Non-OK HTTP response "%s" on fetching remote content "%s" because of an error', $response->getStatusCode(), $path);
				if ($this->mpdf->debug) {
					throw new \Mpdf\MpdfException($message);
				}

				$this->logger->info($message);

				return $data;
			}

			$data = $response->getBody()->getContents();

		} catch (\InvalidArgumentException $e) {
			$message = sprintf('Unable to fetch remote content "%s" because of an error "%s"', $path, $e->getMessage());
			if ($this->mpdf->debug) {
				throw new \Mpdf\MpdfException($message, 0, E_ERROR, null, null, $e);
			}

			$this->logger->warning($message);
		}

		return $data;
	}

	/**
	 * Whether `allowedLocalPaths` lets mPDF read a path from disk. mPDF's own missing-image placeholder is always
	 * allowed
	 *
	 * @param string $path
	 *
	 * @return bool
	 */
	public function isPathLocal($path)
	{
		return $this->fileToRead($path) !== false;
	}

	/**
	 * The path to open on disk, or false if `allowedLocalPaths` doesn't allow it. mPDF's own missing-image
	 * placeholder is always allowed
	 *
	 * @param string $path
	 *
	 * @return string|false
	 */
	private function fileToRead($path)
	{
		$file = Path::fileToRead($path, $this->mpdf->allowedLocalPaths);

		if ($file === false && Path::isSameFile($path, $this->mpdf->noImageFile)) {
			return realpath($this->mpdf->noImageFile);
		}

		return $file;
	}

}
