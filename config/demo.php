<?php

declare(strict_types=1);

return [
    // The full sample is always opt-in, even on a developer's machine.
    'with_database_seeder' => env('WIRECHAT_SEED_DEMO', false),
    // Adds every newly verified account to the seeded sample groups.
    'welcome_arrivals' => env('WIRECHAT_DEMO_WELCOME_ARRIVALS', false),
    'password' => env('WIRECHAT_DEMO_PASSWORD'),
    'media_directory' => env('WIRECHAT_DEMO_MEDIA'),
];
