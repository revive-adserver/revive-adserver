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

/**
 * Moves SimpleTest test files to the PSR-4 test tree, as the first step of
 * their conversion to PHPUnit:
 *
 *   php tests/Tools/SimpleTest/move.php [--dry-run] lib/RV [more paths...]
 *
 * Every *.<layer>.test.php file in the given paths moves with git mv:
 *   lib/<path>/tests/unit/<Name>.<layer>.test.php
 *     -> tests/Unit/<path>/<Name>Test.php
 * and likewise for integration tests to tests/Integration. When two files
 * would end up with the same name, the layer is appended (<Name><Layer>Test).
 *
 * The test class is renamed after its file and gets a #[Group] attribute with
 * its layer code, which sets up its database environment (see RV\Tests\TestCase).
 *
 * The helper classes a moved file requires from a tests/unit, tests/integration
 * or tests/util directory move next to it, named after their class, and are
 * autoloaded instead. A helper class whose name ends in Test gets a Double
 * suffix, so that PHPUnit does not take its file for a test. A helper also
 * required by files that do not move stays where it is, and keeps being
 * required. Files under tests/data stay where they are.
 *
 * References to the renamed classes, e.g. a test class extending another
 * test class, are updated in all the moved files.
 *
 * Everything is checked before anything moves: on error nothing changes.
 * Then run the Rector conversion described in rector.php on the new files.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$aArgs = array_slice($argv, 1);
$dryRun = in_array('--dry-run', $aArgs, true);
$aPaths = array_values(array_diff($aArgs, ['--dry-run']));
if ($aPaths === []) {
    fwrite(STDERR, "Usage: php {$argv[0]} [--dry-run] <path> [<path>...]\n");
    exit(1);
}

$root = dirname(__DIR__, 3);
chdir($root);

function fail(string $message): never
{
    fwrite(STDERR, "Error: {$message}\n");
    exit(1);
}

function git(string ...$args): string
{
    $command = 'git ' . implode(' ', array_map(escapeshellarg(...), $args));
    exec($command . ' 2>&1', $output, $code);
    if ($code !== 0) {
        fail("{$command} failed:\n" . implode("\n", $output));
    }

    return implode("\n", $output);
}

/**
 * @return list<string> The tracked PHP files requiring the given file
 */
function requiredBy(string $file): array
{
    // git grep exits with 1 when nothing matches
    exec('git grep -lF ' . escapeshellarg("'/{$file}'") . " -- '*.php'", $aUsers);

    return $aUsers;
}

/**
 * Maps the directory of the code under test to the mirrored test directory,
 * with each segment capitalised:
 *   lib/RV/Admin -> RV/Admin, lib/max/Dal -> Max/Dal, lib -> '' (the suite root)
 *   plugins_repo/<package>/plugins/<path> -> Plugins/<Package>/<Path>
 *   etc/changes -> Etc/Changes
 */
function mirrorPath(string $sourceDir): string
{
    if ($sourceDir === 'lib') {
        return '';
    }
    if (preg_match('#^lib/(.+)$#', $sourceDir, $m)) {
        $path = $m[1];
    } elseif (preg_match('#^plugins_repo/([^/]+)/plugins(?:/(.+))?$#', $sourceDir, $m)) {
        $path = 'Plugins/' . $m[1] . (isset($m[2]) ? '/' . $m[2] : '');
    } elseif ($sourceDir === 'etc/changes') {
        $path = 'Etc/Changes';
    } else {
        fail("No test tree mapping for {$sourceDir} yet");
    }
    $aSegments = explode('/', $path);
    foreach ($aSegments as $segment) {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $segment)) {
            fail("{$sourceDir}: '{$segment}' is not a valid namespace segment");
        }
    }

    return implode('/', array_map(ucfirst(...), $aSegments));
}

const CLASS_REGEX = '/^((?:abstract\s+|final\s+)?class\s+)(\w+)/m';

/**
 * Returns the name of the one class a file declares.
 */
function declaredClass(string $file, string $code): string
{
    if (preg_match_all(CLASS_REGEX, $code, $m) !== 1) {
        fail("{$file}: expected one class, found " . count($m[2]));
    }

    return $m[2][0];
}

/**
 * @return list<string> The files a file requires from a tests directory
 */
