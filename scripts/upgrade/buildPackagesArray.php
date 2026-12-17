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

// takes globals for tests
// takes arguments when run from cli

$path = dirname(__FILE__, 3);

global $readPath, $writeFile;

if (!empty($argc)) {
    $readPath = $argv[1];
    $writeFile = $argv[2];
    echo 'reading directory ' . $readPath . "\n";
    echo 'writing file ' . $writeFile . "\n";
}
if (empty($readPath)) {
    $readPath = $path . '/etc/changes';
}
if (empty($writeFile)) {
    $writeFile = $path . '/etc/changes/openads_upgrade_array.txt';
}

$fp = fopen($writeFile, 'w');
if ($fp === false) {
    echo __FILE__ . ' : unable to open output file ' . $writeFile . "\n";
    exit();
}

$aVersions = [];

foreach (glob($readPath . '/*_upgrade_*.xml') as $file) {
    $file = basename($file);

    if (preg_match('/_upgrade_[\w\W]+\.xml$/', $file, $aMatches)) {
        preg_match('/(?P<release>[\d]+)\.(?P<major>[\d]+)\.(?P<minor>[\d]+)(?P<status>\-(?:alpha|beta\-rc|beta|rc))?(?P<build>[\d]+)?(?P<toversion>_to_)?/i', $file, $aParsed);

        // we don't want *milestone* packages included in this array  (openads_upgrade_n.n.nn_to_n.n.nn.xml)
        if (empty($aParsed['toversion'])) {
            $release = $aParsed['release'] ?? null;
            $major = $aParsed['major'] ?? null;
            $minor = $aParsed['minor'] ?? null;
            $status = $aParsed['status'] ?? '';
            $build = $aParsed['build'] ?? '';

            $aVersions[$release] ??= [];
            $aVersions[$release][$major] ??= [];
            $aVersions[$release][$major][$minor] ??= [];
            if ('' === $status) {
                $aVersions[$release][$major][$minor]['file'] = $file;
            } elseif ('' === $build) {
                // e.g. -alpha, -beta
                $aVersions[$release][$major][$minor][$status]['file'] = $file;
            } else {
                // e.g. -alpha1, -beta-rc2, -beta3, -rc4
                $aVersions[$release][$major][$minor][$status][$build]['file'] = $file;
            }
        }
    }
}

$array = serialize($aVersions);
$x = fwrite($fp, $array);
fclose($fp);
