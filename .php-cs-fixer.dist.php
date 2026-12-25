<?php

declare(strict_types=1);

$finder = new PhpCsFixer\Finder()
    ->in([
        __DIR__ . '/src',
        __DIR__ . '/tests',
        __DIR__ . '/config',
    ])
    ->name('*.php');

return new PhpCsFixer\Config()
    ->setRiskyAllowed(true)
    // The shared rule set (.dev-kit/standards.md § 4), the same in every repository that uses
    // this package, so code moves between them without a reformat.
    ->setRules([
        ...require __DIR__ . '/.dev-kit/php-cs-fixer.rules.php',
    ])
    ->setFinder($finder)
    ->setUsingCache(true)
    ->setCacheFile(__DIR__ . '/.php-cs-fixer.cache');
