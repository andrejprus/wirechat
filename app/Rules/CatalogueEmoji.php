<?php

namespace Wirechat\Wirechat\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Wirechat\Wirechat\Support\EmojiCatalog;

/**
 * One emoji of the picker and no other. The catalogue's own form of it, which is
 * what gets stored, comes from EmojiCatalog::canonical().
 */
final class CatalogueEmoji implements ValidationRule
{
    public function __construct(private readonly string $message) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (EmojiCatalog::canonical($value) === null) {
            $fail(__($this->message));
        }
    }
}
