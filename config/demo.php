<?php

// Demo application only, never published by the package.
return [
    // Read through config() so that `php artisan config:cache` keeps it.
    'enabled' => (bool) env('WIRECHAT_DEMO', false),
];