function requiredTestFiles(string $code): array
{
    preg_match_all('#^require_once MAX_PATH \. \'/([^\']+/tests/[^\']+\.php)\';$#m', $code, $m);

    return $m[1];
}

// Collect the test files to move
$aTests = [];
foreach ($aPaths as $path) {
    $listed = git('ls-files', '--', rtrim($path, '/'));
    foreach (array_filter(explode("\n", $listed)) as $file) {
        // SimpleTest runs any file whose name ends in .<layer>.test.php
        if (!preg_match('#^(.+)/tests/(unit|integration)/([^/]+)\.([a-z]+)\.test\.php$#', $file, $m)) {
            continue;
        }
        [, $sourceDir, $type, $name, $layer] = $m;
        // lib-acl -> LibAcl, V1-Banner -> V1Banner, limitations.delivery -> LimitationsDelivery
        $name = implode('', array_map(ucfirst(...), preg_split('/[-.]/', $name)));
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            fail("{$file}: '{$name}' is not a valid class name");
        }
        $aTests[$file] = [
            'layer' => $layer,
            'name' => ucfirst($name),
            'dir' => rtrim('tests/' . ucfirst($type) . '/' . mirrorPath($sourceDir), '/'),
        ];
    }
}
if ($aTests === []) {
    fail('No *.<layer>.test.php files found');
}

// Disambiguate test files that would end up with the same class name
$aTargets = [];
foreach ($aTests as $file => $aTest) {
    $aTargets["{$aTest['dir']}/{$aTest['name']}Test.php"][] = $file;
}
foreach ($aTargets as $target => $sources) {
    if (count($sources) > 1 || file_exists($target)) {
        foreach ($sources as $file) {
            $aTests[$file]['name'] .= ucfirst($aTests[$file]['layer']);
        }
    }
}

/**
 * The files to move: source => [target, dir, code, class, newClass, layer, users]
 * where layer is null for the helpers.
 */
$aMoves = [];
foreach ($aTests as $file => $aTest) {
    $code = file_get_contents($file);
    $newClass = $aTest['name'] . 'Test';
    $aMoves[$file] = [
        'target' => "{$aTest['dir']}/{$newClass}.php",
        'dir' => $aTest['dir'],
        'code' => $code,
        'class' => declaredClass($file, $code),
        'newClass' => $newClass,
        'layer' => $aTest['layer'],
        'users' => [],
    ];
}

// Follow the requires of the moved files, to find the helpers to move along
$aStaying = [];
$aQueue = array_keys($aMoves);
while (($file = array_shift($aQueue)) !== null) {
    foreach (requiredTestFiles($aMoves[$file]['code']) as $required) {
        if (isset($aMoves[$required])) {
            $aMoves[$required]['users'][] = $file;
            continue;
        }
        if (!preg_match('#/tests/(unit|integration|util)/[^/]+$#', $required) || isset($aStaying[$required])) {
            continue;
        }
        if (!file_exists($required)) {
            fail("{$file} requires {$required}, which does not exist");
        }
        $aOutside = array_diff(requiredBy($required), array_keys($aMoves), [$required]);
        if ($aOutside !== []) {
            $aStaying[$required] = $aOutside;
            continue;
        }
        $code = file_get_contents($required);
        $class = declaredClass($required, $code);
        $newClass = str_ends_with($class, 'Test') ? $class . 'Double' : $class;
        $dir = $aMoves[$file]['dir'];
        $aMoves[$required] = [
            'target' => "{$dir}/{$newClass}.php",
            'dir' => $dir,
            'code' => $code,
            'class' => $class,
            'newClass' => $newClass,
            'layer' => null,
            'users' => [$file],
        ];
        $aQueue[] = $required;
    }
}

// Check the moves
$aErrors = [];
$aTargets = [];
foreach ($aMoves as $file => $aMove) {
    if (file_exists($aMove['target'])) {
        $aErrors[] = "{$aMove['target']} already exists";
    }
    if (isset($aTargets[$aMove['target']])) {
        $aErrors[] = "{$file} and {$aTargets[$aMove['target']]} would both move to {$aMove['target']}";
    }
    $aTargets[$aMove['target']] = $file;

    // The renamed classes are autoloaded from their own directory only
    foreach (array_unique($aMove['users']) as $user) {
        if ($aMoves[$user]['dir'] !== $aMove['dir']) {
            $aErrors[] = "{$file} moves to {$aMove['dir']}, but {$user}, which requires it, moves to {$aMoves[$user]['dir']}";
        }
    }

    $aOutside = array_diff(requiredBy($file), array_keys($aMoves));
    if ($aOutside !== []) {
        $aErrors[] = "{$file} is also required by " . implode(', ', $aOutside) . ', move them too';
    }
}
if ($aErrors !== []) {
    fail(implode("\n       ", $aErrors));
}

