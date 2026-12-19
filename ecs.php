<?php

namespace ECS;

use PhpCsFixer\Fixer\ArrayNotation\ArraySyntaxFixer;
use PhpCsFixer\Fixer\Import\NoUnusedImportsFixer;
use Symplify\EasyCodingStandard\Config\ECSConfig;
use PhpCsFixer\Fixer\FunctionNotation\NullableTypeDeclarationForDefaultNullValueFixer;

return ECSConfig::configure()
    ->withPaths(array_merge(
        [
            __DIR__ . '/etc',
            __DIR__ . '/lib/max',
            __DIR__ . '/lib/OA',
            __DIR__ . '/lib/OX',
            __DIR__ . '/lib/RV',
            __DIR__ . '/lib/simpletest',
            __DIR__ . '/maintenance',
            __DIR__ . '/plugins_repo',
            __DIR__ . '/scripts',
            __DIR__ . '/www/admin',
            __DIR__ . '/www/api',
            __DIR__ . '/www/delivery_dev',
            __DIR__ . '/www/devel',
            __DIR__ . '/tests/testClasses',
            __DIR__ . '/tests/Functional',
            __DIR__ . '/tests/Integration',
            __DIR__ . '/tests/Tools',
            __DIR__ . '/tests/Unit',
            __DIR__ . '/tests/TestCase.php',
            __DIR__ . '/tests/bootstrap.php',
        ],
        glob(__DIR__ . '/lib/*.php'),
        glob(__DIR__ . '/*.php'),
        glob(__DIR__ . '/tests/.php'),
    ))
    ->withSkip([
        // The plugins are built from plugins_repo, or come from other projects
        __DIR__ . '/plugins',
        __DIR__ . '/www/admin/plugins',
        __DIR__ . '/plugins_repo/openXDeveloperToolbox',
        __DIR__ . '/www/devel/lib/xajax/examples',
    ])
    ->withRules([
        ArraySyntaxFixer::class,
        NullableTypeDeclarationForDefaultNullValueFixer::class,
        NoUnusedImportsFixer::class,
    ])
    ->withPhpCsFixerSets(perCS20: true)
    ->withPreparedSets(psr12: true)
    ->withCache(__DIR__ . '/var/cache/tools/ecs')
;
