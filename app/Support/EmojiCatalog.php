<?php

namespace Wirechat\Wirechat\Support;

/**
 * The emoji the picker offers, and no others: what every field that holds one chosen
 * emoji accepts. The list is read only when such a value is checked.
 */
final class EmojiCatalog
{
    private const string LIST = __DIR__.'/../../resources/emoji/catalog.php';

    /**
     * The catalogue's own form of one emoji of the picker, with or without U+FE0F;
     * null for anything else.
     */
    public static function canonical(mixed $value): ?string
    {
        /** @var array<string, string>|null $emoji */
        static $emoji;

        if (! is_string($value)) {
            return null;
        }

        $emoji ??= require self::LIST;

        return $emoji[str_replace("\u{FE0F}", '', $value)] ?? null;
    }
}
