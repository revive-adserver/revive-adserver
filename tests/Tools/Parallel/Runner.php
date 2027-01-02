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

namespace RV\Tests\Tools\Parallel;

use DOMDocument;
use DOMElement;
use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionProperty;
use RuntimeException;
use SebastianBergmann\CodeCoverage\CodeCoverage;
use SebastianBergmann\CodeCoverage\Filter;
use SebastianBergmann\CodeCoverage\Report\PHP as PhpReport;
use SplFileInfo;

/**
 * Runs the PHPUnit test classes in parallel shards.
 *
 * The tests write to var/, plugins/ and other folders of the checkout, and
 * each class sets up the test database again: each shard runs in its own copy
 * of the checkout, under build/parallel/, with its own database, named after
 * the configured one with a _p<shard> suffix.
 *
 * The test classes are split by the time each took in the last run, from
 * PHPUnit's result cache, longest first, each to the shard with the least
 * time so far. The shards' JUnit logs and PHP coverage files are merged into
 * one, with the paths of the checkout.
 */
final class Runner
{
    /** The folders of the checkout the shards don't need a copy of: var/ gets the folders the tests expect */
    private const SKIP = ['.git', '.idea', 'build', 'node_modules', 'var'];

    /** The folders under var/ the tests expect */
    private const VAR_FOLDERS = ['cache', 'plugins/DataObjects', 'plugins/recover', 'templates_compiled'];

    /**
     * The test files that must run in the same shard, by the start of their
     * path: they share something outside the checkout and its database
     */
    private const TOGETHER = [
        // They flush the whole Memcached server
        'tests/Integration/OA/Cache/Memcached',
    ];

    /** PHPUnit's result cache, as phpunit.xml.dist configures it */
    private const RESULT_CACHE = 'var/cache/tools/phpunit/test-results';

    /** The seconds a test class takes when the result cache doesn't know it */
    private const DEFAULT_WEIGHT = 0.5;

    private int $shards;

    private ?string $junitFile = null;

    private ?string $coverageFile = null;

    /** @var list<string> */
    private array $paths = [];

    /** @var list<string> The options passed on to PHPUnit */
    private array $phpunitArgs = [];

    private bool $keep = false;

    private readonly string $root;

    private readonly string $workDir;

    public function __construct(?string $root = null)
    {
        $this->root = $root ?? dirname(__DIR__, 3);
        $this->workDir = $this->root . '/build/parallel';
        $this->shards = self::countCpus();
    }

    /**
     * @param list<string> $argv
     */
    public function run(array $argv): int
    {
        try {
            $this->parseArguments(array_slice($argv, 1));
        } catch (RuntimeException $e) {
            fwrite(STDERR, $e->getMessage() . "\n\n" . self::usage());

            return 2;
        }

        try {
            return $this->runTests();
        } catch (RuntimeException $e) {
            fwrite(STDERR, $e->getMessage() . "\n");

            return 2;
        }
    }

    private function runTests(): int
    {
        $aFiles = $this->findTestFiles();
        $shards = max(1, min($this->shards, count($aFiles)));
        if ($shards === 1) {
            return $this->runInPlace();
        }

        $aShards = $this->split($aFiles, $shards);
        $start = microtime(true);
        $this->prepareCopies($shards);
        printf("Copied the checkout for %d shards in %.1f s\n", $shards, microtime(true) - $start);

        $aExitCodes = $this->runShards($aShards);
        $this->report($aExitCodes);

        if ($this->junitFile !== null) {
            $this->mergeJunit($shards, $this->junitFile);
        }
        if ($this->coverageFile !== null) {
            $this->mergeCoverage($shards, $this->coverageFile);
        }
        $this->mergeResultCaches($shards);
        if (!$this->keep && max($aExitCodes) === 0) {
            self::remove($this->workDir);
        }

        return max($aExitCodes);
    }

