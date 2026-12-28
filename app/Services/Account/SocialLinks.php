<?php

declare(strict_types=1);

namespace App\Services\Account;

use Uri\WhatWg\Url;

/**
 * A username or an address of another network, made into one https address.
 * Nothing here opens or fetches it.
 */
final class SocialLinks
{
    /** For what is typed and for what is stored, so that a saved link stays valid. */
    public const int LENGTH = 500;

    /** Null when the value is not an address of that network. */
    public static function normalise(SocialNetwork $network, string $value): ?string
    {
        $value = trim($value);
        $spaced = $network === SocialNetwork::Whatsapp && preg_match('/\A[+0-9 ()-]+\z/', $value);
        // A browser reads "\" as "/", which would move the end of the host.
        if ($value === '' || mb_strlen($value) > self::LENGTH || preg_match($spaced ? '/\p{C}/u' : '/[\s\p{C}\\\\<>"]/u', $value)) {
            return null;
        }

        $scheme = preg_match('~\A([a-z][a-z0-9+.-]*):(?![0-9])~i', $value, $found) ? strtolower($found[1]) : null;
        if ($scheme !== null && $scheme !== 'http' && $scheme !== 'https') {
            return null;
        }

        $hosts = $network->hosts();

        if ($scheme === null) {
            $first = strtolower((string) strtok($value, '/?#'));
            if ($hosts !== null && ! self::isOwnHost($network, $first)) {
                [$pattern, $base] = $network->handle();
                $handle = $network === SocialNetwork::Whatsapp ? $value : (string) preg_replace('/\A@/', '', $value);
                if (! preg_match('/\A'.$pattern.'\z/u', $handle)) {
                    return null;
                }
                $value = $base.($network === SocialNetwork::Whatsapp ? preg_replace('/\D/', '', $handle) : $handle);
            } else {
                $value = 'https://'.$value;
            }
        }

        // Any "@" before the path names a user, even an empty one.
        if (! preg_match('~\Ahttps?://([^/?#@]+)(?:[/?#]|\z)~i', $value)) {
            return null;
        }

        $url = Url::parse($value);
        $host = $url?->getAsciiHost();
        if ($url === null || $host === null || $url->getUsername() !== null || $url->getPassword() !== null || $url->getPort() !== null) {
            return null;
        }

        if ($hosts !== null) {
            if (! self::isOwnHost($network, $host) || trim($url->getPath(), '/') === '') {
                return null;
            }
        } elseif (! preg_match('/\A([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+([a-z]{2,}|xn--[a-z0-9-]+)\z/', $host)) {
            return null;
        }

        $address = $url->withScheme('https')->toAsciiString();

        return strlen($address) > self::LENGTH ? null : $address;
    }

    private static function isOwnHost(SocialNetwork $network, string $host): bool
    {
        // LinkedIn also serves profiles from a host for each country.
        return in_array($host, $network->hosts() ?? [], true)
            || ($network === SocialNetwork::Linkedin && preg_match('/\A[a-z]{2}\.linkedin\.com\z/', $host) === 1);
    }
}
