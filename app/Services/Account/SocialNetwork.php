<?php

declare(strict_types=1);

namespace App\Services\Account;

/** The networks a profile can link to. */
enum SocialNetwork: string
{
    case Telegram = 'telegram';
    case Whatsapp = 'whatsapp';
    case Instagram = 'instagram';
    case Facebook = 'facebook';
    case X = 'x';
    case Vk = 'vk';
    case Youtube = 'youtube';
    case Tiktok = 'tiktok';
    case Linkedin = 'linkedin';
    case Github = 'github';
    case Discord = 'discord';
    case Website = 'website';
    case Other = 'other';

    /** Brands are written the same in every language. */
    public function label(): string
    {
        return match ($this) {
            self::Telegram => 'Telegram',
            self::Whatsapp => 'WhatsApp',
            self::Instagram => 'Instagram',
            self::Facebook => 'Facebook',
            self::X => 'X',
            self::Vk => 'VK',
            self::Youtube => 'YouTube',
            self::Tiktok => 'TikTok',
            self::Linkedin => 'LinkedIn',
            self::Github => 'GitHub',
            self::Discord => 'Discord',
            self::Website, self::Other => __('account::background.networks.'.$this->value),
        };
    }

    /** @return list<string>|null the hosts that are its own; null takes any */
    public function hosts(): ?array
    {
        return match ($this) {
            self::Telegram => ['t.me', 'telegram.me'],
            self::Whatsapp => ['wa.me', 'api.whatsapp.com', 'chat.whatsapp.com', 'whatsapp.com', 'www.whatsapp.com'],
            self::Instagram => ['instagram.com', 'www.instagram.com'],
            self::Facebook => ['facebook.com', 'www.facebook.com', 'm.facebook.com', 'fb.com'],
            self::X => ['x.com', 'www.x.com', 'twitter.com', 'www.twitter.com'],
            self::Vk => ['vk.com', 'www.vk.com', 'm.vk.com', 'vk.ru'],
            self::Youtube => ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'],
            self::Tiktok => ['tiktok.com', 'www.tiktok.com'],
            self::Linkedin => ['linkedin.com', 'www.linkedin.com'],
            self::Github => ['github.com', 'www.github.com'],
            self::Discord => ['discord.gg', 'discord.com', 'www.discord.com'],
            self::Website, self::Other => null,
        };
    }

    /** @return array{string, string}|null what a bare username looks like and the address it belongs to */
    public function handle(): ?array
    {
        return match ($this) {
            self::Telegram => ['[A-Za-z0-9_]{3,32}', 'https://t.me/'],
            self::Whatsapp => ['\+?[0-9][0-9 ()-]{5,20}', 'https://wa.me/'],
            self::Instagram => ['[A-Za-z0-9._]{1,30}', 'https://instagram.com/'],
            self::Facebook => ['[A-Za-z0-9.]{3,50}', 'https://facebook.com/'],
            self::X => ['[A-Za-z0-9_]{1,15}', 'https://x.com/'],
            self::Vk => ['[A-Za-z0-9._]{2,32}', 'https://vk.com/'],
            self::Youtube => ['[\p{L}\p{N}._-]{3,30}', 'https://youtube.com/@'],
            self::Tiktok => ['[A-Za-z0-9._]{2,24}', 'https://tiktok.com/@'],
            self::Linkedin => ['[\p{L}\p{N}-]{3,100}', 'https://linkedin.com/in/'],
            self::Github => ['[A-Za-z0-9-]{1,39}', 'https://github.com/'],
            // A Discord username has no page; only the number of an account has one.
            self::Discord => ['[0-9]{17,20}', 'https://discord.com/users/'],
            self::Website, self::Other => null,
        };
    }
}
