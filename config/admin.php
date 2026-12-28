<?php

// Application only: who may open the administration pages under /admin.
return [
    // Comma separated in ADMIN_EMAILS. Empty means nobody.
    'emails' => array_values(array_filter(array_map(
        fn (string $email): string => mb_strtolower(trim($email)),
        explode(',', (string) env('ADMIN_EMAILS', '')),
    ))),
];
