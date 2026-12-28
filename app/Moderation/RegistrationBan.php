<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** An address, a mail domain or an IP that may not open an account. */
class RegistrationBan extends Model
{
    /** Banning one of these would shut out everybody who writes from it. */
    public const array PUBLIC_DOMAINS = [
        'gmail.com', 'googlemail.com', 'outlook.com', 'hotmail.com', 'live.com', 'msn.com', 'yahoo.com', 'icloud.com', 'me.com',
        'mail.ru', 'bk.ru', 'inbox.ru', 'list.ru', 'yandex.ru', 'ya.ru', 'yandex.com', 'ukr.net', 'proton.me', 'protonmail.com',
        'gmx.com', 'gmx.de', 'web.de', 'aol.com', 'zoho.com', 'qq.com', '163.com', '126.com', 'naver.com', 'daum.net',
        'inbox.lt', 'inbox.lv', 'one.lt', 'seznam.cz', 'wp.pl', 'o2.pl', 'interia.pl', 'orange.fr', 'free.fr', 'libero.it',
    ];

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = ['ends_at' => 'datetime'];

    public static function refuses(string $email, ?string $ip): bool
    {
        if (! Schema::hasTable('registration_bans')) {
            return false;
        }

        $email = mb_strtolower(trim($email));
        $domain = (string) substr((string) strrchr($email, '@'), 1);

        return self::query()
            ->where(fn (Builder $ends) => $ends->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->where(fn (Builder $match) => $match
                ->where(fn (Builder $one) => $one->where('kind', 'email')->where('value', $email))
                ->orWhere(fn (Builder $one) => $one->where('kind', 'domain')->where('value', $domain))
                ->orWhere(fn (Builder $one) => $one->where('kind', 'ip')->where('value', (string) $ip)))
            ->exists();
    }
}
