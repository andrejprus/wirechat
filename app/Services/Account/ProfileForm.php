<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\View\ComponentAttributeBag;

/**
 * What the profile editor shows, in order. What is stored and how it is checked
 * stays with UserProfile and ProfileDetails.
 */
final class ProfileForm
{
    private const int BIO_LENGTH = 500;

    private const array PICKERS = [
        'occupation' => 'occupations',
        'interests' => 'interests',
        'country_code' => 'countries',
        'city' => 'cities',
        'timezone' => 'timezones',
    ];

    /**
     * @param  array<array-key, mixed>  $details  the form's values, empty when no optional field can be stored
     * @param  string  $uid  keeps the ids of several editors apart
     * @return list<array{key: string, title: string, note: ?string, fields: list<array<string, mixed>>}>
     */
    public static function sections(User $account, array $details, string $uid, MessageBag $errors): array
    {
        $optional = $details !== [];
        $name = [
            'name' => 'name',
            'type' => 'text',
            'id' => "wc-name-{$uid}",
            'errorKey' => 'name',
            'errorId' => "wc-name-error-{$uid}",
            'hintId' => "wc-hint-name-{$uid}",
            'label' => __('app::auth.fields.name'),
            'hint' => null,
            'attributes' => new ComponentAttributeBag([
                'wire:model' => 'name', 'name' => 'name', 'autocomplete' => 'name', 'autofocus' => true,
                'required' => true, 'maxlength' => 255, 'dusk' => 'settings-profile-name',
            ]),
        ];
        $email = ['name' => 'email', 'type' => 'email', 'errorKey' => 'email', 'label' => __('app::auth.fields.email'), 'value' => $account->email];

        $sections = [['account', null, $optional ? [$name, self::field('username', $details, $uid), $email] : [$name, $email]]];
        if ($optional) {
            $sections[] = ['about', __('account::profile.visibility'), self::fields(['bio', 'occupation', 'interests'], $details, $uid)];
            $sections[] = ['location', null, self::fields(['country_code', 'city'], $details, $uid)];
            $sections[] = ['preferences', null, self::fields(['locale', 'timezone'], $details, $uid)];
        }

        return array_map(fn (array $section): array => [
            'key' => $section[0],
            'title' => __('account::profile.section_'.$section[0]),
            'note' => $section[1],
            'fields' => array_map(fn (array $field): array => self::checked($field, $errors), $section[2]),
        ], $sections);
    }

    /**
     * The field with its error, and the control's attributes naming the hint and the error.
     *
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    private static function checked(array $field, MessageBag $errors): array
    {
        if ($field['type'] === 'email') {
            return [...$field, 'error' => ''];
        }

        $error = $errors->first($field['errorKey']);
        if (isset($field['attributes'])) {
            $described = implode(' ', array_filter([$error === '' ? null : $field['errorId'], $field['hint'] === null ? null : $field['hintId']]));
            $field['attributes'] = $field['attributes']->merge(array_filter([
                'aria-invalid' => $error === '' ? null : 'true',
                'aria-describedby' => $described,
            ]));
        }

        return [...$field, 'error' => $error];
    }

    /**
     * @param  list<string>  $names
     * @param  array<array-key, mixed>  $details
     * @return list<array<string, mixed>>
     */
    private static function fields(array $names, array $details, string $uid): array
    {
        return array_map(fn (string $name): array => self::field($name, $details, $uid), $names);
    }

    /**
     * @param  array<array-key, mixed>  $details
     * @return array<string, mixed>
     */
    private static function field(string $name, array $details, string $uid): array
    {
        $value = is_string($details[$name] ?? null) ? $details[$name] : '';
        $attributes = ['wire:model' => "details.{$name}", 'name' => $name];
        $field = [
            'name' => $name,
            'type' => 'text',
            'id' => "wc-{$name}-{$uid}",
            'errorKey' => "details.{$name}",
            'errorId' => "wc-details-{$name}-{$uid}",
            'hintId' => "wc-hint-{$name}-{$uid}",
            'label' => __('account::profile.'.$name),
            'hint' => null,
        ];

        if (isset(self::PICKERS[$name])) {
            return [...$field, 'type' => 'picker', 'picker' => self::picker($name, $value, $uid)];
        }

        if ($name === 'username') {
            $field['hint'] = __('account::profile.username_hint');
            $attributes += ['autocomplete' => 'username', 'autocapitalize' => 'none', 'spellcheck' => 'false', 'maxlength' => 64];
        }
        $field['attributes'] = new ComponentAttributeBag($attributes);

        return match ($name) {
            'bio' => [...$field, 'type' => 'textarea', 'max' => self::BIO_LENGTH, 'length' => mb_strlen($value)],
            'locale' => [...$field, 'type' => 'locale', 'languages' => SetLocale::LOCALES],
            default => $field,
        };
    }

    /** @return array{list: string, free: bool, multi: bool, value: string, label: string, flag: string, icon: string, iconPrefix: string, emoji: string} */
    private static function picker(string $name, string $value, string $uid): array
    {
        return [
            'list' => self::PICKERS[$name],
            'free' => in_array($name, ['city', 'occupation', 'interests'], true),
            'multi' => $name === 'interests',
            'value' => $value,
            // Printed with the page, so that a stored value never shows as its code first.
            'label' => ProfileOptions::label($name, $value),
            'flag' => $name === 'country_code' ? ProfileOptions::flag($value) : '',
            'icon' => $name === 'occupation' ? ProfileOptions::occupationIcon($value) : '',
            'iconPrefix' => $name === 'occupation' ? "wc-occupation-{$uid}-" : '',
            // For the chips drawn before the list is loaded.
            'emoji' => $name === 'interests' ? (string) json_encode(
                InterestCatalogue::emojisFor(array_values(array_filter(array_map(trim(...), explode(',', $value))))),
                JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT,
            ) : '',
        ];
    }
}