    public static function usage(): string
    {
        return <<<'USAGE'
            Usage: php tests/Tools/Parallel/run.php [options] [paths...] [-- phpunit options...]

            Runs the PHPUnit tests in parallel shards, each in its own copy of the
            checkout under build/parallel/ and with its own database.

              --shards=N          The shards to run, by default one for each CPU
              --log-junit=FILE    Write the merged JUnit log to FILE
              --coverage-php=FILE Write the merged PHP coverage to FILE
              --keep              Keep the copies, which are removed when the tests pass

            The paths are test folders or files, by default the three suites. With
            one shard, PHPUnit runs in the checkout itself.

            USAGE;
    }

    /**
     * @param list<string> $aArgs
     */
    private function parseArguments(array $aArgs): void
    {
        while ($aArgs !== []) {
            $arg = array_shift($aArgs);
            if ($arg === '--') {
                $this->phpunitArgs = array_merge($this->phpunitArgs, $aArgs);

                break;
            }
            if (preg_match('/^--shards=(\d+)$/', $arg, $m)) {
                $this->shards = (int) $m[1];
            } elseif (preg_match('/^--log-junit=(.+)$/', $arg, $m)) {
                $this->junitFile = self::absolutePath($m[1]);
            } elseif (preg_match('/^--coverage-php=(.+)$/', $arg, $m)) {
                $this->coverageFile = self::absolutePath($m[1]);
            } elseif ($arg === '--no-coverage') {
                $this->coverageFile = null;
            } elseif ($arg === '--keep') {
                $this->keep = true;
            } elseif ($arg === '--help' || $arg === '-h') {
                throw new RuntimeException('Runs the PHPUnit tests in parallel.');
            } elseif (str_starts_with($arg, '-')) {
                throw new RuntimeException("Unknown option {$arg}: pass PHPUnit's options after --");
            } else {
                $this->paths[] = $arg;
            }
        }
        if ($this->shards < 1) {
            throw new RuntimeException('There must be at least one shard');
        }
    }

    /**
     * @return list<string> The test files, relative to the checkout
     */
    private function findTestFiles(): array
    {
        $aFiles = [];
        foreach ($this->paths ?: ['tests/Unit', 'tests/Integration', 'tests/Functional'] as $path) {
            $absolute = self::absolutePath($path);
            if (is_file($absolute)) {
                $aFiles[] = $absolute;

                continue;
            }
            if (!is_dir($absolute)) {
                throw new RuntimeException("No such test file or folder: {$path}");
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($absolute, FilesystemIterator::SKIP_DOTS));
            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if (str_ends_with($file->getFilename(), 'Test.php')) {
                    $aFiles[] = $file->getPathname();
                }
            }
        }
        $aFiles = array_map(fn (string $file): string => substr((string) realpath($file), strlen($this->root) + 1), $aFiles);
        sort($aFiles);

