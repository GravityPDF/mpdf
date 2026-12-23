<?php

namespace Mpdf;

use Mockery;
use Mpdf\Container\SimpleContainer;
use Mpdf\Exception\AssetFetchingException;
use Mpdf\File\LocalContentLoader;
use Mpdf\File\LocalContentLoaderInterface;
use Mpdf\File\StreamWrapperChecker;
use Mpdf\Http\ClientInterface;
use Mpdf\PsrHttpMessageShim\Response;
use Mpdf\Utils\Path;
use Psr\Http\Message\RequestInterface;
use Psr\Log\NullLogger;

/**
 * Paths are checked and fetched after they're resolved against the base path, URLs go through the HTTP client, and a
 * base path is only used if its stream wrapper is allowed
 */
class AssetPathResolutionTest extends \Yoast\PHPUnitPolyfills\TestCases\TestCase
{

	use PageStreams;

	/**
	 * A stream wrapper this test registers with PHP, which isn't in the whitelist
	 */
	const REGISTERED = 'mpdftest';

	/**
	 * A wrapper that serves the files in RecordingStreamWrapper::$files, as s3:// would
	 */
	const SERVING = 'mpdfserve';

	/**
	 * A stream wrapper this test registers with PHP, with a scheme longer than ten characters like compress.zlib's
	 */
	const LONG = 'mpdftest.longer';

	/**
	 * The URLs the HTTP client was asked for
	 *
	 * @var string[]
	 */
	private $requested = [];

	/**
	 * Replace http:// with a wrapper that records what's opened through it, and register the test wrappers
	 */
	protected function set_up()
	{
		parent::set_up();

		RecordingStreamWrapper::$opened = [];
		RecordingStreamWrapper::$files = [];
		stream_wrapper_unregister('http');
		stream_wrapper_register('http', RecordingStreamWrapper::class);
		stream_wrapper_register(self::REGISTERED, RecordingStreamWrapper::class);
		stream_wrapper_register(self::LONG, RecordingStreamWrapper::class);
		stream_wrapper_register(self::SERVING, RecordingStreamWrapper::class);
	}

	/**
	 * Restore PHP's http:// wrapper, remove the test wrappers, and check the mocks' expectations
	 */
	protected function tear_down()
	{
		stream_wrapper_unregister(self::REGISTERED);
		stream_wrapper_unregister(self::LONG);
		stream_wrapper_unregister(self::SERVING);
		stream_wrapper_restore('http');
		Mockery::close();

		parent::tear_down();
	}

	/**
	 * A relative image under a remote base path is fetched through the HTTP client
	 */
	public function testARelativeImageUnderARemoteBaseGoesThroughTheHttpClient()
	{
		$this->renderWithClient('<base href="http://assets.test/dir/page.html"><img src="image.jpg" width="20" height="20">');

		$this->assertSame(['http://assets.test/dir/image.jpg'], $this->requested);
		$this->assertSame([], RecordingStreamWrapper::$opened);
	}

	/**
	 * An image inside an SVG is fetched through the HTTP client
	 */
	public function testAnSvgImageGoesThroughTheHttpClient()
	{
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="100" height="100">'
			. '<image xlink:href="http://assets.test/inner.png" x="0" y="0" width="50" height="50" /></svg>';

		$this->renderWithClient('<img src="data:image/svg+xml;base64,' . base64_encode($svg) . '" width="40" height="40">');

		$this->assertSame(['http://assets.test/inner.png'], $this->requested);
		$this->assertSame([], RecordingStreamWrapper::$opened);
	}

	/**
	 * A URL goes to the HTTP client when there's no original source, whether that's given as '', false or null
	 *
	 * @dataProvider noOriginalSource
	 *
	 * @param string|false|null $originalSrc
	 */
	public function testAUrlWithoutAnOriginalSourceGoesThroughTheHttpClient($originalSrc)
	{
		$this->fetcher($this->mpdf())->fetchDataFromPath('http://assets.test/image.png', $originalSrc);

		$this->assertSame(['http://assets.test/image.png'], $this->requested);
		$this->assertSame([], RecordingStreamWrapper::$opened);
	}

	/**
	 * The ways a caller can say there's no original source
	 *
	 * @return array[]
	 */
	public function noOriginalSource()
	{
		return [
			'empty' => [''],
			'false' => [false],
			'null' => [null],
		];
	}

	/**
	 * A local file is still read from disk
	 */
	public function testALocalFileIsStillRead()
	{
		$file = tempnam(sys_get_temp_dir(), 'mpdf');
		file_put_contents($file, 'local content');

		try {
			$data = $this->fetcher($this->mpdf())->fetchDataFromPath($file, $file);
		} finally {
			unlink($file);
		}

		$this->assertSame('local content', $data);
		$this->assertSame([], $this->requested);
	}

	/**
	 * A file in a listed network share folder is read from disk using forward slashes, and never requested over HTTP
	 *
	 * @dataProvider listedShareFiles
	 *
	 * @param string $path
	 * @param string|null $originalSrc
	 */
	public function testAFileInAListedShareIsReadFromDisk($path, $originalSrc)
	{
		$mpdf = $this->mpdf(['allowedLocalPaths' => ['\\\\server\\share\\wp-content']]);
		$fetcher = Mockery::mock(AssetFetcher::class, [$mpdf, new LocalContentLoader(), $this->client(), new NullLogger()])->makePartial();
		$fetcher->shouldReceive('fetchLocalContent')->once()->with(str_replace('\\', '/', $path), $originalSrc)->andReturn('shared content');

		$this->assertSame('shared content', $fetcher->fetchDataFromPath($path, $originalSrc));
		$this->assertSame([], $this->requested);
	}

