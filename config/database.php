<?php

declare(strict_types=1);

/*
 * The application has one database, the working one. No environment value may
 * point it at another file: a different value is refused rather than ignored,
 * so that nothing writes here while it believes it writes somewhere else.
 */
$database = database_path('database.sqlite');

foreach (['DB_DATABASE', 'DB_URL'] as $key) {
    $value = env($key);

    if (filled($value) && $value !== $database) {
        throw new RuntimeException("{$key} must stay unset. Wirechat works only on database/database.sqlite.");
    }
}

return [
    'default' => 'sqlite',

    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => $database,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ],
];
