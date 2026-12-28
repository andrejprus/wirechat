<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ProfileDetails
{
    public static function available(): bool
    {
        return Schema::hasTable('user_profiles');
    }

    /** The language middleware and footer share only the table check, never account data. */
    public static function availableForDisplay(Request $request): bool
    {
        $connection = Schema::getConnection();
        $key = self::class.':'.spl_object_id($connection).':'.$connection->getDatabaseName().':'.$connection->getTablePrefix();

        if (! $request->attributes->has($key)) {
            $request->attributes->set($key, self::available());
        }

        return $request->attributes->getBoolean($key);
    }

    public static function form(?UserProfile $profile): array
    {
        $fields = $profile?->only(UserProfile::FIELDS) ?? array_fill_keys(UserProfile::FIELDS, '');
        $fields['interests'] = implode(', ', $profile->interests ?? []);
        foreach (array_keys(ProfileBackground::LISTS) as $list) {
            $fields[$list] = ProfileBackground::encode($profile?->{$list});
        }
        $fields['marital_status'] = (string) $profile?->marital_status;

        return $fields;
    }

    /** The only fields accepted by the form. Never use a client-supplied owner or row id. */
    public static function validate(User $account, array $fields): array
    {
        $fields = Arr::only($fields, UserProfile::FIELDS);
        foreach ($fields as $key => $value) {
            if (is_string($value)) {
                $fields[$key] = trim($value) === '' ? null : trim($value);
            }
        }
        if (is_string($fields['username'] ?? null)) {
            $fields['username'] = strtolower(ltrim($fields['username'], '@'));
        }
        if (is_string($fields['country_code'] ?? null)) {
            $fields['country_code'] = strtoupper($fields['country_code']);
        }
        $labels = [];
        foreach (UserProfile::FIELDS as $key) {
            $labels['details.'.$key] = self::label($key);
        }
        $data = Validator::make(['details' => $fields], [
            'details.username' => ['bail', 'nullable', 'string', 'max:64', 'regex:/\A[a-z0-9][a-z0-9._-]{1,62}[a-z0-9]\z/',
                Rule::unique('user_profiles', 'username')->ignore($account->getKey(), 'user_id')],
            'details.city' => ['nullable', 'string', 'max:100'],
            'details.country_code' => ['nullable', 'string', 'regex:/\A[A-Z]{2}\z/'],
            'details.occupation' => ['nullable', 'string', 'max:120'],
            'details.bio' => ['nullable', 'string', 'max:500'],
            'details.locale' => ['nullable', 'string', Rule::in(array_keys(SetLocale::LOCALES))],
            'details.timezone' => ['nullable', 'string', 'timezone:all'],
            'details.interests' => ['nullable', 'string', 'max:300'],
            'details.education' => ['nullable', 'string', 'max:10000'],
            'details.workplaces' => ['nullable', 'string', 'max:10000'],
            'details.social_links' => ['nullable', 'string', 'max:10000'],
            'details.marital_status' => ['nullable', 'string', Rule::in(ProfileBackground::STATUSES)],
        ], [
            'regex' => __('account::profile.format'),
            'unique' => __('account::profile.taken'),
            'timezone' => __('account::profile.zone_error'),
            'in' => __('account::profile.format'),
        ], $labels)->validate()['details'] ?? [];

        if (isset($data['interests'])) {
            $data['interests'] = self::interests($data['interests']);
        }

        foreach (array_keys(ProfileBackground::LISTS) as $list) {
            if (array_key_exists($list, $data)) {
                $data[$list] = ProfileBackground::validate($list, $data[$list]);
            }
        }

        return $data;
    }

    public static function label(string $field): string
    {
        return __((isset(ProfileBackground::LISTS[$field]) || $field === 'marital_status' ? 'account::background.' : 'account::profile.').$field);
    }

    private const int INTERESTS = 20;

    private const int INTEREST_LENGTH = 50;

    /**
     * One entry per word however it is written in upper or lower case, and one
     * per suggested interest in whatever language it was chosen.
     *
     * @return list<string>
     */
    private static function interests(string $value): array
    {
        $words = [];
        foreach (explode(',', $value) as $interest) {
            $words[] = trim((string) preg_replace('/\s+/u', ' ', $interest));
        }
        $words = array_values(array_filter($words, fn (string $word): bool => $word !== ''));
        $entries = InterestCatalogue::entriesFor($words);

        $interests = [];
        foreach ($words as $interest) {
            $name = mb_strtolower($interest);
            $interests[$entries[$name] ?? $name] ??= $interest;
        }

        $problem = match (true) {
            count($interests) > self::INTERESTS => __('account::profile.too_many', ['max' => self::INTERESTS]),
            array_any($interests, fn (string $interest): bool => mb_strlen($interest) > self::INTEREST_LENGTH) => __('account::profile.too_long', ['max' => self::INTEREST_LENGTH]),
            default => null,
        };
        if ($problem !== null) {
            throw ValidationException::withMessages(['details.interests' => $problem]);
        }

        return array_values($interests);
    }
}
