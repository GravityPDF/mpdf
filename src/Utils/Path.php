<?php

namespace Mpdf\Utils;

class Path
{
	/**
	 * Whether each folder's file system ignores case, by resolved folder
	 *
	 * @var bool[]
	 */
	private static $ignoresCase = [];
	/**
	 * Convert a relative path to an absolute path
	 *
	 * @param string $relPath
	 * @param string $basePath The absolute path to prefix to the relative path (can be a path or URL)
	 * @param string[]|string|null $allowedLocalPaths The `allowedLocalPaths` setting, which says whether a network share
	 *                                                path is written with forward slashes
	 * @return string
	 */
	public static function relativeToAbsolutePath($relPath, $basePath, $allowedLocalPaths = null)
	{
		$path = self::resolveAgainst($relPath, $basePath, $allowedLocalPaths);

		// Under a base path on a listed share, a path starting with // that's left the listed folders is written as a
		// share path, so it's refused rather than requested over HTTP. Otherwise it's a protocol-relative URL, and takes
		// the base path's scheme, or http
		if (strpos($path, '//') === 0 && !self::isOnListedShare($path, $allowedLocalPaths)) {
			if (self::isOnListedShare($basePath, $allowedLocalPaths)) {
				return str_replace('/', '\\', $path);
			}

			$scheme = parse_url($basePath, PHP_URL_SCHEME);

			return ($scheme ?: 'http') . ':' . $path;
		}

		return $path;
	}

	/**
	 * A path resolved against the base path, which may still start with two slashes
	 *
	 * @param string $relPath
	 * @param string $basePath
	 * @param string[]|string|null $allowedLocalPaths The `allowedLocalPaths` setting
	 *
	 * @return string
	 */
	private static function resolveAgainst($relPath, $basePath, $allowedLocalPaths)
	{
		if (self::isDataUri($relPath)) {
			return $relPath;
		}

		// A share is never turned into a URL. A listed one gets forward slashes, so a stylesheet's folder can be found
		// from it; any other is left as written, to be refused later
		if (self::isOnListedShare($relPath, $allowedLocalPaths)) {
			return str_replace('\\', '/', $relPath);
		}

		if (self::isNetworkShare($relPath)) {
			return $relPath;
		}

		 // Fix Windows paths
		$relPath = str_replace("\\", '/', $relPath);

		// mPDF 5.7.2
		if (strpos($relPath, '//') === 0) {
			$scheme = parse_url($basePath, PHP_URL_SCHEME);
			$scheme = $scheme ?: 'http';
			$relPath = $scheme . ':' . $relPath;
		}

		// Removes a leading ./
		$relPath = preg_replace('|^\./|', '', $relPath);
		if (strpos($relPath, '#') === 0) {
			return $relPath;
		}

		// Skip schemes not supported by installed stream wrappers
		$wrappers = stream_get_wrappers();
		$pattern = sprintf('@^(?!%s)[a-z0-9\.\-+]+:.*@i', implode('|', $wrappers));
		if (preg_match($pattern, $relPath)) {
			return $relPath;
		}

		// Leave a URL as it is, however long its scheme
		if (self::wrapper($relPath) !== null) {
			return $relPath;
		}

		// It is a relative link
		if (strpos($relPath, '../') === 0) {
			$backtrackamount = substr_count($relPath, '../');
			$maxbacktrack = substr_count($basePath, '/') - 3;
			$filepath = str_replace('../', '', $relPath);
			$relPath = $basePath;

			// If it is an invalid relative link, then make it go to directory root
			if ($backtrackamount > $maxbacktrack) {
				$backtrackamount = $maxbacktrack;
			}

			// Backtrack some directories
			for ($i = 0; $i < $backtrackamount + 1; $i++) {
				$relPath = substr($relPath, 0, strrpos($relPath, "/"));
			}

			// Make it an absolute path
			$relPath .= '/' . $filepath;

			return $relPath;
		}

		// It is a local link. Ignore potential file errors
		if ((strpos($relPath, ":/") === false || strpos($relPath, ":/") > 10) &&
			!@is_file($relPath)
			) {

			if (strpos($relPath, '/') !== 0) {
				return $basePath . $relPath;
			}

			// The root of a listed share is the share itself, //server/share, not its server
			if (self::isOnListedShare($basePath, $allowedLocalPaths)) {
				$parts = explode('/', str_replace('\\', '/', self::withoutFileScheme($basePath)), 5);

				return '//' . $parts[2] . (isset($parts[3]) && $parts[3] !== '' ? '/' . $parts[3] : '') . $relPath;
			}

			$tr = parse_url($basePath);

			// mPDF 5.7.2
			$root = '';
			if (!empty($tr['scheme'])) {
				$root .= $tr['scheme'] . '://';
			} elseif (!empty($tr['host'])) {
				// Keep the leading // of a base path like //cdn.example/, or the host name would be read as a folder
				$root .= '//';
			}

			$root .= !empty($tr['host']) ? $tr['host'] : '';
			$root .= !empty($tr['port']) ? ':' . $tr['port'] : ''; // mPDF 5.7.3

			$relPath = $root . $relPath;
		}

		return $relPath;
	}

