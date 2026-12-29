<?php

namespace Wirechat\Wirechat\Support;

use Collator;
use Locale;
use ResourceBundle;

/** The countries of ISO 3166-1 as ICU knows them (ext-intl), named in the language of the reader. */
class Countries
{
    /** Regions ICU lists that are not countries. */
    private const array NOT_COUNTRIES = ['XA', 'XB', 'ZZ', 'EZ', 'UN', 'QO', 'EU'];

    /** @return list<string> */
    public static function codes(): array
    {
        static $codes;

        if ($codes === null) {
            $codes = [];
            foreach (ResourceBundle::create('en', 'ICUDATA-region')?->get('Countries') ?? [] as $code => $name) {
                if (preg_match('/\A[A-Z]{2}\z/', (string) $code) && ! in_array($code, self::NOT_COUNTRIES, true)) {
                    $codes[] = (string) $code;
                }
            }
        }

        return $codes;
    }

    /**
     * The known codes among the values, each once. Anything else is left out.
     *
     * @return list<string>
     */
    public static function normalize(mixed $values): array
    {
        $found = [];
        foreach (is_array($values) ? $values : [] as $value) {
            if (is_string($value) && in_array($code = strtoupper(trim($value)), self::codes(), true)) {
                $found[$code] = $code;
            }
        }
        sort($found);

        return $found;
    }

    public static function name(string $code): string
    {
        if (! preg_match('/\A[A-Z]{2}\z/', $code)) {
            return $code;
        }

        // ICU gives the code back where a language has no name for a country.
        foreach ([app()->getLocale(), 'en'] as $locale) {
            $name = (string) Locale::getDisplayRegion('-'.$code, $locale);
            if ($name !== '' && $name !== $code) {
                return $name;
            }
        }

        return $code;
    }

    /** The two regional indicator letters of a country code, drawn as its flag. */
    public static function flag(string $code): string
    {
        return preg_match('/\A[A-Z]{2}\z/', $code)
            ? mb_chr(0x1F1E6 + ord($code[0]) - ord('A')).mb_chr(0x1F1E6 + ord($code[1]) - ord('A'))
            : '';
    }

    /**
     * Every country, in the alphabet of the reader. "note" is the English name,
     * searched so that it finds the country in every language.
     *
     * @return list<array{value: string, label: string, note: string, flag: string}>
     */
    public static function options(): array
    {
        $options = array_map(fn (string $code): array => [
            'value' => $code,
            'label' => self::name($code),
            'note' => (string) Locale::getDisplayRegion('-'.$code, 'en'),
            'flag' => self::flag($code),
        ], self::codes());
        $collator = new Collator(app()->getLocale());
        usort($options, fn (array $a, array $b): int => (int) $collator->compare($a['label'], $b['label']));

        return $options;
    }

    /** @param  list<string>  $codes */
    public static function names(array $codes): string
    {
        $names = array_map(self::name(...), $codes);
        (new Collator(app()->getLocale()))->sort($names);

        return implode(', ', $names);
    }

    /** The name of a country after its flag. An unknown or empty code gets no flag. */
    public static function label(string $code): string
    {
        return in_array($code, self::codes(), true) ? self::flag($code).' '.self::name($code) : self::name($code);
    }

    /**
     * Each code with its label, in the alphabet of the names, not of the flags.
     *
     * @param  iterable<mixed>  $codes
     * @return array<string, string>
     */
    public static function choices(iterable $codes): array
    {
        $names = [];
        foreach ($codes as $code) {
            if (is_string($code) && $code !== '') {
                $names[$code] = self::name($code);
            }
        }
        (new Collator(app()->getLocale()))->asort($names);

        $labels = [];
        foreach (array_keys($names) as $code) {
            $labels[$code] = self::label($code);
        }

        return $labels;
    }

    /** @param  list<string>  $codes */
    public static function labels(array $codes): string
    {
        return implode(', ', self::choices($codes));
    }
}