	/**
	 * Files in the listed share folder, written with backslashes, and with forward slashes as WordPress writes them
	 *
	 * @return array[]
	 */
	public function listedShareFiles()
	{
		return [
			'backslashes' => ['\\\\server\\share\\wp-content\\image.png', '\\\\server\\share\\wp-content\\image.png'],
			'forward slashes' => ['//server/share/wp-content/image.png', null],
		];
	}

	/**
	 * A file on a network share that isn't listed is refused: it's neither read from disk nor requested over HTTP
	 *
	 * @dataProvider unlistedShareFiles
	 *
	 * @param string $path
	 * @param string|null $originalSrc
	 */
	public function testAFileOnAnUnlistedShareIsRefused($path, $originalSrc)
	{
		$fetcher = $this->fetcher($this->mpdf(['allowedLocalPaths' => ['\\\\server\\share\\wp-content']]));

		try {
			$fetcher->fetchDataFromPath($path, $originalSrc);
			$this->fail('The file on an unlisted share was fetched');
		} catch (AssetFetchingException $e) {
			$this->assertStringContainsString('allowedLocalPaths', $e->getMessage());
		}

		$this->assertSame([], $this->requested);
	}

	/**
	 * Files on a share that isn't listed, written with backslashes and as a file:// URL
	 *
	 * @return array[]
	 */
	public function unlistedShareFiles()
	{
		return [
			'backslashes' => ['\\\\other\\share\\image.png', '\\\\other\\share\\image.png'],
			'through file://' => ['file:////other/share/image.png', null],
		];
	}

	/**
	 * A document's image or stylesheet on a listed share reaches the fetcher with forward slashes; one on any other
	 * share doesn't
	 *
	 * @dataProvider shareReferences
	 *
	 * @param string $html
	 * @param string $file
	 * @param bool $listed
	 */
	public function testADocumentReferenceToAListedShareReachesTheFetcher($html, $file, $listed)
	{
		$recorder = new RecordingAssetFetcher([]);
		$mpdf = $this->mpdf(['allowedLocalPaths' => ['\\\\server\\share\\wp-content']], new SimpleContainer(['assetFetcher' => $recorder]));

		$mpdf->WriteHTML(sprintf($html, $file));
		$this->output($mpdf);

		$this->assertSame($listed, in_array(str_replace('\\', '/', $file), $recorder->requested, true));
		$this->assertSame([], preg_grep('@^https?://(server|other)/@', $recorder->requested));
	}

	/**
	 * An image and a stylesheet, each on the listed share and on another share
	 *
	 * @return array[]
	 */
	public function shareReferences()
	{
		$img = '<img src="%s" width="20" height="20">';
		$link = '<link rel="stylesheet" href="%s"><p>Text</p>';

		return [
			'an <img> on the listed share' => [$img, '\\\\server\\share\\wp-content\\image.png', true],
			'an <img> on another share' => [$img, '\\\\other\\share\\image.png', false],
			'a <link> on the listed share' => [$link, '\\\\server\\share\\wp-content\\style.css', true],
			'a <link> on another share' => [$link, '\\\\other\\share\\style.css', false],
		];
	}

	/**
	 * With folders listed, a local file is only read from inside them; one outside is refused rather than fetched
	 */
	public function testALocalFileIsReadOnlyFromAnAllowedFolder()
	{
		$root = sys_get_temp_dir() . '/mpdf-local-' . uniqid();
		mkdir($root . '/allowed', 0777, true);
		file_put_contents($root . '/allowed/inside.txt', 'inside');
		file_put_contents($root . '/outside.txt', 'outside');

		try {
			$fetcher = $this->fetcher($this->mpdf(['allowedLocalPaths' => [$root . '/allowed']]));

			$this->assertSame('inside', $fetcher->fetchDataFromPath($root . '/allowed/inside.txt'));

			try {
				$fetcher->fetchDataFromPath($root . '/allowed/../outside.txt');
				$this->fail('The file outside the allowed folder was read');
			} catch (AssetFetchingException $e) {
				$this->assertStringContainsString('allowedLocalPaths', $e->getMessage());
			}

			$this->assertSame('outside', $this->fetcher($this->mpdf())->fetchDataFromPath($root . '/outside.txt'));
		} finally {
			unlink($root . '/allowed/inside.txt');
			unlink($root . '/outside.txt');
			rmdir($root . '/allowed');
			rmdir($root);
		}

		$this->assertSame([], $this->requested);
	}

	/**
	 * With folders listed, a missing local file comes back empty, so a caller can try another path
	 */
	public function testAMissingFileComesBackEmpty()
	{
		$fetcher = $this->fetcher($this->mpdf(['allowedLocalPaths' => [sys_get_temp_dir()]]));

		$this->assertSame('', $fetcher->fetchDataFromPath(sys_get_temp_dir() . '/mpdf-missing-' . uniqid() . '.png'));
		$this->assertSame([], $this->requested);
	}

	/**
	 * With folders listed, mPDF's own missing-image placeholder can still be read
	 */
	public function testThePlaceholderForAMissingImageCanBeRead()
	{
		$mpdf = $this->mpdf(['allowedLocalPaths' => [sys_get_temp_dir()]]);

		$this->assertSame(file_get_contents($mpdf->noImageFile), $this->fetcher($mpdf)->fetchDataFromPath($mpdf->noImageFile));
	}

	/**
	 * With folders listed, a data: URI can still be read
	 */
	public function testADataUriCanBeRead()
	{
		$fetcher = $this->fetcher($this->mpdf(['allowedLocalPaths' => [sys_get_temp_dir()]]));

		$this->assertSame('p { color: red }', $fetcher->fetchDataFromPath('data:text/css,p { color: red }'));
	}

