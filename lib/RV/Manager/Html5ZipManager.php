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

namespace RV\Manager;

use League\Flysystem\Filesystem;
use League\Flysystem\ZipArchive\ZipArchiveAdapter;
use League\Flysystem\ZipArchive\FilesystemZipArchiveProvider;
use RV\Parser\Html5ParserInterface;

class Html5ZipManager
{
    private const MAX_ARCHIVE_SIZE = 100 * 1024 * 1024;
    private const MAX_UNCOMPRESSED_SIZE = 100 * 1024 * 1024;
    private const MAX_ENTRIES = 1000;

    /**
     * @var string
     */
    private static $reviveScript = <<<EOF
<script>
window.REVIVE = {
    getParameter: function (name, defautVal) {
        var match = (new RegExp('[?&]' + name + '=([^&]*)')).exec(window.location.search);
        return match ? decodeURIComponent(match[1].replace(/\+/g, ' ')) : defautVal;
    }
};
</script>
EOF;

    /**
     * An array containing all the allowed (lowercase) extension as key. If a file with a non-listed extension is
     * found, an exception will be thrown. Files with an extension that is listed with false as a value here
     * are not copied to the images folder.
     *
     * @var array
     */
    private static $extensions = [
        'html' => true,
        'js' => true,
        'css' => true,
        'png' => true,
        'jpg' => true,
        'jpeg' => true,
        'gif' => true,
        'mp4' => true,
        'mov' => true,
        'webm' => true,
        'webp' => true,
        'mp3' => true,
        'ogg' => true,
        'woff' => true,
        'woff2' => true,
        'eot' => true,
        'svg' => true,
        'json' => true,
        'xml' => true,
        'txt' => true,
        'md' => true,

        'ds_store' => false,
        'ini' => false,
    ];

    /**
     * A regular expression matching script extensions that must not appear anywhere in a file name, as some web
     * servers would execute e.g. "file.php.png".
     */
    private const SCRIPT_EXTENSIONS_REGEX = '/\.(php\d*|phtml?|pht|phar|phps|f?cgi|pl|py|shtml?)(\.|$)/i';

    /**
     * @var Filesystem
     */
    private $destination;

    /**
     * @var Filesystem
     */
    private $source;

    /**
     *
     * @var Html5ParserInterface[][]
     */
    private $parsers = [];

    /**
     * @var string
     */
    private $hash;

    /**
     * @var int
     */
    private $width;

    /**
     * @var int
     */
    private $height;

    private readonly int $maxUploadSize;

    /**
     * Html5ZipManager constructor.
     *
     * @param Filesystem $destination
     */
    public function __construct(Filesystem $destination, int $maxUploadSize = 0)
    {
        $this->destination = $destination;
        $this->maxUploadSize = $maxUploadSize;
    }

    /**
     * Add an HTML5 parser.
     *
     * @param Html5ParserInterface $parser
     * @param int $priority
     */
    public function addParser(Html5ParserInterface $parser, $priority)
    {
        $this->parsers[$priority] ??= [];

        $this->parsers[$priority][] = $parser;
    }

    /**
     * Opens the zipfile as a Filesystem object with the index.html file in the root directory.
     *
     * @param string $zipFile
     *
     * @return void
     */
    public function open($zipFile)
    {
        $this->verifyArchiveLimits($zipFile);
        $source = new Filesystem(new ZipArchiveAdapter(new FilesystemZipArchiveProvider($zipFile)));
        $this->hash = hash_file('md5', $zipFile);

        self::stripMacOsDir($source);

        $basedir = self::findBasedir($source);

        if (!empty($basedir)) {
            $source = new Filesystem(new ZipArchiveAdapter(new FilesystemZipArchiveProvider($zipFile), $basedir));
        }

        $this->source = $source;

        $this->verifyContent();
        $this->parseSize();
    }

    private function verifyArchiveLimits(string $zipFile): void
    {
        $archiveSize = filesize($zipFile);
        if ($archiveSize === false || $archiveSize > self::MAX_ARCHIVE_SIZE || ($this->maxUploadSize > 0 && $archiveSize > $this->maxUploadSize)) {
            throw new \RuntimeException($GLOBALS['strHtml5ZipTooLarge']);
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipFile) !== true) {
            throw new \RuntimeException($GLOBALS['strHtml5InvalidZip']);
        }

        try {
            if ($zip->numFiles > self::MAX_ENTRIES) {
                throw new \RuntimeException($GLOBALS['strHtml5ZipTooManyEntries']);
            }

            $totalSize = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);
                if ($entry === false || !isset($entry['size']) || $entry['size'] < 0 || $entry['size'] > self::MAX_UNCOMPRESSED_SIZE - $totalSize) {
                    throw new \RuntimeException($GLOBALS['strHtml5ZipTooLarge']);
                }
                $totalSize += $entry['size'];
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * Copy the content of the zip file to the images store, returning the destination directory.
     *
     * @return string
     */
    public function copyToWebdir()
    {
        foreach ($this->source->listContents('', true) as $entry) {
            if (!$entry->isFile() || empty(self::$extensions[strtolower(pathinfo($entry->path(), PATHINFO_EXTENSION))])) {
                continue;
            }

            $srcPath = $entry->path();
            $dstPath = "{$this->hash}/{$srcPath}";

            if ('index.html' === basename($entry->path())) {
                $this->destination->write($dstPath, $this->alterHtml($this->source->read($srcPath)));
            } else {
                $stream = $this->source->readStream($srcPath);
                try {
                    $this->destination->writeStream($dstPath, $stream);
                } finally {
                    fclose($stream);
                }
            }
        }

        return $this->hash;
    }