        return array_values(array_unique($aFiles));
    }

    /**
     * @param list<string> $aFiles
     *
     * @return list<list<string>>
     */
    private function split(array $aFiles, int $shards): array
    {
        $aTimes = $this->readCachedTimes();
        // The files that must share a shard go as one
        $aUnits = $aWeights = [];
        foreach ($aFiles as $file) {
            $unit = $file;
            foreach (self::TOGETHER as $prefix) {
                if (str_starts_with($file, $prefix)) {
                    $unit = $prefix;
                }
            }
            $aUnits[$unit][] = $file;
            $aWeights[$unit] = ($aWeights[$unit] ?? 0.0) + ($aTimes[self::classOf($file)] ?? self::DEFAULT_WEIGHT);
        }
        arsort($aWeights);

        $aShards = array_fill(0, $shards, []);
        $aTotals = array_fill(0, $shards, 0.0);
        foreach ($aWeights as $unit => $weight) {
            $shard = array_search(min($aTotals), $aTotals, true);
            $aShards[$shard] = array_merge($aShards[$shard], $aUnits[$unit]);
            $aTotals[$shard] += $weight;
        }
        foreach ($aShards as &$aShard) {
            sort($aShard);
        }

        return $aShards;
    }

    /**
     * Keeps the times and defects the shards' PHPUnit result caches recorded,
     * for the next run to split the classes by.
     */
    private function mergeResultCaches(int $shards): void
    {
        $target = $this->root . '/' . self::RESULT_CACHE;
        $aCache = is_readable($target) ? json_decode((string) file_get_contents($target), true) : null;
        if (!is_array($aCache)) {
            $aCache = ['version' => 1, 'defects' => [], 'times' => []];
        }
        for ($i = 0; $i < $shards; $i++) {
            $file = $this->shardDir($i) . '/' . self::RESULT_CACHE;
            $aShard = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
            if (!is_array($aShard)) {
                continue;
            }
            foreach (['defects', 'times'] as $key) {
                $aCache[$key] = array_merge((array) ($aCache[$key] ?? []), (array) ($aShard[$key] ?? []));
            }
        }
        @mkdir(dirname($target), 0o777, true);
        file_put_contents($target, json_encode($aCache));
    }

    /**
     * @return array<string, float> The seconds each test class took
     */
    private function readCachedTimes(): array
    {
        $cache = $this->root . '/' . self::RESULT_CACHE;
        $aCache = is_readable($cache) ? json_decode((string) file_get_contents($cache), true) : null;
        $aTimes = [];
        foreach ((is_array($aCache) ? $aCache['times'] ?? [] : []) as $test => $time) {
            $class = explode('::', (string) $test)[0];
            $aTimes[$class] = ($aTimes[$class] ?? 0.0) + (float) $time;
        }

        return $aTimes;
    }

    private static function classOf(string $file): string
    {
        return 'RV\\Tests\\' . str_replace('/', '\\', substr($file, strlen('tests/'), -strlen('.php')));
    }

    private function prepareCopies(int $shards): void
    {
        self::remove($this->workDir);
        $conf = $this->root . '/var/test.conf.php';
        if (!is_readable($conf)) {
            throw new RuntimeException('Cannot run the tests: there is no var/test.conf.php');
        }
        $config = (string) file_get_contents($conf);
        for ($i = 0; $i < $shards; $i++) {
            $copy = $this->shardDir($i);
            $this->copyTree($this->root, $copy);
            foreach (self::VAR_FOLDERS as $folder) {
                @mkdir("{$copy}/var/{$folder}", 0o777, true);
            }
            @mkdir("{$copy}/build", 0o777, true);
            file_put_contents("{$copy}/var/test.conf.php", self::renameDatabase($config, "_p{$i}"));
        }
    }

    /**
     * Copies the checkout, but for what the tests don't need: the vendor
     * folder, which the tests don't write to, is hard linked when it can.
     */
    private function copyTree(string $from, string $to): void
    {
        @mkdir($to, 0o777, true);
        $length = strlen($from) + 1;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveCallbackFilterIterator(
                new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS),
                // Not even into the folders it skips: build/ holds the copies
                static fn (SplFileInfo $file): bool => !in_array(substr($file->getPathname(), $length), self::SKIP, true),
            ),
            RecursiveIteratorIterator::SELF_FIRST,
        );
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            $relative = substr($file->getPathname(), $length);
            $target = "{$to}/{$relative}";
            if ($file->isLink()) {
                // The iterator doesn't follow links: the link is enough
                symlink((string) readlink($file->getPathname()), $target);
            } elseif ($file->isDir()) {
                @mkdir($target, 0o777, true);
            } elseif (!str_starts_with($relative, 'lib/vendor/') || !@link($file->getPathname(), $target)) {
                copy($file->getPathname(), $target);
                // The plugin manager won't replace a file newer than the one it unpacks
                touch($target, $file->getMTime());
            }
        }
    }

    /**
     * Gives the database of the [database] section of a configuration file a
     * name of its own.
     */
    private static function renameDatabase(string $config, string $suffix): string
    {
        $section = '';
        $aLines = explode("\n", $config);
        foreach ($aLines as &$line) {
            if (preg_match('/^\s*\[([^\]]+)\]/', $line, $m)) {
                $section = $m[1];
            } elseif ($section === 'database') {
                $line = preg_replace('/^(\s*name\s*=\s*"?)([^"\s;]+)/', '${1}${2}' . $suffix, $line);
            }
        }

        return implode("\n", $aLines);
    }

    /**
     * @param list<list<string>> $aShards
     *
     * @return list<int> The exit code of each shard
     */
    private function runShards(array $aShards): array
    {
        $aProcesses = [];
        $start = microtime(true);
        foreach ($aShards as $i => $aFiles) {
            $copy = $this->shardDir($i);
            $aCommand = array_merge(
                [PHP_BINARY, 'lib/vendor/bin/phpunit', '--no-progress', '--log-junit', 'build/junit.xml'],
                $this->coverageFile !== null ? ['--coverage-php', 'build/coverage.cov'] : ['--no-coverage'],
                $this->phpunitArgs,
                $aFiles,
            );
            $log = fopen("{$copy}/build/phpunit.log", 'w');
            $process = proc_open($aCommand, [0 => ['file', '/dev/null', 'r'], 1 => $log, 2 => $log], $pipes, $copy);
            if (!is_resource($process)) {
                throw new RuntimeException("Cannot start shard {$i}");
            }
            $aProcesses[$i] = $process;
            printf("Shard %d: %d test classes\n", $i, count($aFiles));
        }

        $aExitCodes = [];
        while ($aProcesses !== []) {
            foreach ($aProcesses as $i => $process) {
                $aStatus = proc_get_status($process);
                if (!$aStatus['running']) {
                    $aExitCodes[$i] = $aStatus['exitcode'];
                    proc_close($process);
                    unset($aProcesses[$i]);
                    printf("Shard %d finished in %.1f s, exit code %d\n", $i, microtime(true) - $start, $aExitCodes[$i]);
                }
            }
            usleep(100_000);
        }
        ksort($aExitCodes);

        return array_values($aExitCodes);
    }

    /**
     * @param list<int> $aExitCodes
     */
    private function report(array $aExitCodes): void
    {
        foreach ($aExitCodes as $i => $exitCode) {
            $output = trim((string) file_get_contents($this->shardDir($i) . '/build/phpunit.log'));
            $output = str_replace($this->shardDir($i) . '/', $this->root . '/', $output);
            if ($exitCode === 0) {
                $aLines = explode("\n", $output);
                $output = (string) end($aLines);
            }
            echo "\n== Shard {$i}\n\n{$output}\n";
        }
    }

    /**
     * Merges the shards' JUnit logs into one, with a suite for each class.
     *
     * The suites are built again from the test cases: PHPUnit doesn't close
     * the suite of a class it skips as a whole, so the classes after it end
     * up inside it.
     */
    private function mergeJunit(int $shards, string $target): void
    {
        $merged = new DOMDocument('1.0', 'UTF-8');
        $merged->formatOutput = true;
        $root = $merged->appendChild($merged->createElement('testsuites'));
        $top = $root->appendChild($merged->createElement('testsuite'));
        assert($top instanceof DOMElement);
        $top->setAttribute('name', 'parallel');

        /** @var array<string, DOMElement> $aSuites */
        $aSuites = [];
        for ($i = 0; $i < $shards; $i++) {
            $file = $this->shardDir($i) . '/build/junit.xml';
            $doc = new DOMDocument();
            if (!is_readable($file) || !$doc->load($file)) {
                fwrite(STDERR, "Shard {$i} wrote no JUnit log\n");

                continue;
            }
            foreach ($doc->getElementsByTagName('testcase') as $testcase) {
                $class = $testcase->getAttribute('class');
                if (!isset($aSuites[$class])) {
                    $aSuites[$class] = $merged->createElement('testsuite');
                    $aSuites[$class]->setAttribute('name', $class);
                    $aSuites[$class]->setAttribute('file', $testcase->getAttribute('file'));
                }
                $aSuites[$class]->appendChild($merged->importNode($testcase, true));
            }
        }
        ksort($aSuites);

        $aTotals = self::junitTotals([]);
        foreach ($aSuites as $suite) {
            $aCounts = self::junitTotals(iterator_to_array($suite->childNodes));
            self::setJunitTotals($suite, $aCounts);
            foreach ($aCounts as $name => $count) {
                $aTotals[$name] += $count;
            }
            $top->appendChild($suite);
        }
        self::setJunitTotals($top, $aTotals);

        $xml = (string) $merged->saveXML();
        for ($i = 0; $i < $shards; $i++) {
            $xml = str_replace($this->shardDir($i) . '/', $this->root . '/', $xml);
        }
        @mkdir(dirname($target), 0o777, true);
        file_put_contents($target, $xml);
    }

    /**
     * @param list<\DOMNode> $aTestcases
     *
     * @return array{tests: int, assertions: int, errors: int, failures: int, skipped: int, time: float}
     */
    private static function junitTotals(array $aTestcases): array
    {
        $aTotals = ['tests' => 0, 'assertions' => 0, 'errors' => 0, 'failures' => 0, 'skipped' => 0, 'time' => 0.0];
        foreach ($aTestcases as $testcase) {
            if (!$testcase instanceof DOMElement) {
                continue;
            }
            $aTotals['tests']++;
            $aTotals['assertions'] += (int) $testcase->getAttribute('assertions');
            $aTotals['time'] += (float) $testcase->getAttribute('time');
            foreach (['errors' => 'error', 'failures' => 'failure', 'skipped' => 'skipped'] as $name => $tag) {
                $aTotals[$name] += $testcase->getElementsByTagName($tag)->length > 0 ? 1 : 0;
            }
        }

        return $aTotals;
    }

    /**
     * @param array{tests: int, assertions: int, errors: int, failures: int, skipped: int, time: float} $aTotals
     */
    private static function setJunitTotals(DOMElement $suite, array $aTotals): void
    {
        foreach ($aTotals as $name => $total) {
            $suite->setAttribute($name, is_float($total) ? sprintf('%.6F', $total) : (string) $total);
        }
    }

    /**
     * Merges the shards' coverage, as if it was collected in the checkout.
     */
    private function mergeCoverage(int $shards, string $target): void
    {
        $merged = null;
        for ($i = 0; $i < $shards; $i++) {
            $file = $this->shardDir($i) . '/build/coverage.cov';
            if (!is_readable($file)) {
                fwrite(STDERR, "Shard {$i} wrote no coverage\n");

                continue;
            }
            $coverage = include $file;
            assert($coverage instanceof CodeCoverage);
            $coverage = $this->relocateCoverage($coverage, $this->shardDir($i));
            if (!$merged instanceof CodeCoverage) {
                $merged = $coverage;
            } else {
                $merged->merge($coverage);
            }
        }
        if ($merged instanceof CodeCoverage) {
            @mkdir(dirname($target), 0o777, true);
            (new PhpReport())->process($merged, $target);
        }
    }

    private function relocateCoverage(CodeCoverage $coverage, string $from): CodeCoverage
    {
        $relocate = fn (string $file): string => str_starts_with($file, $from . '/') ? $this->root . substr($file, strlen($from)) : $file;

        $filter = new Filter();
        $filter->includeFiles(array_map($relocate, $coverage->filter()->files()));
        $data = $coverage->getData(true);
        foreach ($data->coveredFiles() as $file) {
            if ($relocate($file) !== $file) {
                $data->renameFile($file, $relocate($file));
            }
        }

        // The driver has no more coverage to collect: the one that collected it will do
        $relocated = new CodeCoverage((new ReflectionProperty(CodeCoverage::class, 'driver'))->getValue($coverage), $filter);
        $relocated->setData($data);
        $relocated->setTests($coverage->getTests());

        return $relocated;
    }

    private function runInPlace(): int
    {
        $aCommand = array_merge(
            [PHP_BINARY, 'lib/vendor/bin/phpunit'],
            $this->junitFile !== null ? ['--log-junit', $this->junitFile] : [],
            $this->coverageFile !== null ? ['--coverage-php', $this->coverageFile] : [],
            $this->phpunitArgs,
            array_map(self::absolutePath(...), $this->paths),
        );
        $process = proc_open($aCommand, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes, $this->root);

        return is_resource($process) ? proc_close($process) : 1;
    }

    private function shardDir(int $shard): string
    {
        return "{$this->workDir}/{$shard}";
    }

    private static function absolutePath(string $path): string
    {
        return str_starts_with($path, '/') ? $path : getcwd() . '/' . $path;
    }

    private static function countCpus(): int
    {
        $cpus = (int) @shell_exec('nproc 2>/dev/null || sysctl -n hw.ncpu 2>/dev/null');

        return max(1, $cpus);
    }

    private static function remove(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            $file->isDir() && !$file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($dir);
    }
}