	/**
	 * A path using a stream wrapper that isn't allowed is refused before it's resolved
	 */
	public function testAPathIsCheckedBeforeItIsResolved()
	{
		$mpdf = Mockery::mock(Mpdf::class);
		$mpdf->whitelistStreamWrappers = ['http', 'https'];
		$mpdf->allowedLocalPaths = null;
		$mpdf->shouldNotReceive('GetFullPath');

		$this->expectException(AssetFetchingException::class);

		(new StreamWrapperChecker($mpdf))->assertAllowed('compress.zlib://' . self::REGISTERED . '://host/image.jpg', null);
	}

	/**
	 * A base path on a network share is used only when `allowedLocalPaths` lists the share
	 */
	public function testABasePathOnAShareIsTakenOnlyWhenListed()
	{
		$any = $this->mpdf();
		$any->SetBasePath('https://assets.test/dir/');
		$any->SetBasePath('\\\\server\\share\\wp-content');

		$unlisted = $this->mpdf(['allowedLocalPaths' => ['\\\\other\\share']]);
		$unlisted->SetBasePath('https://assets.test/dir/');
		$unlisted->SetBasePath('\\\\server\\share\\wp-content');

		$listed = $this->mpdf(['allowedLocalPaths' => ['\\\\server\\share\\wp-content']]);
		$listed->SetBasePath('\\\\server\\share\\wp-content');

		$this->assertSame('https://assets.test/dir/', $any->basepath);
		$this->assertSame('https://assets.test/dir/', $unlisted->basepath);
		$this->assertSame('//server/share/wp-content/', $listed->basepath);
	}

	/**
	 * With `allowedLocalPaths` null, an image, stylesheet or attachment on a network share is neither read from disk
	 * nor requested over HTTP, whatever the base path
	 *
	 * @dataProvider basePaths
	 *
	 * @param string $basePath
	 */
	public function testNoShareIsFetchedWithNoFoldersListed($basePath)
	{
		$loaded = [];
		$loader = Mockery::mock(LocalContentLoaderInterface::class);
		$loader->shouldReceive('load')->andReturnUsing(function ($path) use (&$loaded) {
			$loaded[] = $path;

			return file_get_contents($path);
		});
		$logger = new TestLogger();
		$mpdf = $this->mpdf([], new SimpleContainer(['httpClient' => $this->client(), 'localContentLoader' => $loader]));
		$mpdf->setLogger($logger);
		$mpdf->SetBasePath($basePath);
		$mpdf->WriteHTML('<link rel="stylesheet" href="\\\\server\\share\\style.css"><img src="\\\\server\\share\\image.png" width="20" height="20">');
		$mpdf->Annotation('Note', 0, 0, 'Paperclip', '', '', 0, false, '', '\\\\server\\share\\notes.txt');
		$this->output($mpdf);

		// An image that can't be drawn loads mPDF's missing-image placeholder, which isn't on the share
		$this->assertSame([], array_values(array_diff(array_map('realpath', $loaded), [realpath($mpdf->noImageFile)])));
		$this->assertSame([], $this->requested);
		$this->assertTrue($logger->hasRecordThatContains('is on a network share not listed in "allowedLocalPaths"', 'warning'));
	}

	/**
	 * Base paths: the default, a URL on another host, and a folder on disk
	 *
	 * @return string[][]
	 */
	public function basePaths()
	{
		return [
			'the default' => [''],
			'a URL on another host' => ['https://assets.test/dir/'],
			'a folder on disk' => [__DIR__],
		];
	}

	/**
	 * Under a base path on a listed share, an asset that leaves the listed folder is refused and never requested over
	 * HTTP
	 *
	 * @dataProvider srcsLeavingAListedShare
	 *
	 * @param string $src
	 * @param string $basePath
	 */
	public function testAnAssetLeavingAListedShareIsRefused($src, $basePath)
	{
		$mpdf = $this->mpdf(['allowedLocalPaths' => ['\\\\server\\share\\wp-content']]);
		$mpdf->SetBasePath($basePath);

		try {
			$this->fetcher($mpdf)->fetchDataFromPath($src);
			$this->fail('The asset outside the listed share came back without an error');
		} catch (AssetFetchingException $e) {
			$this->assertStringContainsString('not listed in "allowedLocalPaths"', $e->getMessage());
			$this->assertSame([], $this->requested);
		}
	}

	/**
	 * Sources that leave //server/share/wp-content/, under the folder written with and without a trailing backslash
	 *
	 * @return string[][]
	 */
	public function srcsLeavingAListedShare()
	{
		$cases = [];

		foreach (['' => '\\\\server\\share\\wp-content', ', with a trailing backslash' => '\\\\server\\share\\wp-content\\'] as $label => $basePath) {
			$cases['from the root of the share' . $label] = ['/logo.png', $basePath];
			$cases['up one folder' . $label] = ['../logo.png', $basePath];
			$cases['holding ..' . $label] = ['a/../logo.png', $basePath];
		}

		return $cases;
	}

	/**
	 * A base path ends in a single slash, whichever slash it was written with
	 *
	 * @dataProvider basePathsWithTrailingSlashes
	 *
	 * @param string $basePath
	 * @param string $expected
	 */
	public function testABasePathEndsInOneSlash($basePath, $expected)
	{
		$mpdf = $this->mpdf(['allowedLocalPaths' => ['\\\\server\\share']]);
		$mpdf->SetBasePath($basePath);

		$this->assertSame($expected, $mpdf->basepath);
	}