	/**
	 * Whether a path is a file on disk: a file:// URL or a path without a scheme. A path starting with two slashes
	 * isn't, as it's a network share or a protocol-relative URL
	 *
	 * @param string $path
	 *
	 * @return bool
	 */
	public static function isLocal($path)
	{
		if (strpos($path, '://') !== false && !self::isFileUrl($path)) {
			return false;
		}

		return strspn(self::withoutFileScheme($path), '/\\', 0, 2) < 2;
	}

	/**
	 * Whether mPDF may read a path from disk. With `allowedLocalPaths` null, any local path is allowed but no network
	 * share; with folders listed, only paths inside them are
	 *
	 * @param string $path
	 * @param string[]|string|null $allowedLocalPaths The `allowedLocalPaths` setting
	 *
	 * @return bool
	 */
	public static function isAllowedLocal($path, $allowedLocalPaths)
	{
		return self::fileToRead($path, $allowedLocalPaths) !== false;
	}

	/**
	 * The path to open when reading a file from disk, or false if `allowedLocalPaths` doesn't allow it. When folders
	 * are listed, the resolved path is returned, so the file that's opened is the same one that was checked
	 *
	 * @param string $path
	 * @param string[]|string|null $allowedLocalPaths The `allowedLocalPaths` setting. A single folder can be given as
	 *                                                a string
	 *
	 * @return string|false
	 */
	public static function fileToRead($path, $allowedLocalPaths)
	{
		// A data: URI contains its content, so there's no file to keep inside a folder
		if (self::isDataUri($path)) {
			return $path;
		}

		// PHP's file functions throw on a path containing a null byte, such as one percent-decoded from %00
		if (strpos($path, "\0") !== false) {
			return false;
		}

		// A network share is read only when it's listed
		if ($allowedLocalPaths === null) {
			return self::isLocal($path) ? $path : false;
		}

		return self::fileInFolders($path, (array) $allowedLocalPaths);
	}

	/**
	 * The path to open if the path is inside one of the folders, or false if it isn't. A local path is compared
	 * after both it and the folder are resolved, so a file that doesn't exist is never inside a folder. On Windows a
	 * network share path is compared as text; on other systems it's a local folder, so it's resolved like any other
	 *
	 * @param string $path
	 * @param string[] $folders Local folders, or network share folders such as \\server\share\wp-content
	 *
	 * @return string|false
	 */
	private static function fileInFolders($path, array $folders)
	{
		if (strspn(self::withoutFileScheme($path), '/\\', 0, 2) === 2) {
			if (!self::isInNetworkShares($path, $folders)) {
				return false;
			}

			if (DIRECTORY_SEPARATOR === '\\') {
				return $path;
			}
		}

		$real = self::resolveOnDisk($path);
		if ($real === false) {
			return false;
		}

		foreach ($folders as $folder) {
			$base = self::resolveOnDisk((string) $folder);

			if ($base !== false && self::startsWithFolder($real, $base)) {
				return $real;
			}
		}

		return false;
	}

