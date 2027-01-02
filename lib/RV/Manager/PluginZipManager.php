<?php

/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+
*/

declare(strict_types=1);

namespace RV\Manager;

/**
 * Reads and writes the zip files of the plugins.
 *
 * @phpstan-type Entry array{index: int, filename: string, folder: bool, mtime: int, status: string}
 */
final readonly class PluginZipManager
{
    public const STATUS_OK = 'ok';
    /** The folder was already there */
    public const STATUS_ALREADY_A_DIRECTORY = 'already_a_directory';
    /** The entry would be extracted outside of the target folder */
    public const STATUS_ILLEGAL_PATH = 'illegal_path';
    public const STATUS_PATH_CREATION_FAIL = 'path_creation_fail';
    public const STATUS_READ_ERROR = 'read_error';
    public const STATUS_WRITE_ERROR = 'write_error';
    /** The existing file is newer than the one in the zip file */
    public const STATUS_NEWER_EXIST = 'newer_exist';

    /**
     * @param int $mode The permissions of the extracted files and folders,
     *                  whatever the umask is
     */
    public function __construct(private int $mode = 0777)
    {
    }

    /**
     * The entries of a zip file.
     *
     * @return list<Entry>
     *
     * @throws \RuntimeException if the file can't be read
     */
    public function list(string $zipFile): array
    {
        $zip = $this->open($zipFile);

        try {
            return $this->getEntries($zip);
        } finally {
            $zip->close();
        }
    }

    /**
     * Extracts a zip file, or only some of its entries. An entry that can't be
     * extracted doesn't stop the others: see their status.
     *
     * @param bool $overwrite Whether to also replace files that are newer
     * @param list<int>|null $indexes
     *
     * @return list<Entry> The entries, with the extracted path as filename
     *
     * @throws \RuntimeException if the file can't be read
     */
    public function extract(string $zipFile, string $target, bool $overwrite = false, ?array $indexes = null): array
    {
        $zip = $this->open($zipFile);

        try {
            $result = [];
            foreach ($this->getEntries($zip) as $entry) {
                if (null !== $indexes && !in_array($entry['index'], $indexes, true)) {
                    continue;
                }

                $path = rtrim($target, '/\\') . '/' . $entry['filename'];
                $entry['status'] = self::isSafePath($entry['filename'])
                    ? $this->extractEntry($zip, $entry, $path, $overwrite)
                    : self::STATUS_ILLEGAL_PATH;
                $entry['filename'] = $path;

                $result[] = $entry;
            }

            return $result;
        } finally {
            $zip->close();
        }
    }

    /**
     * Creates a zip file, replacing the existing one.
     *
     * @param list<string> $files
     * @param string $basePath The folder the paths in the zip file start from
     *
     * @throws \RuntimeException if a file is missing, or the zip file can't be written
     */
    public function create(string $zipFile, array $files, string $basePath): void
    {
        $zip = new \ZipArchive();
        if (true !== $zip->open($zipFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE)) {
            throw new \RuntimeException("Unable to create {$zipFile}");
        }

        foreach ($files as $file) {
            $name = str_starts_with($file, $basePath) ? substr($file, strlen($basePath)) : $file;
            $name = ltrim(str_replace('\\', '/', $name), '/');

            if (!is_file($file) || !$zip->addFile($file, $name)) {
                $zip->unchangeAll();
                @$zip->close();

                throw new \RuntimeException("File {$file} does not exist or can't be added");
            }
        }

        // The files are only read and written here
        if (!@$zip->close()) {
            throw new \RuntimeException("Unable to write {$zipFile}: {$zip->getStatusString()}");
        }
    }

    /**
     * Whether an entry would stay inside the folder it is extracted to.
     */
    public static function isSafePath(string $name): bool
    {
        return '' !== $name
            && !str_contains($name, "\0")
            && !preg_match('#^(?:[/\\\\]|[a-z]:)#i', $name)
            && !in_array('..', preg_split('#[/\\\\]#', $name) ?: [], true);
    }

    private function open(string $zipFile): \ZipArchive
    {
        $zip = new \ZipArchive();

        // ZipArchive doesn't refuse empty files, but warns about them
        if (!is_file($zipFile) || !filesize($zipFile) || true !== $zip->open($zipFile, \ZipArchive::RDONLY)) {
            throw new \RuntimeException("Unable to read zip file {$zipFile}");
        }

        return $zip;
    }

    /**
     * @return list<Entry>
     */
    private function getEntries(\ZipArchive $zip): array
    {
        $entries = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = $zip->statIndex($index, \ZipArchive::FL_ENC_RAW);
            if (false === $stat) {
                throw new \RuntimeException("Unable to read entry {$index} of the zip file");
            }

            $entries[] = [
                'index' => $index,
                'filename' => $stat['name'],
                'folder' => str_ends_with($stat['name'], '/'),
                'mtime' => $stat['mtime'],
                'status' => self::STATUS_OK,
            ];
        }

        return $entries;
    }

    /**
     * @param Entry $entry
     */
    private function extractEntry(\ZipArchive $zip, array $entry, string $path, bool $overwrite): string
    {
        if (is_dir($path)) {
            return self::STATUS_ALREADY_A_DIRECTORY;
        }
        if (!$overwrite && is_file($path) && filemtime($path) > $entry['mtime']) {
            return self::STATUS_NEWER_EXIST;
        }
        if (!$this->makeDirectory($entry['folder'] ? rtrim($path, '/') : dirname($path))) {
            return self::STATUS_PATH_CREATION_FAIL;
        }
        if ($entry['folder']) {
            return self::STATUS_OK;
        }

        // Before PHP 8.4, damaged contents are returned as if they were fine
        $contents = @$zip->getFromIndex($entry['index']);
        $crc = $zip->statIndex($entry['index'])['crc'] ?? null;
        if (false === $contents || crc32($contents) !== $crc) {
            return self::STATUS_READ_ERROR;
        }
        if (strlen($contents) !== @file_put_contents($path, $contents)) {
            return self::STATUS_WRITE_ERROR;
        }

        @touch($path, $entry['mtime']);
        @chmod($path, $this->mode);

        return self::STATUS_OK;
    }

    private function makeDirectory(string $path): bool
    {
        if (is_dir($path)) {
            return true;
        }

        $umask = umask(0);
        try {
            return @mkdir($path, $this->mode, true) || is_dir($path);
        } finally {
            umask($umask);
        }
    }
}
