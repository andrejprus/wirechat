<?php

declare(strict_types=1);

namespace App\Security;

use RuntimeException;

/**
 * A file encrypted in chunks with XChaCha20-Poly1305 (sodium secretstream). Every chunk is
 * authenticated, and the last one is marked, so a changed, shortened or extended file is refused.
 */
final class EncryptedFile
{
    private const string MAGIC = "WCBK1\n";

    private const int CHUNK = 65536;

    public static function encrypt(string $source, string $target, #[\SensitiveParameter] string $key): void
    {
        [$in, $out] = self::open($source, $target);
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
        self::write($out, self::MAGIC.$header);
        $chunk = self::read($in, self::CHUNK);

        do {
            $next = self::read($in, self::CHUNK);
            $sealed = sodium_crypto_secretstream_xchacha20poly1305_push($state, $chunk, self::MAGIC, $next === ''
                ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL
                : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE);
            self::write($out, pack('N', strlen($sealed)).$sealed);
            $chunk = $next;
        } while ($chunk !== '');

        self::close($out);
        fclose($in);
    }

    /** The caller removes the target when this throws. */
    public static function decrypt(string $source, string $target, #[\SensitiveParameter] string $key): void
    {
        [$in, $out] = self::open($source, $target);
        $header = SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES;
        $overhead = SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;

        if (self::read($in, strlen(self::MAGIC)) !== self::MAGIC || strlen($start = self::read($in, $header)) !== $header) {
            throw new RuntimeException('This is not an encrypted backup.');
        }

        $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($start, $key);

        do {
            $size = self::read($in, 4);
            $length = strlen($size) === 4 ? unpack('N', $size)[1] : 0;

            if ($length < $overhead || $length > self::CHUNK + $overhead || strlen($sealed = self::read($in, $length)) !== $length) {
                throw new RuntimeException('The backup is truncated or damaged.');
            }

            $opened = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $sealed, self::MAGIC);

            if ($opened === false) {
                throw new RuntimeException('Wrong backup key, or the backup was changed.');
            }

            [$chunk, $tag] = $opened;
            self::write($out, $chunk);
        } while ($tag !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);

        if (self::read($in, 1) !== '') {
            throw new RuntimeException('The backup has data after its end.');
        }

        self::close($out);
        fclose($in);
    }

    /** @return array{resource, resource} */
    private static function open(string $source, string $target): array
    {
        $in = @fopen($source, 'rb');
        // "x": never over an existing file.
        $out = $in === false ? false : @fopen($target, 'xb');

        if ($in === false || $out === false) {
            throw new RuntimeException('Cannot read '.$source.' or create '.$target.'.');
        }

        return [$in, $out];
    }

    /** @param resource $stream */
    private static function read($stream, int $length): string
    {
        $data = stream_get_contents($stream, $length);

        return $data === false ? throw new RuntimeException('Reading failed.') : $data;
    }

    /** @param resource $stream */
    private static function write($stream, string $data): void
    {
        if ($data !== '' && fwrite($stream, $data) !== strlen($data)) {
            throw new RuntimeException('Writing failed. Is the disk full?');
        }
    }

    /** @param resource $stream */
    private static function close($stream): void
    {
        if (! fflush($stream) || ! fsync($stream) || ! fclose($stream)) {
            throw new RuntimeException('Writing failed. Is the disk full?');
        }
    }
}
