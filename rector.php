<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\TypeDeclaration\Rector\ClassMethod\AddVoidReturnTypeWhereNoReturnRector;

return RectorConfig::configure()
    ->withPaths(
        [
            __DIR__.'/config',
            __DIR__.'/public',
            __DIR__.'/src',
            __DIR__.'/tests',
        ]
    )
    ->withSkip(
        [
            __DIR__.'/config/bundles.php',
        ]
    )
    ->withPreparedSets(deadCode: true, codeQuality: true)
    ->withPhpSets(php86: true)
    ->withComposerBased(twig: true, doctrine: true, phpunit: true, symfony: true)
    ->withAttributesSets(symfony: true, doctrine: true)
    ->withImportNames(importShortClasses: false)
    ->withRules(
        [
            AddVoidReturnTypeWhereNoReturnRector::class,
        ]
    );
