<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * A form of the demo's sign-in pages: translated messages, and the email address
 * in the form it is looked up in.
 */
abstract class AuthRequest extends FormRequest
{
    use ThrottlesForms;

    /**
     * Runs before validation, so invalid posts count too.
     */
    protected function prepareForValidation(): void
    {
        $this->normalizeEmail();
    }

    /**
     * Stores the address the way it is looked up: trimmed and in lower case.
     */
    protected function normalizeEmail(): void
    {
        if (is_string($email = $this->input('email'))) {
            $email = Str::lower(trim($email));

            $this->merge(['email' => $email]);
            // A failed form is refilled from the application's request.
            request()->merge(['email' => $email]);
        }
    }

    #[\Override]
    public function messages(): array
    {
        return trans('demo::auth.validation');
    }

    #[\Override]
    public function attributes(): array
    {
        return trans('demo::auth.attributes');
    }
}
