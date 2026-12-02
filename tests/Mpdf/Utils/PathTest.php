<?php

namespace Mpdf\Utils;

/**
 * How Utils\Path reads and resolves paths
 */
class PathTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	/**
	 * A path with no scheme, or a file:// URL, is local unless it's on a network share
	 *
	 * @dataProvider paths
	 *
	 * @param string $path
	 * @param bool $local
	 */
	public function testWhetherAPathIsLocal($path, $local)
	{
		$this->assertSame($local, Path::isLocal($path));
	}

	/**
	 * Paths, and whether each is local
	 *
	 * @return array[]
	 */
	public function paths()
	{
		return [
			'absolute' => ['/var/www/image.png', true],
			'relative' => ['images/image.png', true],
			'Windows drive' => ['C:\\www\\image.png', true],
			'file://' => ['file:///var/www/image.png', true],
			'share, backslashes' => ['\\\\server\\share\\image.png', false],
			'share, slashes' => ['//server/share/image.png', false],
			'share, mixed' => ['\\/server/share/image.png', false],
			'share through file://' => ['file:////server/share/image.png', false],
			'http://' => ['http://assets.test/image.png', false],
		];
	}

	/**
	 * With no folders listed, any local path can be read but no network share; with folders listed, only paths inside
	 * them. On Windows a share path is compared as text; elsewhere it's a local path, so one that doesn't exist isn't
	 * inside any folder
	 */
	public function testWhichPathsCanBeReadFromDisk()
	{
		$shares = ['\\\\server\\share\\wp-content'];
		$onWindows = DIRECTORY_SEPARATOR === '\\';

		$this->assertTrue(Path::isAllowedLocal('/var/www/image.png', null));
		$this->assertFalse(Path::isAllowedLocal('\\\\server\\share\\wp-content\\image.png', null));
		$this->assertSame($onWindows, Path::isAllowedLocal('//server/share/wp-content/image.png', $shares));
		$this->assertSame($onWindows, Path::isAllowedLocal('\\\\server\\share\\wp-content\\image.png', $shares));
		$this->assertFalse(Path::isAllowedLocal('\\\\other\\share\\image.png', $shares));
		$this->assertFalse(Path::isAllowedLocal(__FILE__, $shares));
		$this->assertFalse(Path::isAllowedLocal(__FILE__, []));
	}

	/**
	 * On systems other than Windows, a listed share folder is a local folder, so paths in it are resolved and a
	 * symbolic link to a file outside it isn't allowed
	 */
	public function testAShareFolderIsResolvedOffWindows()
	{
		if (DIRECTORY_SEPARATOR === '\\') {
			$this->markTestSkipped('On Windows a share path is compared as written');
		}

		$root = sys_get_temp_dir() . '/mpdf-share-' . uniqid();
		mkdir($root . '/share', 0777, true);
		touch($root . '/share/image.png');
		touch($root . '/outside.png');
		$linked = @symlink($root . '/outside.png', $root . '/share/link.png');
		$share = '/' . $root . '/share';

		try {
			$this->assertSame(realpath($root . '/share/image.png'), Path::fileToRead('/' . $root . '/share/image.png', [$share]));
			$this->assertFalse(Path::fileToRead('/' . $root . '/share/missing.png', [$share]));

			if ($linked) {
				$this->assertFalse(Path::fileToRead('/' . $root . '/share/link.png', [$share]));
			}
		} finally {
			@unlink($root . '/share/link.png');
			unlink($root . '/share/image.png');
			unlink($root . '/outside.png');
			rmdir($root . '/share');
			rmdir($root);
		}
	}

	/**
	 * A single folder can be given as a string, and an empty entry allows nothing
	 */
	public function testASingleFolderCanBeGivenAsAString()
	{
		$this->assertTrue(Path::isAllowedLocal(__FILE__, __DIR__));
		$this->assertFalse(Path::isAllowedLocal(__FILE__, __DIR__ . '/missing'));
		$this->assertFalse(Path::isAllowedLocal(__FILE__, ''));
		$this->assertFalse(Path::isAllowedLocal(__FILE__, ['']));
	}

	/**
	 * A file:// URL is inside a folder, with or without a drive letter
	 */
	public function testAFileUrlIsInsideAFolder()
	{
		$url = 'file:///' . ltrim(str_replace('\\', '/', __FILE__), '/');

		$this->assertTrue(Path::isAllowedLocal($url, [__DIR__]));
		$this->assertTrue(Path::isAllowedLocal($url, ['file:///' . ltrim(str_replace('\\', '/', __DIR__), '/')]));
	}

	/**
	 * Case matters when comparing a path to a folder only if the file system treats case as significant
	 */
	public function testFolderCaseMattersWhereTheFileSystemSaysSo()
	{
		$root = sys_get_temp_dir() . '/mpdf-case-' . uniqid();
		mkdir($root . '/allowed', 0777, true);
		touch($root . '/allowed/image.png');

		try {
			$ignoresCase = file_exists($root . '/ALLOWED/image.png');

			$this->assertSame($ignoresCase, Path::isAllowedLocal($root . '/ALLOWED/image.png', [$root . '/allowed']));
			$this->assertSame($ignoresCase, Path::isAllowedLocal($root . '/allowed/image.png', [$root . '/ALLOWED']));
		} finally {
			unlink($root . '/allowed/image.png');
			rmdir($root . '/allowed');
			rmdir($root);
		}
	}

	/**
	 * A local file is compared with a folder after both are resolved, so "..", a symbolic link pointing outside, or a
	 * folder with a similar name doesn't count as inside
	 */
	public function testALocalFileIsInsideAFolderOnceResolved()
	{
		$root = sys_get_temp_dir() . '/mpdf-path-' . uniqid();
		mkdir($root . '/allowed/sub', 0777, true);
		mkdir($root . '/allowed-old');
		touch($root . '/allowed/sub/image.png');
		touch($root . '/allowed-old/image.png');
		touch($root . '/outside.png');
		$linked = @symlink($root . '/outside.png', $root . '/allowed/link.png');

		try {
			$folders = [$root . '/allowed/'];

			$this->assertTrue(Path::isAllowedLocal($root . '/allowed/sub/image.png', $folders));
			$this->assertTrue(Path::isAllowedLocal('file://' . $root . '/allowed/sub/../sub/image.png', $folders));
			$this->assertFalse(Path::isAllowedLocal($root . '/allowed/../outside.png', $folders));
			$this->assertFalse(Path::isAllowedLocal($root . '/allowed-old/image.png', $folders));
			$this->assertFalse(Path::isAllowedLocal($root . '/allowed/missing.png', $folders));
			$this->assertFalse(Path::isAllowedLocal('http://assets.test' . $root . '/allowed/sub/image.png', $folders));

			if ($linked) {
				$this->assertFalse(Path::isAllowedLocal($root . '/allowed/link.png', $folders));
			}
		} finally {
			@unlink($root . '/allowed/link.png');
			unlink($root . '/allowed/sub/image.png');
			unlink($root . '/allowed-old/image.png');
			unlink($root . '/outside.png');
			rmdir($root . '/allowed/sub');
			rmdir($root . '/allowed');
			rmdir($root . '/allowed-old');
			rmdir($root);
		}
	}

	/**
	 * With no folders listed, a share is left as written, never resolved to a URL, so it's refused later
	 */
	public function testAShareStaysAPathWithNoFoldersListed()
	{
		$this->assertSame('\\\\server\\share\\image.png', Path::relativeToAbsolutePath('\\\\server\\share\\image.png', 'https://site.test/dir/', null));
	}

	/**
	 * Against a base path on a listed share, a path starting at the root starts at the share
	 */
	public function testAPathFromTheRootOfAListedShareStartsAtTheShare()
	{
		$this->assertSame('//server/share/image.png', Path::relativeToAbsolutePath('/image.png', '//server/share/css/', ['\\\\server\\share']));
	}

	/**
	 * A share path with a folder name made only of dots and spaces is outside every listed share, as Windows may read
	 * such a name as the parent folder
	 *
	 * @dataProvider dotFolderNames
	 *
	 * @param string $name
	 * @param bool $inside
	 */
	public function testAShareFolderNameOfOnlyDotsIsRefused($name, $inside)
	{
		$this->assertSame($inside, Path::isInNetworkShares('\\\\fs\\share\\wp-content\\' . $name . '\\secret\\x.png', ['\\\\fs\\share\\wp-content']));
	}

	/**
	 * Folder names, and whether a path through each stays inside the listed share
	 *
	 * @return array[]
	 */
	public function dotFolderNames()
	{
		return [
			'..' => ['..', false],
			'.. with a trailing space' => ['.. ', false],
			'three dots' => ['...', false],
			'. with a trailing space' => ['. ', false],
			'.' => ['.', false],
			'a name with dots' => ['a..b', true],
			'a name starting with dots' => ['..a', true],
			'a name ending in a dot' => ['a.', true],
		];
	}

	/**
	 * Under a base path on a listed share, a path that leaves the listed folder, or holds .., becomes a share path, so
	 * it's refused rather than requested over HTTP
	 *
	 * @dataProvider pathsLeavingAListedShare
	 *
	 * @param string $path
	 * @param string $resolved
	 */
	public function testAPathLeavingAListedShareIsNeverAUrl($path, $resolved)
	{
		$this->assertSame($resolved, Path::relativeToAbsolutePath($path, '//server/share/wp-content/', ['\\\\server\\share\\wp-content']));
	}

	/**
	 * Paths under //server/share/wp-content/, and what each resolves to
	 *
	 * @return string[][]
	 */
	public function pathsLeavingAListedShare()
	{
		return [
			'inside the folder' => ['logo.png', '//server/share/wp-content/logo.png'],
			'from the root of the share' => ['/logo.png', '\\\\server\\share\\logo.png'],
			'up one folder' => ['../logo.png', '\\\\server\\share\\logo.png'],
			'up past the share' => ['../../../logo.png', '\\\\server\\logo.png'],
			'holding ..' => ['a/../logo.png', '\\\\server\\share\\wp-content\\a\\..\\logo.png'],
		];
	}

	/**
	 * A file:// URL is read as PHP opens it: the scheme in any case, and file://localhost as the same file
	 *
	 * @dataProvider fileUrls
	 *
	 * @param string $prefix
	 */
	public function testAFileUrlIsCheckedAsTheFilePhpOpens($prefix)
	{
		$path = $prefix . str_replace('\\', '/', __FILE__);

		$this->assertTrue(Path::isLocal($path));
		$this->assertSame(realpath(__FILE__), Path::fileToRead($path, [__DIR__]));
		$this->assertFalse(Path::fileToRead($path, [__DIR__ . '/Missing']));
	}

	/**
	 * The forms of file:// URL PHP opens, with the slash a drive letter needs on Windows
	 *
	 * @return string[][]
	 */
	public function fileUrls()
	{
		$slash = DIRECTORY_SEPARATOR === '\\' ? '/' : '';

		return [
			'file://' => ['file://' . $slash],
			'FILE://' => ['FILE://' . $slash],
			'file://localhost' => ['file://localhost' . ($slash ?: '')],
			'File://LocalHost' => ['File://LocalHost' . ($slash ?: '')],
		];
	}

	/**
	 * Against a base path starting with //, a path that isn't on a listed share is a URL, so it takes http. A share
	 * base path never gets this far unless it's listed, as an unlisted one is refused
	 *
	 * @dataProvider protocolRelativeBases
	 *
	 * @param string $path
	 * @param string $base
	 * @param string $resolved
	 */
	public function testAPathUnderAProtocolRelativeBaseIsAUrl($path, $base, $resolved)
	{
		$this->assertSame($resolved, Path::relativeToAbsolutePath($path, $base, null));
	}

	/**
	 * Paths, the base path they're resolved against, and what each resolves to
	 *
	 * @return string[][]
	 */
	public function protocolRelativeBases()
	{
		return [
			'a relative path under a share' => ['logo.png', '//fileserver/site/', 'http://fileserver/site/logo.png'],
			'a path from the root under a share' => ['/logo.png', '//fileserver/site/', 'http://fileserver/logo.png'],
			'a path from the root under a protocol-relative URL' => ['/logo.png', '//cdn.test/site/', 'http://cdn.test/logo.png'],
		];
	}

	/**
	 * A leading ./ is removed, but a one-letter folder is kept
	 */
	public function testOnlyALeadingDotFolderIsRemoved()
	{
		$this->assertSame('/var/www/img.png', Path::relativeToAbsolutePath('./img.png', '/var/www/'));
		$this->assertSame('/var/www/a/img.png', Path::relativeToAbsolutePath('a/img.png', '/var/www/'));
	}

	/**
	 * A share or a URL is left as it is when resolved, while a protocol-relative URL takes the base path's scheme
	 *
	 * @dataProvider resolvedPaths
	 *
	 * @param string $path
	 * @param string $resolved
	 */
	public function testAShareOrAUrlIsKeptAsWrittenWhenResolved($path, $resolved)
	{
		$this->assertSame($resolved, Path::relativeToAbsolutePath($path, 'https://site.test/dir/', ['\\\\server\\share\\wp-content']));
	}

	/**
	 * Paths, and what each resolves to
	 *
	 * @return string[][]
	 */
	public function resolvedPaths()
	{
		return [
			'a share' => ['\\\\other\\share\\image.png', '\\\\other\\share\\image.png'],
			'a listed share, forward slashes' => ['//server/share/wp-content/image.png', '//server/share/wp-content/image.png'],
			'a protocol-relative URL' => ['//cdn.test/image.png', 'https://cdn.test/image.png'],
			'a listed share, backslashes' => ['\\\\server\\share\\wp-content\\css\\a.css', '//server/share/wp-content/css/a.css'],
			'a stream wrapper with a long scheme' => ['compress.zlib:///var/www/image.png.gz', 'compress.zlib:///var/www/image.png.gz'],
		];
	}

	/**
	 * Only a path that cannot be a URL counts as a network share
	 *
	 * @dataProvider shares
	 *
	 * @param string $path
	 * @param bool $share
	 */
	public function testWhetherAPathIsOnANetworkShare($path, $share)
	{
		$this->assertSame($share, Path::isNetworkShare($path));
	}

	/**
	 * Paths, and whether each can only be on a network share
	 *
	 * @return array[]
	 */
	public function shares()
	{
		return [
			'backslashes' => ['\\\\server\\share\\image.png', true],
			'mixed' => ['\\/server/share/image.png', true],
			'through file://' => ['file:////server/share/image.png', true],
			'protocol-relative URL' => ['//server/share/image.png', false],
			'absolute' => ['/var/www/image.png', false],
		];
	}

	/**
	 * A path is in a listed share folder whatever its slashes and case, but a similarly named folder beside it, or a
	 * path leaving it through "..", isn't
	 *
	 * @dataProvider sharedFolders
	 *
	 * @param string $path
	 * @param bool $inside
	 */
	public function testWhetherAPathIsInAListedShareFolder($path, $inside)
	{
		$this->assertSame($inside, Path::isInNetworkShares($path, ['\\\\Server\\share\\wp-content\\']));
	}

	/**
	 * Paths, and whether each is in \\Server\share\wp-content
	 *
	 * @return array[]
	 */
	public function sharedFolders()
	{
		return [
			'backslashes' => ['\\\\server\\share\\wp-content\\uploads\\image.png', true],
			'forward slashes' => ['//SERVER/share/wp-content/uploads/image.png', true],
			'through file://' => ['file:////server/share/wp-content/image.png', true],
			'a folder beside it' => ['\\\\server\\share\\wp-content-old\\image.png', false],
			'out through ..' => ['\\\\server\\share\\wp-content\\..\\secret.png', false],
			'another share' => ['\\\\other\\share\\wp-content\\image.png', false],
			'the folder itself' => ['\\\\server\\share\\wp-content', true],
			'not a share' => ['/server/share/wp-content/image.png', false],
		];
	}

	/**
	 * A URL with no path, or one parse_url() can't read, has nothing to look for under the document root, so it is
	 * kept as it is rather than raising a warning
	 *
	 * @dataProvider pathlessUrls
	 *
	 * @param string $url
	 */
	public function testAUrlWithoutAPathIsNotMappedToTheDocumentRoot($url)
	{
		$server = $_SERVER;
		$_SERVER['DOCUMENT_ROOT'] = '/srv/site';

		try {
			$this->assertSame($url, Path::normalizeLocalFilePath($url));
		} finally {
			$_SERVER = $server;
		}
	}

	/**
	 * URLs without a path to map
	 *
	 * @return array[]
	 */
	public function pathlessUrls()
	{
		return [
			'host only' => ['https://example.test'],
			'unreadable' => ['http:///example.test'],
		];
	}

}
