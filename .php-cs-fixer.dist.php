<?php

declare(strict_types=1);

// The rule set of the applications the package was taken out of, so code moves between them
// without a reformat.
$finder = new PhpCsFixer\Finder()
    ->in([
        __DIR__ . '/src',
        __DIR__ . '/tests',
        __DIR__ . '/config',
    ])
    ->name('*.php');

return new PhpCsFixer\Config()
    ->setRiskyAllowed(true)
    ->setRules([
        '@PSR12'                                 => true,
        '@Symfony'                               => true,
        'array_syntax'                           => ['syntax' => 'short'],
        'nullable_type_declaration'              => ['syntax' => 'union'],
        'ordered_imports'                        => ['sort_algorithm' => 'alpha'],
        'ordered_class_elements'                 => true,
        'method_argument_space'                  => true,
        'no_unused_imports'                      => true,
        'strict_param'                           => true,
        'declare_strict_types'                   => true,
        'phpdoc_align'                           => false,
        'phpdoc_order'                           => true,
        'single_quote'                           => true,
        'binary_operator_spaces'                 => ['default' => 'align_single_space_minimal'],
        'trailing_comma_in_multiline'            => ['elements' => ['arrays', 'arguments', 'parameters']],
        'no_superfluous_phpdoc_tags'             => true,
        'simplified_if_return'                   => true,
        'simplified_null_return'                 => true,
        'no_blank_lines_after_class_opening'     => true,
        'multiline_whitespace_before_semicolons' => true,
        'no_trailing_whitespace_in_string'       => true,
    ])
    ->setFinder($finder)
    ->setUsingCache(true)
    ->setCacheFile(__DIR__ . '/.php-cs-fixer.cache');