	/**
	 * Whether a resolved path is inside the folder. Case is ignored if the folder's file system ignores it
	 *
	 * @param string $path
	 * @param string $folder
	 *
	 * @return bool
	 */
	private static function startsWithFolder($path, $folder)
	{
		$folder = rtrim($folder, '/\\') . DIRECTORY_SEPARATOR;

		if (self::ignoresCase($folder)) {
			$path = strtolower($path);
			$folder = strtolower($folder);
		}

		return strpos($path, $folder) === 0;
	}

	/**
	 * Whether a folder's file system ignores case. Always true on Windows; elsewhere, true if the folder can still be
	 * found with the case of its letters changed. The answer is kept for each folder, as every asset checks it
	 *
	 * @param string $folder A resolved folder
	 *
	 * @return bool
	 */
	private static function ignoresCase($folder)
	{
		if (DIRECTORY_SEPARATOR === '\\') {
			return true;
		}

		if (!isset(self::$ignoresCase[$folder])) {
			$changed = strtoupper($folder) !== $folder ? strtoupper($folder) : strtolower($folder);
			$stat = $changed === $folder ? false : @stat($folder);
			$changedStat = $stat ? @stat($changed) : false;

			self::$ignoresCase[$folder] = $stat && $changedStat && $stat['dev'] === $changedStat['dev'] && $stat['ino'] === $changedStat['ino'];
		}

		return self::$ignoresCase[$folder];
	}

	/**
	 * Whether a path can only be on a network share: \\server\share, the same with mixed slashes, or file:// followed
	 * by two slashes. //host/path isn't, as it's a protocol-relative URL
	 *
	 * @param string $path
	 *
	 * @return bool
	 */
	public static function isNetworkShare($path)
	{
		$start = substr(self::withoutFileScheme($path), 0, 2);

		return strspn($start, '/\\') === 2 && ($start !== '//' || self::isFileUrl($path));
	}

	/**
	 * Whether a path is on a network share that `allowedLocalPaths` lists. Never with `allowedLocalPaths` null
	 *
	 * @param string $path
	 * @param string[]|string|null $allowedLocalPaths The `allowedLocalPaths` setting
	 *
	 * @return bool
	 */
	public static function isOnListedShare($path, $allowedLocalPaths)
	{
		return $allowedLocalPaths !== null && self::isInNetworkShares($path, (array) $allowedLocalPaths);
	}

