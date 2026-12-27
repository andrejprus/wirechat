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
            $labels['details.'.$key] = __('account::profile.'.$key);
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
        ], [
            'regex' => __('account::profile.format'),
            'unique' => __('account::profile.taken'),
            'timezone' => __('account::profile.zone_error'),
            'in' => __('account::profile.format'),
        ], $labels)->validate()['details'] ?? [];

        if (isset($data['interests'])) {
            $data['interests'] = array_values(array_unique(array_filter(array_map(trim(...), explode(',', $data['interests'])))));
        }

        return $data;
    }
}
