<?php

namespace Mpdf;

/**
 * A stand-in stream wrapper that records each path it's asked to open, and opens only the files in $files
 */
class RecordingStreamWrapper
{

	/**
	 * The files that open, by path. None unless a test adds them
	 *
	 * @var string[]
	 */
	public static $files = [];

	/**
	 * The paths opened, in order
	 *
	 * @var string[]
	 */
	public static $opened = [];

	/**
	 * PHP sets this on every wrapper instance
	 *
	 * @var resource|null
	 */
	public $context;

	/**
	 * The content of the open file
	 *
	 * @var string
	 */
	private $content = '';

	/**
	 * How far the open file has been read
	 *
	 * @var int
	 */
	private $position = 0;

	/**
	 * Records the path and opens it if it's one of the files given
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
		self::$opened[] = $path;

		if (!isset(self::$files[$path])) {
			return false;
		}

		$this->content = self::$files[$path];
		$this->position = 0;

		return true;
	}

	/**
	 * Reads the next part of the open file
	 *
	 * @param int $count
	 *
	 * @return string
	 */
	public function stream_read($count)
	{
		$part = (string) substr($this->content, $this->position, $count);
		$this->position += strlen($part);

		return $part;
	}

	/**
	 * Whether the whole file has been read
	 *
	 * @return bool
	 */
	public function stream_eof()
	{
		return $this->position >= strlen($this->content);
	}

	/**
	 * The open file's size, which file_get_contents() asks for
	 *
	 * @return array
	 */
	public function stream_stat()
	{
		return ['size' => strlen($this->content)];
	}

	/**
	 * Records the path and reports that nothing exists there
	 *
	 * @param string $path
	 * @param int $flags
	 *
	 * @return false
	 */
	public function url_stat($path, $flags)
	{
		self::$opened[] = $path;

		return false;
	}

}