	/**
	 * Base paths, and the base path each becomes
	 *
	 * @return string[][]
	 */
	public function basePathsWithTrailingSlashes()
	{
		return [
			'a drive folder ending in a backslash' => ['C:\\dir\\', 'C:/dir/'],
			'a drive folder' => ['C:\\dir', 'C:/dir/'],
			'a drive root' => ['C:\\', 'C:/'],
			'a drive root with a forward slash' => ['C:/', 'C:/'],
			'the root' => ['/', '/'],
			'a share folder ending in a backslash' => ['\\\\server\\share\\site\\', '//server/share/site/'],
			'a share folder' => ['\\\\server\\share\\site', '//server/share/site/'],
			'a folder ending in a slash' => ['/var/www/', '/var/www/'],
			'a URL ending in a slash' => ['https://assets.test/dir/', 'https://assets.test/dir/'],
		];
	}

	/**
	 * With `allowedLocalPaths` null and a local base path, an image on a network share is refused rather than read from
	 * disk or fetched as a URL
	 */
	public function testAShareImageUnderALocalBasePathIsRefusedWithNoFoldersListed()
	{
		$mpdf = $this->mpdf();
		$mpdf->basepathIsLocal = true;
		$loader = Mockery::mock(LocalContentLoaderInterface::class);
		$loader->shouldNotReceive('load');
		$fetcher = new AssetFetcher($mpdf, $loader, $this->client(), new NullLogger());

		$this->assertFalse($fetcher->isPathLocal('\\\\server\\share\\image.png'));

		try {
			$fetcher->fetchDataFromPath('\\\\server\\share\\image.png', '\\\\server\\share\\image.png');
			$this->fail('The share that is not listed came back without an error');
		} catch (AssetFetchingException $e) {
			$this->assertStringContainsString('not listed in "allowedLocalPaths"', $e->getMessage());
			$this->assertSame([], $this->requested);
		}
	}

	/**
	 * With folders listed, the file that's read is the resolved path that was checked, not the path as written
	 */
	public function testTheFileReadIsTheOneChecked()
	{
		$root = sys_get_temp_dir() . '/mpdf-read-' . uniqid();
		mkdir($root . '/allowed/sub', 0777, true);
		file_put_contents($root . '/allowed/inside.txt', 'inside');

		try {
			$loader = Mockery::mock(LocalContentLoaderInterface::class);
			$loader->shouldReceive('load')->once()->with(realpath($root . '/allowed/inside.txt'))->andReturn('inside');
			$fetcher = new AssetFetcher($this->mpdf(['allowedLocalPaths' => [$root . '/allowed']]), $loader, $this->client(), new NullLogger());

			$this->assertSame('inside', $fetcher->fetchDataFromPath($root . '/allowed/sub/../inside.txt'));
		} finally {
			unlink($root . '/allowed/inside.txt');
			rmdir($root . '/allowed/sub');
			rmdir($root . '/allowed');
			rmdir($root);
		}
	}

	/**
	 * With folders listed, a file outside them is refused even when only its percent-decoded name exists
	 */
	public function testAFileOutsideTheFoldersIsRefusedUnderItsDecodedName()
	{
		$root = sys_get_temp_dir() . '/mpdf-decoded-' . uniqid();
		mkdir($root . '/allowed', 0777, true);
		file_put_contents($root . '/outside file.txt', 'outside');

		try {
			$this->fetcher($this->mpdf(['allowedLocalPaths' => [$root . '/allowed']]))->fetchDataFromPath($root . '/outside%20file.txt');
			$this->fail('The file outside the allowed folder came back without an error');
		} catch (AssetFetchingException $e) {
			$this->assertStringContainsString('outside file.txt', $e->getMessage());
		} finally {
			unlink($root . '/outside file.txt');
			rmdir($root . '/allowed');
			rmdir($root);
		}
	}

	/**
	 * A stylesheet on a listed share can find the images and stylesheets it refers to in its own folder
	 */
	public function testAStylesheetOnAListedShareFindsWhatItNames()
	{
		// v6 follows only @import url(...), and drops a rule that comes after one, so the rule comes first
		$recorder = new RecordingAssetFetcher([
			'//server/share/wp-content/css/a.css' => 'p { background: url(image.png); } @import url(b.css);',
		]);
		$mpdf = $this->mpdf(['allowedLocalPaths' => ['\\\\server\\share\\wp-content']], new SimpleContainer(['assetFetcher' => $recorder]));

		$mpdf->WriteHTML('<link rel="stylesheet" href="\\\\server\\share\\wp-content\\css\\a.css"><p>Text</p>');
		$this->output($mpdf);

		$this->assertContains('//server/share/wp-content/css/b.css', $recorder->requested);
		$this->assertContains('//server/share/wp-content/css/image.png', $recorder->requested);
	}

	/**
	 * With a local base path, an original source outside the allowed folders isn't read: the resolved URL is fetched
	 * instead, and a warning says why the file on disk was passed over
	 */
	public function testAnOriginalSourceOutsideTheFoldersIsPassedOver()
	{
		$root = sys_get_temp_dir() . '/mpdf-original-' . uniqid();
		mkdir($root . '/allowed', 0777, true);
		file_put_contents($root . '/outside.txt', 'outside');

		try {
			$mpdf = $this->mpdf(['allowedLocalPaths' => [$root . '/allowed']]);
			$mpdf->basepathIsLocal = true;

			$logger = new TestLogger();

			$this->assertSame('', $this->fetcher($mpdf, $logger)->fetchDataFromPath('https://assets.test/outside.txt', $root . '/outside.txt'));
			$this->assertSame(['https://assets.test/outside.txt'], $this->requested);
			$this->assertPassedOverWithAWarning($logger);
		} finally {
			unlink($root . '/outside.txt');
			rmdir($root . '/allowed');
			rmdir($root);
		}
	}

