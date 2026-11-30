<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\Equal\UseIdenticalOverEqualWithSameTypeRector;
use Rector\Config\RectorConfig;
use Rector\Php81\Rector\FuncCall\NullToStrictStringFuncCallArgRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnNeverTypeRector;
use Rector\TypeDeclaration\Rector\Property\TypedPropertyFromAssignsRector;
use Rector\TypeDeclaration\Rector\Property\TypedPropertyFromStrictConstructorRector;

return RectorConfig::configure()
    ->withPaths([__DIR__])
    ->withSkip([
        __DIR__ . '/vendor',
        __DIR__ . '/Tests',
        __DIR__ . '/Resources',
        // Signature changes on methods which are overridden by applications
        ReturnNeverTypeRector::class,
        // Adds string casts everywhere without type information
        NullToStrictStringFuncCallArgRector::class,
    ])
    ->withPhpSets(php84: true)
    ->withRules([
        UseIdenticalOverEqualWithSameTypeRector::class,
        // Private properties only: typing a protected one would break the classes redeclaring it
        TypedPropertyFromAssignsRector::class,
        TypedPropertyFromStrictConstructorRector::class,
    ]);
