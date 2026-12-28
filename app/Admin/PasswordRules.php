<?php

namespace App\Admin;

use App\Services\Admin\Settings;
use Closure;
use Illuminate\Validation\Rules\Password;

/** What a new password must have. Without saved settings: eight characters. */
class PasswordRules
{
    /** @return list<mixed> */
    public static function rules(): array
    {
        $settings = app(Settings::class);
        $password = Password::min(max(8, (int) $settings->get('password.min', 8)));

        if ($settings->get('password.mixed_case', false)) {
            $password->mixedCase();
        }

        if ($settings->get('password.numbers', false)) {
            $password->numbers();
        }

        if ($settings->get('password.symbols', false)) {
            $password->symbols();
        }

        return ['required', 'string', $password, 'max:72', 'confirmed', static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && CommonPasswords::has($value)) {
                $fail('app::auth.errors.common_password')->translate();
            }
        }];
    }
}
