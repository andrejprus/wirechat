<?php

namespace App\Android;

/**
 * The Android app the server offers: android/release.json, written by the
 * Android build beside the APK it describes.
 */
class Release
{
    /** An x.xx version, as in the release file and in the app's User-Agent. */
    public const string VERSION = '\d+\.\d{2}';

    /** The version the Android app names in its User-Agent, null for anything else. */
    public static function installed(?string $userAgent): ?string
    {
        return preg_match('~WirechatApp/('.self::VERSION.')(?![\d.])~', (string) $userAgent, $match) === 1 ? $match[1] : null;
    }

    public function apk(): string
    {
        return base_path('android/apk/Wirechat.apk');
    }

    /**
     * Null unless the file is complete and describes the APK on disk: offering
     * anything else would send phones into an endless update.
     *
     * @return array{version: string, code: int, sha256: string, size: int}|null
     */
    public function current(): ?array
    {
        $file = base_path('android/release.json');
        $apk = $this->apk();

        if (! is_file($file) || ! is_file($apk)) {
            return null;
        }

        $release = json_decode((string) file_get_contents($file), true);
        $version = $release['version'] ?? null;
        $code = $release['code'] ?? null;
        $sha256 = $release['sha256'] ?? null;
        $size = $release['size'] ?? null;

        if (! is_string($version) || preg_match('/^'.self::VERSION.'$/D', $version) !== 1
            || ! is_int($code) || $code < 1
            || ! is_string($sha256) || ! is_int($size) || $size !== filesize($apk)
            || strtolower($sha256) !== hash_file('sha256', $apk)) {
            return null;
        }

        return ['version' => $version, 'code' => $code, 'sha256' => $sha256, 'size' => $size];
    }
}
