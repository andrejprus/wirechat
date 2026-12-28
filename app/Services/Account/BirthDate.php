<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The birth date of an account, kept encrypted. It is what the account says, not
 * a verified age. An account sets it once; afterwards only an administrator
 * corrects it.
 */
final class BirthDate
{
    private const string EARLIEST = '1900-01-01';

    /** Null when there is none, or what is stored cannot be read: no age is assumed. */
    public static function of(User $account): ?CarbonImmutable
    {
        try {
            $value = $account->profile?->birth_date;
        } catch (DecryptException $failure) {
            report($failure);

            return null;
        }

        return is_string($value) ? (CarbonImmutable::createFromFormat('!Y-m-d', $value) ?: null) : null;
    }

    /** A date that exists, not before 1900 and not in the future. */
    public static function validate(mixed $value, string $field): string
    {
        $data = Validator::make(['date' => $value], [
            'date' => ['bail', 'required', 'string', 'date_format:Y-m-d', 'after_or_equal:'.self::EARLIEST, 'before:today'],
        ], [
            'required' => __('account::birth.invalid'),
            'string' => __('account::birth.invalid'),
            'date_format' => __('account::birth.invalid'),
            'after_or_equal' => __('account::birth.invalid'),
            'before' => __('account::birth.invalid'),
        ]);

        if ($data->fails()) {
            throw ValidationException::withMessages([$field => $data->errors()->first('date')]);
        }

        return $value;
    }

    /** The account's own choice: refused when a date is already there. */
    public static function set(User $account, mixed $value, string $field): void
    {
        $date = self::validate($value, $field);

        DB::transaction(function () use ($account, $date, $field): void {
            $profile = $account->profile()->firstOrCreate();

            if ($profile->newQuery()->whereKey($profile->getKey())->whereNull('birth_date')->toBase()->doesntExist()) {
                throw ValidationException::withMessages([$field => __('account::birth.already_set')]);
            }

            $profile->forceFill(['birth_date' => $date])->save();
        });

        $account->unsetRelation('profile');
    }
}