	/**
	 * On systems other than Windows, an original source on a listed share that's a symbolic link to a file outside it
	 * isn't read, as it wouldn't be in a local folder
	 */
	public function testAnOriginalSourceLinkedOutOfAShareIsPassedOverOffWindows()
	{
		if (DIRECTORY_SEPARATOR === '\\') {
			$this->markTestSkipped('On Windows a share path is compared as written');
		}

		$root = sys_get_temp_dir() . '/mpdf-share-link-' . uniqid();
		mkdir($root . '/share', 0777, true);
		file_put_contents($root . '/outside.txt', 'outside');

		if (!@symlink($root . '/outside.txt', $root . '/share/link.txt')) {
			unlink($root . '/outside.txt');
			rmdir($root . '/share');
			rmdir($root);
			$this->markTestSkipped('Symbolic links cannot be made here');
		}

		try {
			$mpdf = $this->mpdf(['allowedLocalPaths' => ['/' . $root . '/share']]);
			$mpdf->basepathIsLocal = true;

			$logger = new TestLogger();

			$this->assertSame('', $this->fetcher($mpdf, $logger)->fetchDataFromPath('https://assets.test/link.txt', '/' . $root . '/share/link.txt'));
			$this->assertSame(['https://assets.test/link.txt'], $this->requested);
			$this->assertPassedOverWithAWarning($logger);
		} finally {
			unlink($root . '/share/link.txt');
			unlink($root . '/outside.txt');
			rmdir($root . '/share');
			rmdir($root);
		}
	}

	/**
	 * A file missing from a listed share comes back empty and is never requested over HTTP
	 */
	public function testAFileMissingFromAListedShareIsNotFetched()
	{
		$mpdf = $this->mpdf(['allowedLocalPaths' => ['\\\\server\\share\\wp-content']]);
		$fetcher = Mockery::mock(AssetFetcher::class, [$mpdf, new LocalContentLoader(), $this->client(), new NullLogger()])->makePartial();
		$fetcher->shouldReceive('fetchLocalContent')->andReturn('');

		$this->assertSame('', $fetcher->fetchDataFromPath('\\\\server\\share\\wp-content\\missing.png'));
		$this->assertSame([], $this->requested);
	}

	/**
	 * With a local base path, a relative original source isn't looked up in PHP's working directory, so a file with the
	 * same name there doesn't stop the asset being fetched
	 */
	public function testARelativeOriginalSourceIsNotLookedForWherePhpRuns()
	{
		$root = sys_get_temp_dir() . '/mpdf-cwd-' . uniqid();
		mkdir($root . '/allowed', 0777, true);
		file_put_contents($root . '/style.css', 'p {}');
		$cwd = getcwd();
		chdir($root);

		try {
			$mpdf = $this->mpdf(['allowedLocalPaths' => [$root . '/allowed']]);
			$mpdf->basepathIsLocal = true;

			$this->assertSame('', $this->fetcher($mpdf)->fetchDataFromPath('https://assets.test/style.css', 'style.css'));
			$this->assertSame(['https://assets.test/style.css'], $this->requested);
		} finally {
			chdir($cwd);
			unlink($root . '/style.css');
			rmdir($root . '/allowed');
			rmdir($root);
		}
	}

	/**
	 * A local file containing just "0" is returned as it is
	 */
	public function testAFileHoldingZeroIsRead()
	{
		$root = sys_get_temp_dir() . '/mpdf-zero-' . uniqid();
		mkdir($root);
		file_put_contents($root . '/zero.txt', '0');

		try {
			$this->assertSame('0', $this->fetcher($this->mpdf(['allowedLocalPaths' => [$root]]))->fetchDataFromPath($root . '/zero.txt'));
		} finally {
			unlink($root . '/zero.txt');
			rmdir($root);
		}
	}

	/**
	 * A path holding a null byte, once percent-decoded or as an image's original source percent-decoded from %00,
	 * comes back empty rather than stopping the document
	 *
	 * @dataProvider allowedLocalPathsSettings
	 *
	 * @param string[]|null $allowedLocalPaths
	 */
	public function testAPathWithANullByteComesBackEmpty($allowedLocalPaths)
	{
		$fetcher = $this->fetcher($this->mpdf(['allowedLocalPaths' => $allowedLocalPaths]));

		$this->assertSame('', $fetcher->fetchDataFromPath(__DIR__ . '/missing%00.png', __DIR__ . "/missing\0.png"));
		$this->assertSame('', $fetcher->fetchDataFromPath(__DIR__ . '/missing%00.png'));
		$this->assertFalse(Path::isAllowedLocal(__FILE__ . "\0.png", $allowedLocalPaths));
		$this->assertSame([], $this->requested);
	}

	/**
	 * No folders listed, and a folder listed
	 *
	 * @return array[]
	 */
	public function allowedLocalPathsSettings()
	{
		return [
			'no folders listed' => [null],
			'a folder listed' => [[__DIR__]],
		];
	}

