<?php

declare(strict_types=1);

use Pdo\Sqlite;

/*
 * The accounts that open with a password anybody can read in the Git history.
 * Reads the working database only, takes the candidates on standard input, so
 * that none is ever written down, and prints account handles, nothing else.
 */
$input = json_decode((string) stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$database = new Sqlite('sqlite:'.dirname(__DIR__).'/database/database.sqlite', options: [
    Sqlite::ATTR_OPEN_FLAGS => Sqlite::OPEN_READONLY,
]);

// Accounts share hashes, and one verification takes a good part of a second.
$verdicts = [];
$accepts = static function (string $hash) use ($input, &$verdicts): bool {
    return $verdicts[$hash] ??= array_any($input['passwords'], static fn (string $password): bool => password_verify($password, $hash));
};

$found = [];
$users = $database->query('select u.id, u.email, u.password, u.is_staff, p.username from users u left join user_profiles p on p.user_id = u.id order by u.id');

foreach ($users as $user) {
    if ($accepts((string) $user['password'])) {
        $found[] = [
            'handle' => (string) $user['username'] !== '' ? '@'.$user['username'] : 'user #'.$user['id'],
            'administrator' => (bool) $user['is_staff'] || in_array(mb_strtolower((string) $user['email']), $input['administrators'], true),
        ];
    }
}

foreach ($database->query('select id, password from admins order by id') as $admin) {
    if ($accepts((string) $admin['password'])) {
        $found[] = ['handle' => 'admin #'.$admin['id'], 'administrator' => true];
    }
}

echo json_encode($found, JSON_THROW_ON_ERROR);