	/**
	 * Whether a path is one of the network share folders given, or inside one. Slash direction and case are ignored.
	 * A path with a folder name made only of dots and spaces, such as "..", never matches
	 *
	 * @param string $path
	 * @param string[] $shares Network share folders, such as \\server\share\wp-content
	 *
	 * @return bool
	 */
	public static function isInNetworkShares($path, array $shares)
	{
		if (!$shares) {
			return false;
		}

		$path = self::comparableShare($path);

		// Windows drops trailing dots and spaces from a folder name, so ".. " can mean the parent. No real folder needs
		// a name made only of dots and spaces
		if (strpos($path, '//') !== 0 || preg_match('@/[. ]*\.[. ]*(?=/|$)@', $path)) {
			return false;
		}

		foreach ($shares as $share) {
			$share = rtrim(self::comparableShare($share), '/');

			if (strpos($share, '//') === 0 && ($path === $share || strpos($path, $share . '/') === 0)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether two local paths name the same existing file
	 *
	 * @param string $path
	 * @param string $file
	 *
	 * @return bool
	 */
	public static function isSameFile($path, $file)
	{
		$real = self::resolveOnDisk($path);

		return $real !== false && $real === realpath($file);
	}

	/**
	 * Resolves a path on disk, or returns false if it isn't on disk or doesn't exist. On Windows a network share path
	 * isn't resolved, as that would connect to the share; on other systems it's a local folder, so it's resolved like
	 * any other path
	 *
	 * @param string $path
	 *
	 * @return string|false
	 */
	public static function resolveOnDisk($path)
	{
		$share = strspn(self::withoutFileScheme($path), '/\\', 0, 2) === 2;

		// realpath('') returns the working directory, so an empty path must not be resolved
		if ($path === '' || strpos($path, "\0") !== false || ($share ? DIRECTORY_SEPARATOR === '\\' : !self::isLocal($path))) {
			return false;
		}

		$path = self::withoutFileScheme($path);

		return realpath($share ? str_replace('\\', '/', $path) : $path);
	}

	/**
	 * Whether a path is a data: URI, which holds its content rather than naming a file
	 *
	 * @param string $path
	 *
	 * @return bool
	 */
	private static function isDataUri($path)
	{
		return stripos($path, 'data:') === 0;
	}

	/**
	 * A share path ready to compare: without file://, with forward slashes, in lower case
	 *
	 * @param string $path
	 *
	 * @return string
	 */
	private static function comparableShare($path)
	{
		return strtolower(str_replace('\\', '/', self::withoutFileScheme($path)));
	}

	/**
	 * The stream wrapper a path starts with, such as http in http://, in lower case, or null if it has none
	 *
	 * @param string $path
	 *
	 * @return string|null
	 */
	public static function wrapper($path)
	{
		return preg_match('@^([a-z0-9.+-]+)://@i', $path, $match) ? strtolower($match[1]) : null;
	}

	/**
	 * Whether a path is a file:// URL, in any case, as PHP opens it
	 *
	 * @param string $path
	 *
	 * @return bool
	 */
	public static function isFileUrl($path)
	{
		return stripos($path, 'file://') === 0;
	}

	/**
	 * The path without a leading file://, or file://localhost, which PHP opens as the same file. For file:///C:/...,
	 * the slash before the drive letter is removed too
	 *
	 * @param string $path
	 *
	 * @return string
	 */
	private static function withoutFileScheme($path)
	{
		if (!preg_match('@^file://(?:localhost(?=/))?@i', $path, $scheme)) {
			return $path;
		}

		$path = substr($path, strlen($scheme[0]));

		return preg_match('@^/[a-z]:[/\\\\]@i', $path) ? substr($path, 1) : $path;
	}

	/**
	 * A file's lower-case extension: what follows the last dot of its name, from a URL's path only. Empty when
	 * the name has no dot
	 *
	 * @param string $path A local path or a URL
	 *
	 * @return string
	 */
	public static function extension($path)
	{
		if (!self::isLocal($path)) {
			$path = (string) parse_url($path, PHP_URL_PATH);
		}

		return strtolower(pathinfo(str_replace('\\', '/', $path), PATHINFO_EXTENSION));
	}

	/**
	 * The file under the document root that a URL on this site names, or null if it names none: it has no path, is
	 * on another host, or climbs out of the root with ..
	 *
	 * @param string $url
	 * @param string $siteHost This site's host
	 *
	 * @return string|null
	 */
	public static function documentRootPath($url, $siteHost)
	{
		$parts = parse_url($url);

		if (!isset($parts['path']) || (isset($parts['host']) && strcasecmp($parts['host'], $siteHost) !== 0)) {
			return null;
		}

		if (preg_match('@(^|[/\\\\])\.\.([/\\\\]|$)@', rawurldecode($parts['path']))) {
			return null;
		}

		$local = self::normalizeLocalFilePath($url);

		return $local !== $url ? $local : null;
	}

	/**
	 * Normalize file path for local file system access.
	 *
	 * Converts URLs to local file paths when the base path is local.
	 * Handles DOCUMENT_ROOT and relative paths.
	 *
	 * @param string $path File path or URL
	 * @return string Normalized path
	 */
	public static function normalizeLocalFilePath($path)
	{
		$tr = parse_url($path);
		if (!isset($tr['path'])) {
			return $path;
		}

		$lp = __FILE__;
		$ap = realpath($lp);
		$ap = str_replace("\\", '/', $ap);
		$docroot = substr($ap, 0, strpos($ap, $lp));

		// WriteHTML parses all paths to full URLs; may be local file name
		// DOCUMENT_ROOT is not returned on IIS
		if (!empty($tr['scheme']) && !empty($tr['host']) && !empty($_SERVER['DOCUMENT_ROOT'])) {
			return $_SERVER['DOCUMENT_ROOT'] . $tr['path'];
		}

		if ($docroot) {
			return $docroot . $tr['path'];
		}

		return $path;
	}
}