	/**
	 * With a local base path, an absolute original source outside the allowed folders is passed over, whether it's a
	 * plain path or a file:// URL. On Windows the plain path also starts with a drive letter
	 *
	 * @dataProvider absoluteForms
	 *
	 * @param string $prefix
	 */
	public function testAnAbsoluteOriginalSourceOutsideTheFoldersIsPassedOver($prefix)
	{
		$root = sys_get_temp_dir() . '/mpdf-absolute-' . uniqid();
		mkdir($root . '/allowed', 0777, true);
		file_put_contents($root . '/outside.txt', 'outside');

		try {
			$mpdf = $this->mpdf(['allowedLocalPaths' => [$root . '/allowed']]);
			$mpdf->basepathIsLocal = true;

			$logger = new TestLogger();

			$this->assertSame('', $this->fetcher($mpdf, $logger)->fetchDataFromPath('https://assets.test/outside.txt', $prefix . str_replace('\\', '/', $root) . '/outside.txt'));
			$this->assertSame(['https://assets.test/outside.txt'], $this->requested);
			$this->assertPassedOverWithAWarning($logger);
		} finally {
			unlink($root . '/outside.txt');
			rmdir($root . '/allowed');
			rmdir($root);
		}
	}

	/**
	 * What goes in front of an absolute path: nothing, or file:// (with the slash a drive letter needs on Windows)
	 *
	 * @return string[][]
	 */
	public function absoluteForms()
	{
		return [
			'a plain path' => [''],
			'a file:// URL' => [DIRECTORY_SEPARATOR === '\\' ? 'file:///' : 'file://'],
		];
	}

	/**
	 * With a local base path and folders listed, an original source inside them is read from disk
	 */
	public function testAnOriginalSourceInsideTheFoldersIsRead()
	{
		$root = sys_get_temp_dir() . '/mpdf-original-inside-' . uniqid();
		mkdir($root . '/allowed', 0777, true);
		file_put_contents($root . '/allowed/inside.txt', 'inside');

		try {
			$mpdf = $this->mpdf(['allowedLocalPaths' => [$root . '/allowed']]);
			$mpdf->basepathIsLocal = true;

			$this->assertSame('inside', $this->fetcher($mpdf)->fetchDataFromPath('https://assets.test/inside.txt', $root . '/allowed/inside.txt'));
			$this->assertSame([], $this->requested);
		} finally {
			unlink($root . '/allowed/inside.txt');
			rmdir($root . '/allowed');
			rmdir($root);
		}
	}

	/**
	 * With folders listed, a file inside them is read under its percent-decoded name
	 */
	public function testAFileInsideTheFoldersIsReadUnderItsDecodedName()
	{
		$root = sys_get_temp_dir() . '/mpdf-decoded-inside-' . uniqid();
		mkdir($root);
		file_put_contents($root . '/my file.txt', 'inside');

		try {
			$this->assertSame('inside', $this->fetcher($this->mpdf(['allowedLocalPaths' => [$root]]))->fetchDataFromPath($root . '/my%20file.txt'));
		} finally {
			unlink($root . '/my file.txt');
			rmdir($root);
		}
	}

	/**
	 * With no folders listed nothing is outside them, so on systems other than Windows an original source that's a
	 * share path, and so a local folder there, is passed over without a warning; the resolved URL is fetched
	 */
	public function testNothingIsOutsideTheFoldersWithNoneListed()
	{
		if (DIRECTORY_SEPARATOR === '\\') {
			$this->markTestSkipped('On Windows a share path is never resolved on disk');
		}

		$file = tempnam(sys_get_temp_dir(), 'mpdf');

		try {
			$mpdf = $this->mpdf();
			$mpdf->basepathIsLocal = true;

			$logger = new TestLogger();

			$this->assertSame('', $this->fetcher($mpdf, $logger)->fetchDataFromPath('https://assets.test/file.txt', '/' . $file));
			$this->assertSame(['https://assets.test/file.txt'], $this->requested);
			$this->assertFalse($logger->hasRecords('warning'));
		} finally {
			unlink($file);
		}
	}

	/**
	 * With folders listed, a document's image or stylesheet is read only from inside them
	 *
	 * @dataProvider documentAssets
	 *
	 * @param string $html With %s standing for the asset's path
	 * @param string $file The asset's name
	 * @param bool $inside Whether it's in the allowed folder
	 */
	public function testADocumentAssetIsReadOnlyFromInsideTheFolders($html, $file, $inside)
	{
		$root = sys_get_temp_dir() . '/mpdf-document-' . uniqid();
		mkdir($root . '/allowed', 0777, true);
		$path = $root . ($inside ? '/allowed/' : '/') . $file;
		file_put_contents($path, 'p { color: #000; }');
		$loaded = [];

		try {
			$loader = Mockery::mock(LocalContentLoaderInterface::class);
			$loader->shouldReceive('load')->andReturnUsing(function ($file) use (&$loaded) {
				$loaded[] = $file;

				return 'p { color: #000; }';
			});
			$mpdf = $this->mpdf(['allowedLocalPaths' => [$root . '/allowed']], new SimpleContainer(['localContentLoader' => $loader]));

			$mpdf->WriteHTML(sprintf($html, str_replace('\\', '/', $path)));
			$this->output($mpdf);

			// An image that can't be drawn loads mPDF's missing-image placeholder, which isn't the asset
			$this->assertSame($inside ? [realpath($path)] : [], array_values(array_diff($loaded, [realpath($mpdf->noImageFile)])));
			$this->assertSame([], $this->requested);
		} finally {
			unlink($path);
			rmdir($root . '/allowed');
			rmdir($root);
		}
	}

	/**
	 * An image and a stylesheet, each inside the allowed folder and outside it
	 *
	 * @return array[]
	 */
	public function documentAssets()
	{
		$img = '<img src="%s" width="20" height="20">';
		$link = '<link rel="stylesheet" href="%s"><p>Text</p>';

		return [
			'an <img> inside' => [$img, 'image.png', true],
			'an <img> outside' => [$img, 'image.png', false],
			'a <link> inside' => [$link, 'style.css', true],
			'a <link> outside' => [$link, 'style.css', false],
		];
	}

