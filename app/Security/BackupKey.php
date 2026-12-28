<?php

declare(strict_types=1);

namespace App\Security;

use RuntimeException;

/** The key of the encrypted backups: 32 random bytes, base64, in its own file outside the project. */
final class BackupKey
{
    public static function path(): string
    {
        $path = (string) config('security.backup_key_file');

        if ($path === '') {
            throw new RuntimeException('Set WIRECHAT_BACKUP_KEY_FILE to a path outside the project.');
        }

        if (! extension_loaded('sodium')) {
            throw new RuntimeException('Backups need the PHP sodium extension.');
        }

        $directory = realpath(dirname($path)) ?: dirname($path);

        if (str_starts_with($directory.'/', base_path().'/')) {
            throw new RuntimeException('The backup key must be kept outside the project.');
        }

        return $path;
    }

    public static function read(): string
    {
        $path = self::path();
        $key = is_file($path) && is_readable($path)
            ? base64_decode(trim((string) file_get_contents($path)), true)
            : false;

        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES) {
            throw new RuntimeException('There is no usable backup key at '.$path.'. Create one with "php artisan db:backup-key".');
        }

        return $key;
    }

    /** Never replaces a key: the backups made with it would be lost. */
    public static function create(): string
    {
        $path = self::path();
        $mask = umask(0077);

        try {
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0700, true);
            }

            $file = @fopen($path, 'xb');

            if ($file === false) {
                throw new RuntimeException('A file already exists at '.$path.', or it cannot be created.');
            }

            fwrite($file, base64_encode(sodium_crypto_secretstream_xchacha20poly1305_keygen())."\n");
            fclose($file);
        } finally {
            umask($mask);
        }

        return $path;
    }
}
