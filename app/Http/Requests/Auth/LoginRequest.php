<?php

namespace App\Http\Requests\Auth;

/**
 * Sign-in attempts are throttled by the controller: only valid input counts.
 */
class LoginRequest extends AuthRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }
}
