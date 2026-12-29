<?php

// Application only: what a deploy says about the version it uploaded.
return [
    // ISO 8601 in UTC, written into the server's .env by every deploy. Without it nothing is shown.
    'deployed_at' => env('APP_DEPLOYED_AT'),
];