    /**
     * Returns the width of the HTML5, or null if not available.
     *
     * @return int|null
     */
    public function getWidth()
    {
        return $this->width;
    }

    /**
     * Returns the height of the HTML5, or null if not available.
     *
     * @return int|null
     */
    public function getHeight()
    {
        return $this->height;
    }

    /**
     * Parse the size of the HTML5 ad.
     */
    private function parseSize()
    {
        $html = $this->source->read('index.html');

        foreach ($this->getSortedParsers() as $parser) {
            $size = $parser->parseSize($html);

            if (null !== $size) {
                [$this->width, $this->height] = $size;
                return;
            }
        }

        $this->width = null;
        $this->height = null;
    }

    /**
     * @param $html
     *
     * @return string
     */
    private function alterHtml($html)
    {
        if (!preg_match('#<head>(.*?)</head>#is', $html, $m)) {
            return $html;
        }

        $head = $m[1];

        $pos = stripos($head, '<script');

        if (false === $pos) {
            return $html;
        }

        $newhead = substr($head, 0, $pos) . self::$reviveScript . substr($head, $pos);

        preg_match_all('#<script.*?>(.*?)</script>#is', $head, $m);

        foreach ($m[1] as $script) {
            preg_match_all('#var\s+(clickTag)\s*=\s*((["\'])(.*?)\\3)\s*;#i', $head, $jsvar);

            $newscript = $script;
            foreach ($jsvar[1] as $k => $var) {
                $newscript = str_replace(
                    $jsvar[0][$k],
                    str_replace($jsvar[2][$k], "REVIVE.getParameter('{$var}', {$jsvar[2][$k]})", $jsvar[0][$k]),
                    $newscript,
                );
            }

            $newhead = str_replace($script, $newscript, $newhead);
        }

        return str_replace($head, $newhead, $html);
    }

    /**
     * Verify that the content is allowed.
     *
     * @throws \RuntimeException
     */
    private function verifyContent()
    {
        foreach ($this->source->listContents('', true) as $entry) {
            if (!$entry->isFile()) {
                continue;
            }

            $fileName = basename($entry->path());

            if (!isset(self::$extensions[strtolower(pathinfo($fileName, PATHINFO_EXTENSION))]) || preg_match(self::SCRIPT_EXTENSIONS_REGEX, $fileName)) {
                throw new \RuntimeException(sprintf($GLOBALS['strHtml5InvalidFileType'], $fileName));
            }
        }
    }

    /**
     * Strips the useless __MACOSX system directory, which is sometimes present in zip files.
     *
     * @param Filesystem $filesystem
     */
    private static function stripMacOsDir(Filesystem $filesystem)
    {
        foreach ($filesystem->listContents('__MACOSX', true)->toArray() as $entry) {
            if ($entry->isFile()) {
                $filesystem->delete($entry->path());
            }
        }
        $filesystem->deleteDirectory('__MACOSX');
    }

    /**
     * Finds the main directory containing the index.html file.
     *
     * @param Filesystem $filesystem
     *
     * @throws \RuntimeException when the filesystem contains 0 or more than 1 index.html files
     *
     * @return string
     */
    private static function findBasedir(Filesystem $filesystem)
    {
        $htmls = [];
        foreach ($filesystem->listContents('', true) as $entry) {
            if (!$entry->isFile() || 'html' !== pathinfo($entry->path(), PATHINFO_EXTENSION)) {
                continue;
            }

            $htmls[basename($entry->path())] ??= [];

            $dirname = dirname($entry->path());
            $htmls[basename($entry->path())][] = '.' === $dirname ? '' : $dirname;
        }

        if (isset($htmls['index.html'])) {
            if (1 === count($htmls['index.html'])) {
                return $htmls['index.html'][0];
            }

            throw new \RuntimeException($GLOBALS['strHtml5MultipleIndexHtml']);
        }

        // Is there a single HTML file that we can rename to index.html?
        $fileName = key($htmls);
        if (1 === count($htmls) && 1 === count($htmls[$fileName])) {
            $dir = current($htmls[$fileName]);
            $filesystem->move("{$dir}/{$fileName}", "{$dir}/index.html");

            return $dir;
        }

        if (empty($htmls)) {
            throw new \RuntimeException($GLOBALS['strHtml5NoHtml']);
        }

        throw new \RuntimeException($GLOBALS['strHtml5MultipleHtml']);
    }

    /**
     * @return Html5ParserInterface[]|\Generator
     */
    private function getSortedParsers()
    {
        ksort($this->parsers);

        $sortedParsers = call_user_func_array(array_merge(...), $this->parsers);

        foreach ($sortedParsers as $parser) {
            yield $parser;
        }
    }
}
