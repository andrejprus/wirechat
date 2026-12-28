<?php

declare(strict_types=1);

namespace App\Android;

use OpenSSLAsymmetricKey;
use RuntimeException;

/**
 * The key with which this server proves to the Android app that it is the one
 * the app was built for. The private half stays in storage, outside Git; losing
 * it means building and installing a new app.
 */
class ServerIdentity
{
    /** Keeps a signature from meaning anything elsewhere. */
    private const string CONTEXT = 'wirechat-server-identity-v1';

    public function path(): string
    {
        return storage_path('app/private/android/identity.key');
    }

    /** False when there is a key already: installed apps know that one. */
    public function create(): bool
    {
        if (file_exists($this->path())) {
            return false;
        }

        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);

        if ($key === false || ! openssl_pkey_export($key, $pem)) {
            throw new RuntimeException('The identity key could not be created.');
        }

        $mask = umask(0077);

        try {
            if (! is_dir(dirname($this->path()))) {
                mkdir(dirname($this->path()), 0700, true);
            }

            // Fails rather than replaces, also against a second run at the same time.
            $file = fopen($this->path(), 'x');

            if ($file === false || fwrite($file, $pem) !== strlen($pem)) {
                throw new RuntimeException('The identity key could not be saved.');
            }

            fclose($file);
        } finally {
            umask($mask);
        }

        return true;
    }

    /** The public half as base64 DER, or null without a key. */
    public function publicKey(): ?string
    {
        $key = $this->privateKey();
        $details = $key === null ? false : openssl_pkey_get_details($key);

        return $details === false ? null : (string) preg_replace('/-----[^-]+-----|\s/', '', $details['key']);
    }

    /** The base64 signature over this server's own address and the app's nonce, or null when it cannot be made. */
    public function sign(string $nonce): ?string
    {
        $key = $this->privateKey();
        $origin = $this->origin();

        if ($key === null || $origin === null) {
            return null;
        }

        return openssl_sign(self::CONTEXT."\n".$origin."\n".$nonce, $signature, $key, OPENSSL_ALGO_SHA256)
            ? base64_encode($signature)
            : null;
    }

    /** From APP_URL, never from the request: the Host header is the caller's to choose. */
    private function origin(): ?string
    {
        $url = parse_url((string) config('app.url'));

        if (! is_array($url) || strtolower($url['scheme'] ?? '') !== 'https' || empty($url['host'])) {
            return null;
        }

        $port = $url['port'] ?? 443;

        return 'https://'.strtolower($url['host']).($port === 443 ? '' : ':'.$port);
    }

    private function privateKey(): ?OpenSSLAsymmetricKey
    {
        if (! is_file($this->path()) || ! is_readable($this->path())) {
            return null;
        }

        $key = openssl_pkey_get_private((string) file_get_contents($this->path()));

        return $key === false ? null : $key;
    }
}