	/**
	 * A refused base path logs a warning that names it and says why
	 *
	 * @dataProvider refusedBasePaths
	 *
	 * @param string $base
	 * @param array $config
	 * @param string $reason
	 */
	public function testARefusedBasePathIsLoggedWithTheReason($base, array $config, $reason)
	{
		$logger = new TestLogger();
		$mpdf = $this->mpdf($config);
		$mpdf->setLogger($logger);

		$mpdf->SetBasePath($base);

		$this->assertTrue($logger->hasRecordThatPasses(function ($record) use ($base, $reason) {
			return strpos($record['message'], 'Base path "' . $base . '" was ignored') === 0
				&& strpos($record['message'], $reason) !== false;
		}, 'warning'));
	}

	/**
	 * Base paths that are refused, the settings that refuse them, and the reason given
	 *
	 * @return array[]
	 */
	public function refusedBasePaths()
	{
		return [
			'a stream wrapper not allowed' => [self::REGISTERED . '://host/dir/', [], 'invalid stream'],
			'a share not listed' => ['\\\\other\\share\\dir', ['allowedLocalPaths' => ['\\\\server\\share']], 'network share not listed in "allowedLocalPaths"'],
			'a share with no folders listed' => ['\\\\server\\share\\dir', [], 'network share not listed in "allowedLocalPaths"'],
		];
	}

	/**
	 * A wrapper that's never allowed stays refused, whatever case it's written in within `whitelistStreamWrappers`
	 */
	public function testAWrapperNeverAllowedIsRefusedInAnyCase()
	{
		$mpdf = $this->mpdf(['whitelistStreamWrappers' => ['http', 'https', 'PHAR']]);

		$this->assertTrue((new StreamWrapperChecker($mpdf))->hasBlacklistedStreamWrapper('phar:///tmp/archive.phar/image.jpg'));
	}

	/**
	 * A document's URLs with a scheme longer than ten characters are left as they are when resolved
	 */
	public function testAUrlWithALongSchemeIsKeptAsWritten()
	{
		$mpdf = $this->mpdf();
		$mpdf->WriteHTML(
			'<img src="' . self::LONG . '://host/image.jpg" width="20" height="20">'
			. '<a href="' . self::LONG . '://host/page">link</a>'
			. '<div style="background: url(' . self::LONG . '://host/back.jpg)">text</div>'
		);
		$this->output($mpdf);

		$this->assertSame([], RecordingStreamWrapper::$opened);
	}

	/**
	 * When a path starts with more than one stream wrapper, each of them is checked
	 *
	 * @dataProvider wrapperChains
	 *
	 * @param string $path
	 * @param bool $refused
	 */
	public function testEachWrapperInAChainIsChecked($path, $refused)
	{
		$mpdf = $this->mpdf(['whitelistStreamWrappers' => ['http', 'https', 'file', 'compress.zlib', 'phar']]);

		$this->assertSame($refused, (new StreamWrapperChecker($mpdf))->hasBlacklistedStreamWrapper($path));
	}

	/**
	 * Paths that start with more than one stream wrapper, and whether each is refused
	 *
	 * @return mixed[][]
	 */
	public function wrapperChains()
	{
		return [
			'an allowed wrapper, then one never allowed' => ['compress.zlib://phar:///tmp/archive.phar/image.jpg', true],
			'upper case' => ['COMPRESS.ZLIB://PHAR:///tmp/archive.phar/image.jpg', true],
			'an allowed wrapper, then one not allowed' => ['compress.zlib://' . self::REGISTERED . '://host/x', true],
			'an allowed wrapper, then a file' => ['compress.zlib:///tmp/image.jpg.gz', false],
			'a URL in a query string' => ['https://assets.test/image?from=phar://x', false],
			'a scheme with no wrapper, then one never allowed' => ['mpdfunknown://phar:///tmp/archive.phar/image.jpg', true],
		];
	}

	/**
	 * A protocol-relative URL is still fetched through the HTTP client
	 */
	public function testAProtocolRelativeUrlGoesThroughTheHttpClient()
	{
		$this->renderWithClient('<img src="//assets.test/image.jpg" width="20" height="20">');

		$this->assertSame(['http://assets.test/image.jpg'], $this->requested);
		$this->assertSame([], RecordingStreamWrapper::$opened);
	}

	/**
	 * An asset under a base path through an allowed wrapper other than http, such as s3://, is opened through that
	 * wrapper rather than requested from the HTTP client: an image, which has an original source, and a stylesheet,
	 * which doesn't
	 *
	 * @dataProvider originalSources
	 *
	 * @param string|null $originalSrc
	 */
	public function testAnAssetThroughAnAllowedWrapperIsOpenedThroughIt($originalSrc)
	{
		RecordingStreamWrapper::$files[self::SERVING . '://bucket/site/logo.png'] = 'served';
		$mpdf = $this->mpdf(['whitelistStreamWrappers' => ['http', 'https', 'file', self::SERVING]]);
		$mpdf->basepath = self::SERVING . '://bucket/site/';
		$fetcher = $this->fetcher($mpdf);

		$this->assertSame('served', $fetcher->fetchDataFromPath('logo.png', $originalSrc));
		$this->assertSame('', $fetcher->fetchDataFromPath('missing.png', $originalSrc === null ? null : 'missing.png'));
		$this->assertContains(self::SERVING . '://bucket/site/missing.png', RecordingStreamWrapper::$opened);
		$this->assertSame([], $this->requested);
	}

	/**
	 * An image's original source, and a stylesheet's lack of one
	 *
	 * @return array[]
	 */
	public function originalSources()
	{
		return [
			'an image' => ['logo.png'],
			'a stylesheet' => [null],
		];
	}

