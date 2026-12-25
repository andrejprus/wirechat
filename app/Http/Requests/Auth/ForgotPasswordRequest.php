<?php

namespace App\Http\Requests\Auth;

class ForgotPasswordRequest extends AuthRequest
{
    /**
     * Throttles before validation, so invalid posts count too.
     */
    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->throttle('auth-forgot:'.$this->ip(), 5);

        parent::prepareForValidation();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }
}
