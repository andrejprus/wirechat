<?php

namespace App\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Time-based one-time passwords (RFC 6238), with single-use recovery codes. */
class TwoFactor
{
    private const string ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** The rate limiter's count of wrong codes, released by a new password or a reset. */
    public static function failuresKey(User $user): string
    {
        return 'two-factor-failed:'.$user->getKey();
    }

    public function enabled(User $user): bool
    {
        return Schema::hasTable('two_factor') && TwoFactorSecret::query()->where('user_id', $user->getKey())->scopes(['confirmed'])->exists();
    }

    /** The secret being set up; a new one unless one already waits for its first code. */
    public function begin(User $user): string
    {
        $row = DB::table('two_factor')->where('user_id', $user->getKey())->first();

        if ($row !== null && $row->confirmed_at === null) {
            return Crypt::decryptString($row->secret);
        }

        abort_if($row !== null, 409);
        $secret = '';

        for ($i = 0; $i < 32; $i++) {
            $secret .= self::ALPHABET[random_int(0, 31)];
        }

        DB::table('two_factor')->insert(['user_id' => $user->getKey(), 'secret' => Crypt::encryptString($secret), 'recovery_codes' => '[]']);

        return $secret;
    }

    /** @return list<string>|null the recovery codes, shown once; null when the code is wrong */
    public function confirm(User $user, string $code): ?array
    {
        if (! $this->accepts($user, $code, pending: true)) {
            return null;
        }

        $codes = array_map(static fn (): string => Str::lower(Str::random(5).'-'.Str::random(5)), range(1, 8));
        DB::table('two_factor')->where('user_id', $user->getKey())->update([
            'recovery_codes' => json_encode(array_map(static fn (string $plain): string => Hash::make($plain), $codes)),
            'confirmed_at' => now(),
        ]);

        return $codes;
    }

    /** A code of the app, or a recovery code, which is used up. */
    public function accepts(User $user, string $code, bool $pending = false): bool
    {
        $row = DB::table('two_factor')->where('user_id', $user->getKey())->first();

        if ($row === null || ($row->confirmed_at === null) !== $pending) {
            return false;
        }

        $code = trim($code);

        if (preg_match('/^\d{6}$/', $code) === 1) {
            $secret = Crypt::decryptString($row->secret);
            $now = intdiv(time(), 30);

            foreach ([$now - 1, $now, $now + 1] as $step) {
                // A code is good once.
                if ($step > (int) $row->last_step && hash_equals($this->code($secret, $step), $code)) {
                    DB::table('two_factor')->where('user_id', $user->getKey())->update(['last_step' => $step]);

                    return true;
                }
            }

            return false;
        }

        $hashes = json_decode($row->recovery_codes, true) ?: [];

        foreach ($hashes as $index => $hash) {
            if (Hash::check(Str::lower($code), $hash)) {
                unset($hashes[$index]);
                DB::table('two_factor')->where('user_id', $user->getKey())->update(['recovery_codes' => json_encode(array_values($hashes))]);

                return true;
            }
        }

        return false;
    }

    public function disable(User $user): void
    {
        DB::table('two_factor')->where('user_id', $user->getKey())->delete();
    }

    public function address(User $user, #[\SensitiveParameter] string $secret): string
    {
        $issuer = (string) config('app.name');

        return 'otpauth://totp/'.rawurlencode($issuer.':'.$user->email).'?secret='.$secret.'&issuer='.rawurlencode($issuer);
    }

    public function code(#[\SensitiveParameter] string $secret, int $step): string
    {
        $bits = '';

        foreach (str_split($secret) as $character) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $character)), 5, '0', STR_PAD_LEFT);
        }

        $key = implode('', array_map(static fn (string $byte): string => chr((int) bindec($byte)), str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8)));
        $hash = hash_hmac('sha1', pack('J', $step), $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $number = (unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF) % 1000000;

        return str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }
}
