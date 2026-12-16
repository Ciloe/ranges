<?php

declare(strict_types=1);

use PhpCsFixer\Fixer\ArrayNotation\ArraySyntaxFixer;
use Symplify\EasyCodingStandard\Config\ECSConfig;

return ECSConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
        __DIR__ . '/composer.json',
        __DIR__ . '/ecs.php',
        __DIR__ . '/phpcs.xml',
        __DIR__ . '/phpstan.neon',
    ])
    // Skip vendor, bin, and var directories
    ->withSkip([
        __DIR__ . '/vendor',
        __DIR__ . '/bin',
        __DIR__ . '/var',
    ])
    // Use PSR-12 coding standard
    ->withPreparedSets(psr12: true, common: true, cleanCode: true)
    // Configure array syntax to use short arrays
    ->withConfiguredRule(ArraySyntaxFixer::class, [
        'syntax' => 'short',
    ]);
