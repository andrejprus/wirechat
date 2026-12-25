<?php

namespace App\Http\Requests\Auth;

class ResetPasswordRequest extends AuthRequest
{
    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->throttle('demo-reset:'.$this->ip(), 5);

        parent::prepareForValidation();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ];
    }
}