	/**
	 * An empty string or array in `allowedLocalPaths` allows no local file
	 *
	 * @dataProvider noFolders
	 *
	 * @param string|array $allowed
	 */
	public function testNoFoldersAllowNoLocalFile($allowed)
	{
		$mpdf = $this->mpdf(['allowedLocalPaths' => $allowed]);

		$this->assertFalse(Path::fileToRead(__FILE__, $allowed));

		$this->expectException(AssetFetchingException::class);
		$this->expectExceptionMessage('is outside "allowedLocalPaths"');

		$this->fetcher($mpdf)->fetchDataFromPath(__FILE__);
	}

	/**
	 * The ways of listing no folders
	 *
	 * @return array[]
	 */
	public function noFolders()
	{
		return [
			'an empty string' => [''],
			'an empty array' => [[]],
		];
	}

	/**
	 * A relative path is checked after it's resolved against the base path
	 */
	public function testARelativePathIsCheckedAsTheBasePathResolvesIt()
	{
		$mpdf = $this->mpdf();
		$mpdf->basepath = self::REGISTERED . '://host/dir/';

		$this->expectException(AssetFetchingException::class);
		$this->expectExceptionMessage('invalid stream');

		(new CheckedAssetFetcher(new RecordingAssetFetcher([]), new StreamWrapperChecker($mpdf)))->fetchDataFromPath('image.jpg', 'image.jpg');
	}

	/**
	 * mPDF's own fetcher also checks it, when it's used without the CheckedAssetFetcher wrapper
	 */
	public function testAssetFetcherChecksARelativePathAsTheBasePathResolvesIt()
	{
		$mpdf = $this->mpdf();
		$mpdf->basepath = self::REGISTERED . '://host/dir/';

		$this->expectException(AssetFetchingException::class);

		$this->fetcher($mpdf)->fetchDataFromPath('image.jpg', 'image.jpg');
	}

	/**
	 * A base path using a stream wrapper that isn't allowed is ignored, and the previous base path is kept
	 */
	public function testABasePathThroughAWrapperThatIsNotAllowedIsIgnored()
	{
		$mpdf = $this->mpdf();
		$mpdf->SetBasePath('https://assets.test/dir/');

		$mpdf->SetBasePath(self::REGISTERED . '://host/dir/');

		$this->assertSame('https://assets.test/dir/', $mpdf->basepath);
	}

	/**
	 * A base path that's a URL with an allowed wrapper, or a folder on disk, is still used
	 *
	 * @dataProvider acceptedBasePaths
	 *
	 * @param string $base
	 * @param string $expected
	 */
	public function testAnAllowedBasePathIsTaken($base, $expected)
	{
		$mpdf = $this->mpdf();

		$mpdf->SetBasePath($base);

		$this->assertSame($expected, $mpdf->basepath);
	}

	/**
	 * Base paths that stay allowed, and what each is stored as
	 *
	 * @return string[][]
	 */
	public function acceptedBasePaths()
	{
		return [
			'https' => ['https://assets.test/dir/page.html', 'https://assets.test/dir/'],
			'a folder' => ['/var/www/assets/', '/var/www/assets/'],
			'file' => ['file:///var/www/assets/', 'file:///var/www/assets/'],
		];
	}

	/**
	 * A <base> tag using a stream wrapper that isn't allowed is ignored, so a relative image resolves against the
	 * previous base path
	 */
	public function testABaseTagThroughAWrapperThatIsNotAllowedIsIgnored()
	{
		$recorder = new RecordingAssetFetcher([]);
		$mpdf = $this->mpdf([], new SimpleContainer(['assetFetcher' => $recorder]));
		$mpdf->SetBasePath('https://assets.test/dir/');

		$mpdf->WriteHTML('<base href="' . self::REGISTERED . '://host/dir/"><img src="image.jpg" width="20" height="20">');
		$this->output($mpdf);

		$this->assertSame('https://assets.test/dir/image.jpg', $recorder->requested[0]);
	}

	/**
	 * Render the HTML with an HTTP client that records each request and returns nothing
	 *
	 * @param string $html
	 */
	private function renderWithClient($html)
	{
		$mpdf = $this->mpdf([], new SimpleContainer(['httpClient' => $this->client()]));
		$mpdf->WriteHTML($html);
		$this->output($mpdf);
	}

	/**
	 * mPDF's own fetcher, which reads from disk and sends everything else to the recording HTTP client
	 *
	 * @param \Mpdf\Mpdf $mpdf
	 * @param \Psr\Log\LoggerInterface|null $logger
	 *
	 * @return \Mpdf\AssetFetcher
	 */
	private function fetcher(Mpdf $mpdf, $logger = null)
	{
		return new AssetFetcher($mpdf, new LocalContentLoader(), $this->client(), $logger ?: new NullLogger());
	}

	/**
	 * Asserts the fetcher logged that a file on disk was passed over for being outside `allowedLocalPaths`
	 *
	 * @param \Mpdf\TestLogger $logger
	 */
	private function assertPassedOverWithAWarning(TestLogger $logger)
	{
		$this->assertTrue($logger->hasRecordThatContains('is outside "allowedLocalPaths", so it was not read from disk', 'warning'));
	}

	/**
	 * An HTTP client that records each URL and answers 404
	 *
	 * @return \Mpdf\Http\ClientInterface
	 */
	private function client()
	{
		$http = Mockery::mock(ClientInterface::class);
		$http->shouldReceive('sendRequest')->andReturnUsing(function (RequestInterface $request) {
			$this->requested[] = (string) $request->getUri();

			return new Response(404);
		});

		return $http;
	}

}
