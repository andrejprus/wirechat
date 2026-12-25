<?php

namespace App\Http\Requests\Auth;

class ForgotPasswordRequest extends AuthRequest
{
    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->throttle('demo-forgot:'.$this->ip(), 5);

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
