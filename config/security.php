<?php

/*
 * Keys in files of their own (see README, "Data protection"). Application only.
 * A relative path starts at the project root and keeps working when the folder moves.
 */
return [

    // One key per line: the current APP_KEY first, then the previous ones. Unset: APP_KEY from the environment.
    'key_file' => env('WIRECHAT_APP_KEY_FILE'),

    // The key of the encrypted database backups. It is not the application key.
    'backup_key_file' => env('WIRECHAT_BACKUP_KEY_FILE'),

];
