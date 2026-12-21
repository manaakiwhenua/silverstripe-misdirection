<?php

declare(strict_types=1);

use Cambis\SilverstripeRector\Set\ValueObject\SilverstripeLevelSetList;
use Cambis\SilverstripeRector\Set\ValueObject\SilverstripeSetList;
use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths(array_values(array_filter([
        __DIR__ . '/_config.php',
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ], static fn (string $path): bool => file_exists($path))))
    ->withSets([
        SilverstripeLevelSetList::UP_TO_SILVERSTRIPE_53,
        SilverstripeLevelSetList::UP_TO_SILVERSTRIPE_60,
        SilverstripeLevelSetList::UP_TO_SILVERSTRIPE_61,
        SilverstripeSetList::SHEADAWSON_LINKABLE_TO_SILVERSTRIPE_LINKFIELD
    ]);
