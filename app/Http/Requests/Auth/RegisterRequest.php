<?php

namespace App\Http\Requests\Auth;

use App\Models\User;

class RegisterRequest extends AuthRequest
{
    /**
     * Throttles before validation, so invalid posts count too.
     */
    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->throttle('auth-register:'.$this->ip(), 5);

        parent::prepareForValidation();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ];
    }
}
