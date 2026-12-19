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
 * Rector configuration converting the SimpleTest tests moved by move.php to
 * namespaced PHPUnit tests. Run it three times, as the PHPUnit rules only
 * apply once the classes are namespaced and extend RV\Tests\TestCase:
 *
 *   lib/vendor/bin/rector process --config tests/Tools/SimpleTest/rector.php tests/Unit/... tests/Integration/...
 */

use Rector\Config\RectorConfig;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\FlipAssertRector;
use RV\Tests\Tools\SimpleTest\Rector\AssertionsRector;
use RV\Tests\Tools\SimpleTest\Rector\ExpectedActualOrderRector;
use RV\Tests\Tools\SimpleTest\Rector\MocksRector;
use RV\Tests\Tools\SimpleTest\Rector\NamespaceFromPathRector;
use RV\Tests\Tools\SimpleTest\Rector\SetUpBeforeClassRector;
use RV\Tests\Tools\SimpleTest\Rector\UnitTestCaseToTestCaseRector;

return RectorConfig::configure()
    ->withCache(dirname(__DIR__, 3) . '/var/cache/tools/rector-simpletest')
    ->withRules([
        NamespaceFromPathRector::class,
        UnitTestCaseToTestCaseRector::class,
        AssertionsRector::class,
        MocksRector::class,
        SetUpBeforeClassRector::class,
        FlipAssertRector::class,
        ExpectedActualOrderRector::class,
    ])
    ->withImportNames(importDocBlockNames: false, removeUnusedImports: true)
;
