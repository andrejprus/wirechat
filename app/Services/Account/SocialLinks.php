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
    public const int LENGTH = 200;

    public const array NETWORKS = ['telegram', 'whatsapp', 'instagram', 'facebook', 'x', 'vk', 'youtube', 'tiktok', 'linkedin', 'github', 'discord', 'website', 'other'];

    /** Brands are written the same in every language. */
    public const array NAMES = [
        'telegram' => 'Telegram', 'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'x' => 'X',
        'vk' => 'VK', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'linkedin' => 'LinkedIn', 'github' => 'GitHub', 'discord' => 'Discord',
    ];

    /** Network => the hosts that are its own. */
    private const array HOSTS = [
        'telegram' => ['t.me', 'telegram.me'],
        'whatsapp' => ['wa.me', 'api.whatsapp.com', 'chat.whatsapp.com', 'whatsapp.com', 'www.whatsapp.com'],
        'instagram' => ['instagram.com', 'www.instagram.com'],
        'facebook' => ['facebook.com', 'www.facebook.com', 'm.facebook.com', 'fb.com'],
        'x' => ['x.com', 'www.x.com', 'twitter.com', 'www.twitter.com'],
        'vk' => ['vk.com', 'www.vk.com', 'm.vk.com', 'vk.ru'],
        'youtube' => ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'],
        'tiktok' => ['tiktok.com', 'www.tiktok.com'],
        'linkedin' => ['linkedin.com', 'www.linkedin.com'],
        'github' => ['github.com', 'www.github.com'],
        'discord' => ['discord.gg', 'discord.com', 'www.discord.com'],
    ];

    /** Network => [what a bare username looks like, the address it belongs to]. */
    private const array HANDLES = [
        'telegram' => ['[A-Za-z0-9_]{3,32}', 'https://t.me/'],
        'whatsapp' => ['\+?[0-9][0-9 ()-]{5,20}', 'https://wa.me/'],
        'instagram' => ['[A-Za-z0-9._]{1,30}', 'https://instagram.com/'],
        'facebook' => ['[A-Za-z0-9.]{3,50}', 'https://facebook.com/'],
        'x' => ['[A-Za-z0-9_]{1,15}', 'https://x.com/'],
        'vk' => ['[A-Za-z0-9._]{2,32}', 'https://vk.com/'],
        'youtube' => ['[\p{L}\p{N}._-]{3,30}', 'https://youtube.com/@'],
        'tiktok' => ['[A-Za-z0-9._]{2,24}', 'https://tiktok.com/@'],
        'linkedin' => ['[\p{L}\p{N}-]{3,100}', 'https://linkedin.com/in/'],
        'github' => ['[A-Za-z0-9-]{1,39}', 'https://github.com/'],
        // A Discord username has no page; only the number of an account has one.
        'discord' => ['[0-9]{17,20}', 'https://discord.com/users/'],
    ];

    /** Null when the value is not an address of that network. */
    public static function normalise(string $network, string $value): ?string
    {
        $value = trim($value);
        $spaced = $network === 'whatsapp' && preg_match('/\A[+0-9 ()-]+\z/', $value);
        // A browser reads "\" as "/", which would move the end of the host.
        if ($value === '' || mb_strlen($value) > self::LENGTH || preg_match($spaced ? '/\p{C}/u' : '/[\s\p{C}\\\\<>"]/u', $value)) {
            return null;
        }

        $scheme = preg_match('~\A([a-z][a-z0-9+.-]*):(?![0-9])~i', $value, $found) ? strtolower($found[1]) : null;
        if ($scheme !== null && $scheme !== 'http' && $scheme !== 'https') {
            return null;
        }

        $hosts = self::HOSTS[$network] ?? null;

        if ($scheme === null) {
            $first = strtolower((string) strtok($value, '/?#'));
            if ($hosts !== null && ! in_array($first, $hosts, true)) {
                [$pattern, $base] = self::HANDLES[$network];
                $handle = $network === 'whatsapp' ? $value : (string) preg_replace('/\A@/', '', $value);
                if (! preg_match('/\A'.$pattern.'\z/u', $handle)) {
                    return null;
                }
                $value = $base.($network === 'whatsapp' ? preg_replace('/\D/', '', $handle) : $handle);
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
            if (! in_array($host, $hosts, true) || trim($url->getPath(), '/') === '') {
                return null;
            }
        } elseif (! preg_match('/\A([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+([a-z]{2,}|xn--[a-z0-9-]+)\z/', $host)) {
            return null;
        }

        $address = $url->withScheme('https')->toAsciiString();

        return strlen($address) > 500 ? null : $address;
    }
}
