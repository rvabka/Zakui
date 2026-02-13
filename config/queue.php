<?php

return [
    // Domyślna kolejka
    'default' => env('QUEUE_CONNECTION', 'sync'),

    // WYJAŚNIENIE:
    // - 'sync' = wykonuj joby od razu (bez kolejki) - TYLKO development!
    // - 'redis' = używaj Redis (produkcja)

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',  // Z config/database.php
            'queue' => env('REDIS_QUEUE', 'default'),  // Nazwa kolejki
            'retry_after' => 90,  // Po ilu sekundach retry job
            'block_for' => null,
        ],

    ],

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database'),
        'database' => env('DB_CONNECTION', 'mysql'),
        'table' => 'failed_jobs',
    ],
];