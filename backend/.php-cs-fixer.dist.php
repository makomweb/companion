<?php

$finder = PhpCsFixer\Finder::create()
    ->in('src')
    ->in('tests')
;

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@Symfony' => true,
        '@Symfony:risky' => true,
        'declare_strict_types' => true,
        'php_unit_method_casing' => ['case' => 'snake_case'],
        'phpdoc_to_comment' => false,
        'native_function_invocation' => [
            'include' => ['@compiler_optimized'],
            'exclude' => [
                'assert',
                'is_string',
                'sprintf',
                'is_array',
                'is_int',
                'count',
                'array_key_exists'
            ],
        ],
    ])
    ->setFinder($finder)
;
