<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Closure;
use Illuminate\Support\Facades\Validator;

trait ValidatesGroupPassword
{
    /** What is wrong with a password about to be set, or null. */
    protected function groupPasswordProblem(#[\SensitiveParameter] mixed $password): ?string
    {
        $validator = Validator::make(['password' => $password], ['password' => [
            'bail', 'required', 'string', 'min:4',
            // bcrypt reads no more than 72 bytes.
            static function (string $attribute, mixed $value, Closure $fail): void {
                if (strlen($value) > 72) {
                    $fail(__('wirechat::group_password.max'));
                }
            },
        ]], [
            'password.required' => __('wirechat::group_password.required'),
            'password.string' => __('wirechat::group_password.required'),
            'password.min' => __('wirechat::group_password.min'),
        ]);

        return $validator->fails() ? $validator->errors()->first('password') : null;
    }
}
