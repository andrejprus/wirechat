<?php

namespace Workbench\App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

abstract class AuthController extends Controller
{
    /**
     * Counts one attempt and refuses with a form error once the limit is reached.
     */
    protected function throttle(string $key, int $maxAttempts): void
    {
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            throw ValidationException::withMessages([
                'throttle' => __('demo::auth.errors.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        RateLimiter::hit($key);
    }

    /**
     * Stores the address the way it is looked up: trimmed and in lower case.
     */
    protected function normalizeEmail(Request $request): void
    {
        if (is_string($email = $request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }
    }

    /**
     * @param  array<string, array<int, mixed>>  $rules
     * @return array<string, mixed>
     */
    protected function validateForm(Request $request, array $rules): array
    {
        return $request->validate($rules, trans('demo::auth.validation'), trans('demo::auth.attributes'));
    }
}
