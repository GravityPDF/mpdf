<?php

namespace Mpdf;

/**
 * A pass-through stream wrapper answering each read with at most 8192 bytes,
 * as PHP does for userspace and compressed streams (phar://, stream-wrapping test tools).
 */
class ChunkedReadStreamWrapper
{

	const PROTOCOL = 'mpdfchunked';

	/**
	 * @var resource|null
	 */
	public $context;

	/**
	 * @var resource
	 */
	private $handle;

	/**
	 * @var bool
	 */
	private static $registered = false;

	/**
	 * Register the wrapper once per process
	 */
	public static function register()
	{
		if (!self::$registered) {
			stream_wrapper_register(self::PROTOCOL, __CLASS__);
			self::$registered = true;
		}
	}

	/**
	 * The URL that opens a local file through this wrapper
	 *
	 * @param string $path
	 *
	 * @return string
	 */
	public static function url($path)
	{
		return self::PROTOCOL . '://' . $path;
	}

	/**
	 * The local file a wrapper URL points at
	 *
	 * @param string $url
	 *
	 * @return string
	 */
	private static function path($url)
	{
		return substr($url, strlen(self::PROTOCOL . '://'));
	}

	/**
	 * Open the local file behind the URL
	 *
	 * @param string $path
	 * @param string $mode
	 * @param int $options
	 * @param string|null $openedPath
	 *
	 * @return bool
	 */
	public function stream_open($path, $mode, $options, &$openedPath)
	{
		$this->handle = fopen(self::path($path), $mode);

		return $this->handle !== false;
	}

	/**
	 * Read no more than 8192 bytes, however many were asked for
	 *
	 * @param int $count
	 *
	 * @return string|false
	 */
	public function stream_read($count)
	{
		return fread($this->handle, min($count, 8192));
	}

	/**
	 * Whether the local file is at its end
	 *
	 * @return bool
	 */
	public function stream_eof()
	{
		return feof($this->handle);
	}

	/**
	 * Move within the local file
	 *
	 * @param int $offset
	 * @param int $whence
	 *
	 * @return bool
	 */
	public function stream_seek($offset, $whence = SEEK_SET)
	{
		return fseek($this->handle, $offset, $whence) === 0;
	}

	/**
	 * The position in the local file
	 *
	 * @return int|false
	 */
	public function stream_tell()
	{
		return ftell($this->handle);
	}

	/**
	 * The open local file's stat
	 *
	 * @return array|false
	 */
	public function stream_stat()
	{
		return fstat($this->handle);
	}

	/**
	 * The local file's stat, or false when it is missing
	 *
	 * @param string $path
	 * @param int $flags
	 *
	 * @return array|false
	 */
	public function url_stat($path, $flags)
	{
		$file = self::path($path);

		return file_exists($file) ? stat($file) : false;
	}

	/**
	 * Close the local file
	 */
	public function stream_close()
	{
		fclose($this->handle);
	}

}
