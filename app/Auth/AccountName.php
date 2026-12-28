<?php

declare(strict_types=1);

namespace App\Auth;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A name is shown to others and written into letters: no links, and nothing that hides or reorders text. */
final class AccountName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('#://|www\.|[\p{Cc}\x{202A}-\x{202E}\x{2066}-\x{2069}]#iu', $value) !== 0) {
            $fail('app::auth.errors.name')->translate();
        }
    }
}