// Rewrite the moved files. Different test files may declare classes with the
// same name, e.g. a unit and an integration test: each file renames its own
// class, and the references to another class only when its name is unique.
$aClassMap = [];
foreach ($aMoves as $aMove) {
    if ($aMove['class'] !== $aMove['newClass']) {
        $aClassMap[$aMove['class']][$aMove['newClass']] = $aMove['newClass'];
    }
}
$aWarnings = [];
foreach ($aMoves as $file => &$aMove) {
    $code = $aMove['code'];

    // Drop the requires of the moved files, now autoloaded
    $code = preg_replace_callback(
        '#^require_once MAX_PATH \. \'/([^\']+/tests/[^\']+\.php)\';\n#m',
        fn ($m) => isset($aMoves[$m[1]]) ? '' : $m[0],
        $code,
    );

    // Rename the classes, leaving the strings and paths alone
    $aFileClassMap = [];
    if ($aMove['class'] !== $aMove['newClass']) {
        $aFileClassMap[$aMove['class']] = $aMove['newClass'];
    }
    foreach ($aClassMap as $class => $aNewClasses) {
        if (isset($aFileClassMap[$class])) {
            continue;
        }
        $regex = '/(?<![\w\\\\\/$\'"])' . preg_quote($class, '/') . '(?![\w\'"])/';
        if (count($aNewClasses) === 1) {
            $aFileClassMap[$class] = reset($aNewClasses);
        } elseif (preg_match($regex, $code)) {
            $aErrors[] = "{$file} uses {$class}, which more than one moved file declares, becoming " . implode(' or ', $aNewClasses);
        }
    }
    foreach ($aFileClassMap as $class => $newClass) {
        $code = preg_replace('/(?<![\w\\\\\/$\'"])' . preg_quote($class, '/') . '(?![\w\'"])/', $newClass, $code);
    }

    // Add the layer group to the tests, after the class docblock if any
    if ($aMove['layer'] !== null) {
        $code = preg_replace(
            '/^((?:abstract\s+|final\s+)?class\s+' . $aMove['newClass'] . '\b)/m',
            "#[\\PHPUnit\\Framework\\Attributes\\Group('{$aMove['layer']}')]\n$1",
            $code,
        );
    }

    // A parent class staying behind is still a SimpleTest one
    if (preg_match('/^(?:abstract\s+|final\s+)?class\s+\w+\s+extends\s+\\\\?(\w+)/m', $code, $m)
        && $m[1] !== 'UnitTestCase' && !in_array($m[1], array_column($aMoves, 'newClass'), true)) {
        exec('git grep -lE ' . escapeshellarg("^\\s*(abstract\\s+)?class\\s+{$m[1]}\\b") . " -- ':(glob)**/tests/**/*.php'", $aParents);
        if ($aParents !== []) {
            $aWarnings[] = "{$aMove['target']} extends {$m[1]}, which stays in " . implode(', ', $aParents) . ': give it a PHPUnit parent';
        }
        $aParents = [];
    }

    $aMove['code'] = $code;
}
unset($aMove);
if ($aErrors !== []) {
    fail(implode("\n       ", $aErrors));
}

foreach ($aMoves as $file => $aMove) {
    echo "{$file} -> {$aMove['target']}\n";
    if (!$dryRun) {
        @mkdir($aMove['dir'], 0777, true);
        git('mv', $file, $aMove['target']);
        file_put_contents($aMove['target'], $aMove['code']);
    }
}
foreach ($aStaying as $file => $aOutside) {
    echo "Staying: {$file}, also required by " . implode(', ', $aOutside) . "\n";
}
foreach ($aWarnings as $warning) {
    fwrite(STDERR, "Warning: {$warning}\n");
}
