<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Wirechat\Wirechat\Services\Privacy;

/**
 * How others may find an account: by its whole e-mail address and by its whole
 * phone number. The number is optional, unverified and never shown to others,
 * so it is used for nothing but this search.
 */
final class Discovery
{
    public const array SETTINGS = ['hide_phone', 'hide_email'];

    private const array DEFAULTS = ['hide_phone' => true, 'hide_email' => false];

    /** Different numbers one account may look up: limit => seconds. */
    private const array LOOKUPS = [10 => 3600, 30 => 86400];

    private const int CHANGES_PER_DAY = 5;

    private static ?bool $available = null;

    public static function available(): bool
    {
        return self::$available ??= Schema::hasTable('account_discovery');
    }

    /** @return array<string, bool> */
    public function settings(User $account): array
    {
        $stored = (array) DB::table('account_discovery')->where('user_id', $account->getKey())->first();

        return array_combine(self::SETTINGS, array_map(
            static fn (string $key): bool => (bool) ($stored[$key] ?? self::DEFAULTS[$key]),
            self::SETTINGS,
        ));
    }

    public function set(User $account, string $setting, bool $on): void
    {
        abort_unless(in_array($setting, self::SETTINGS, true), 422);

        DB::table('account_discovery')->updateOrInsert(['user_id' => $account->getKey()], [$setting => $on]);
    }

    /**
     * The E.164 form of a whole international number, written with "+" or "00".
     * Anything else is null: a part of a number is never searched for, and no
     * country code is guessed.
     */
    public static function normalise(string $input): ?string
    {
        $input = trim($input);
        if (strlen($input) > 40 || preg_match('~\A(?:\+|00)[\d\p{Zs}\p{Pd}().\/]+\z~u', $input) !== 1) {
            return null;
        }
        // "+44 (0) 20": the trunk zero is not part of the international number.
        $digits = (string) preg_replace('/\D+/', '', (string) preg_replace('/\(\s*0\s*\)/', '', $input));
        if (str_starts_with($input, '00')) {
            $digits = substr($digits, 2);
        }

        return preg_match('/\A[1-9]\d{7,14}\z/', $digits) === 1 ? '+'.$digits : null;
    }

    /**
     * The dialling code of a country, for the hint; empty where unknown.
     * Data of GeoNames (countryInfo.txt), see app/data/dialling.json.
     */
    public static function diallingCode(string $country): string
    {
        $codes = (array) json_decode((string) file_get_contents(dirname(__DIR__, 2).'/data/dialling.json'), true);

        return (string) ($codes[$country] ?? '');
    }

    public function phone(User $account): string
    {
        $stored = DB::table('account_discovery')->where('user_id', $account->getKey())->value('phone');
        if ($stored === null) {
            return '';
        }

        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException $exception) {
            report($exception);

            return '';
        }
    }

    /**
     * Stores, changes or removes the account's number.
     *
     * @throws ValidationException under the given field
     */
    public function savePhone(User $account, mixed $input, string $field): string
    {
        $input = is_string($input) ? trim($input) : null;
        $phone = $input === null || $input === '' ? null : self::normalise($input);
        if ($input === null || ($input !== '' && $phone === null)) {
            throw ValidationException::withMessages([$field => __('account::discovery.phone.format')]);
        }

        if (($phone ?? '') === $this->phone($account)) {
            return $phone ?? '';
        }

        // Removing a number is never refused.
        if ($phone !== null) {
            $key = 'phone-changes:'.$account->getKey();
            if (RateLimiter::tooManyAttempts($key, self::CHANGES_PER_DAY)) {
                throw ValidationException::withMessages([$field => __('account::discovery.phone.too_many')]);
            }
            RateLimiter::hit($key, 86400);
        }

        DB::table('account_discovery')->updateOrInsert(['user_id' => $account->getKey()], [
            'phone' => $phone === null ? null : Crypt::encryptString($phone),
            'phone_index' => $phone === null ? null : self::index($phone),
        ]);

        return $phone ?? '';
    }

    /** The account a search for a whole phone number finds, if any. */
    public function findByPhone(string $needle, User $viewer): ?int
    {
        $phone = self::available() ? self::normalise($needle) : null;
        if ($phone === null) {
            return null;
        }

        $index = self::index($phone);
        if (! $this->mayLookUp($viewer, $index)) {
            return null;
        }

        // Every claim counts, hidden ones too: an impostor must not stand in for the owner.
        $claims = DB::table('account_discovery')->where('phone_index', $index)->limit(2)->get(['user_id', 'hide_phone']);
        if ($claims->count() !== 1 || $claims[0]->hide_phone) {
            return null;
        }

        $found = User::query()->find($claims[0]->user_id);

        return $found === null || $found->is($viewer) || app(Privacy::class)->blocked($viewer, $found)
            ? null : (int) $found->getKey();
    }

    /** The accounts that their e-mail address does not find. */
    public function hiddenFromEmailSearch(): Builder
    {
        return DB::table('account_discovery')->where('hide_email', true)->select('user_id');
    }

    /**
     * A search runs again on every render and when a result is chosen, so it is
     * the different numbers that are counted, not the searches.
     */
    private function mayLookUp(User $viewer, string $index): bool
    {
        $seen = 'phone-lookup:'.$viewer->getKey().':'.$index;
        if (Cache::has($seen)) {
            return true;
        }

        foreach (self::LOOKUPS as $limit => $seconds) {
            if (RateLimiter::tooManyAttempts("phone-lookups-{$seconds}:{$viewer->getKey()}", $limit)) {
                return false;
            }
        }
        foreach (self::LOOKUPS as $seconds) {
            RateLimiter::hit("phone-lookups-{$seconds}:{$viewer->getKey()}", $seconds);
        }
        Cache::put($seen, true, 3600);

        return true;
    }

    /** The blind index: the same number always gives the same value, and it cannot be read back. */
    private static function index(string $phone): string
    {
        return hash_hmac('sha256', 'phone|'.$phone, (string) config('app.key'));
    }
}
