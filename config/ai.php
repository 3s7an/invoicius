<?php

declare(strict_types=1);

// Settings of laravel/ai. Everything about Bob, the assistant in the app, is in config/invoicius.php.
return [
    'default' => 'openrouter',

    'conversations' => [
        // A title would be one more paid call, and nobody sees it.
        'generate_title' => false,
    ],

    'providers' => [
        'openrouter' => [
            'driver' => 'openrouter',
            'key' => env('OPENROUTER_API_KEY'),
            'url' => env('OPENROUTER_URL', 'https://openrouter.ai/api/v1'),
        ],
    ],
];
