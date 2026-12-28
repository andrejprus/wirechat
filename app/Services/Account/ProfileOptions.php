<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Http\Middleware\SetLocale;
use DateTimeImmutable;
use DateTimeZone;
use IntlDateFormatter;
use IntlException;
use Locale;
use ResourceBundle;
use Transliterator;

/**
 * The choices offered by the profile form, in the language of the reader. All of
 * them come from ICU, the language files or a list shipped with the application.
 */
final class ProfileOptions
{
    public const array LISTS = ['timezones', 'countries', 'cities', 'occupations', 'interests'];

    /** One per occupation, in the order of the lists in app/lang. */
    public const array OCCUPATION_ICONS = [
        'accountant', 'architect', 'artist', 'builder', 'chef', 'consultant', 'designer', 'developer', 'doctor', 'driver',
        'electrician', 'engineer', 'entrepreneur', 'farmer', 'journalist', 'lawyer', 'manager', 'marketing', 'nurse',
        'photographer', 'salesperson', 'student', 'teacher', 'translator',
        'actor', 'administrator', 'analyst', 'athlete', 'baker', 'barista', 'blogger', 'carpenter', 'cashier', 'cleaner',
        'coach', 'courier', 'dentist', 'economist', 'firefighter', 'florist', 'flight-attendant', 'freelancer', 'gardener',
        'hairdresser', 'jeweller', 'librarian', 'mechanic', 'musician', 'pharmacist', 'pilot', 'plumber', 'police-officer',
        'psychologist', 'estate-agent', 'retired', 'sailor', 'scientist', 'security-guard', 'tailor', 'veterinarian',
        'videographer', 'waiter', 'welder', 'writer',
    ];

    /** @return list<array{value: string, label: string, note?: string, group?: string, flag?: string, icon?: string, emoji?: string}> */
    public static function list(string $list, string $country = ''): array
    {
        return match ($list) {
            'timezones' => self::timezones(),
            'countries' => self::countries(),
            'cities' => self::plain(self::cities($country)),
            'occupations' => self::occupations(),
            'interests' => InterestCatalogue::options(),
            default => [],
        };
    }

    /** What the closed field shows for a stored value. */
    public static function label(string $field, string $value): string
    {
        return match (true) {
            $value === '' => '',
            $field === 'country_code' => self::country($value),
            $field === 'timezone' => self::zone($value),
            default => $value,
        };
    }

    /**
     * The time zone of a city, else of its country: of the capital where there
     * are several. A city without a country is looked for in all of them. Empty
     * where nothing is known. Data of GeoNames, see app/data.
     */
    public static function zoneFor(string $country, string $city = ''): string
    {
        $data = (array) json_decode((string) file_get_contents(dirname(__DIR__, 2).'/data/timezones.json'), true);
        $city = trim((string) preg_replace('/\s+/u', ' ', $city));

        return $country === '' ? self::zoneOfName($data, $city) : self::zoneIn($data, $country, $city);
    }

    private static function zoneIn(array $data, string $country, string $city): string
    {
        $zones = (array) ($data['cities'][$country] ?? []);
        foreach ($zones as $zone => $names) {
            if (in_array($city, $names, true)) {
                return $zone;
            }
        }
        // Typed by hand: case and marks do not count, unless it is a listed name.
        if ($zones !== [] && $city !== '' && ! in_array($city, self::cities($country), true)) {
            $typed = self::folded($city);
            foreach ($zones as $zone => $names) {
                if (in_array($typed, array_map(self::folded(...), $names), true)) {
                    return $zone;
                }
            }
        }

        return (string) ($data['countries'][$country] ?? '');
    }

    /**
     * The zone that the cities of this name share. Where they differ, the one of
     * the most populous: "names" holds the countries of such a name, largest first.
     */
    private static function zoneOfName(array $data, string $city): string
    {
        if ($city === '') {
            return '';
        }

        $lists = [];
        foreach (glob(dirname(__DIR__, 2).'/data/cities/*.json') ?: [] as $path) {
            $code = basename($path, '.json');
            $lists[$code] = self::cities($code);
        }
        $folded = null;
        // "New York" is listed as "New York City".
        foreach ([$city, $city.' City'] as $city) {
            $typed = self::folded($city);
            // Marks that were typed are meant: "San José" is not "San Jose". A name without
            // them may stand for either, so that the more populous can win.
            $found = $typed === mb_strtolower($city) ? [] : array_filter($lists, fn (array $names): bool => in_array($city, $names, true));
            if ($found === []) {
                // Each list is folded in one piece, which is much faster than name by name.
                $folded ??= array_map(fn (array $names): array => explode("\n", self::folded(implode("\n", $names))), $lists);
                $found = array_filter($folded, fn (array $names): bool => in_array($typed, $names, true));
            }
            if ($found !== []) {
                break;
            }
        }

        $zones = [];
        foreach (array_keys($found) as $code) {
            $zones[$code] = self::zoneIn($data, $code, $city);
        }
        if (count(array_unique($zones)) < 2) {
            return (string) reset($zones);
        }
        foreach ((array) ($data['names'][$typed] ?? []) as $code) {
            if (isset($zones[$code])) {
                return $zones[$code];
            }
        }

        return '';
    }

    public static function country(string $code): string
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
     * The icon of a stored occupation. It may have been chosen in another
     * language, so every list is searched: the reader's first, then English,
     * since one word may name two jobs ("Chef").
     */
    public static function occupationIcon(string $value): string
    {
        if ($value === '') {
            return '';
        }

        foreach (array_unique([app()->getLocale(), 'en', ...array_keys(SetLocale::LOCALES)]) as $locale) {
            $index = array_search(mb_strtolower($value), array_map(mb_strtolower(...), self::words('occupations', $locale)), true);
            if ($index !== false) {
                return self::OCCUPATION_ICONS[$index] ?? 'other';
            }
        }

        return 'other';
    }

    /** In the alphabet of the reader. @return list<array{value: string, label: string, icon: string}> */
    private static function occupations(): array
    {
        $occupations = array_map(
            fn (array $option, int $index): array => [...$option, 'icon' => self::OCCUPATION_ICONS[$index] ?? 'other'],
            $options = self::plain(self::words('occupations')),
            array_keys($options),
        );
        $collator = new \Collator(app()->getLocale());
        usort($occupations, fn (array $a, array $b): int => (int) $collator->compare($a['label'], $b['label']));

        return $occupations;
    }

    private static function folded(string $text): string
    {
        // Made once: making one for every name costs far more than folding it.
        static $folding;
        // Latin-ASCII also writes "ł", "đ" and "ø" without their strokes.
        $folding ??= Transliterator::create('NFD; [:Nonspacing Mark:] Remove; Latin-ASCII; Lower');

        return (string) $folding->transliterate($text);
    }

    private static function zone(string $zone): string
    {
        if (! in_array($zone, DateTimeZone::listIdentifiers(), true)) {
            return $zone;
        }

        return self::city($zone).' (UTC'.(new DateTimeImmutable('now', new DateTimeZone($zone)))->format('P').')';
    }

    private static function city(string $zone): string
    {
        // One per language serves all the zones: making one costs far more than moving it.
        static $formatters = [];
        $locale = app()->getLocale();

        try {
            $formatter = $formatters[$locale] ??= new IntlDateFormatter($locale, IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'UTC', null, 'VVV');
            $city = $formatter->setTimeZone($zone) ? $formatter->format(0) : null;
        } catch (IntlException) {
            // PHP may know a zone that the installed ICU does not know yet.
            $city = null;
        }

        return is_string($city) && $city !== '' && $city !== 'Unknown City' ? $city : str_replace('_', ' ', basename($zone));
    }

    /** @return list<array{value: string, label: string, note: string, group: string}> */
    private static function timezones(): array
    {
        $now = new DateTimeImmutable;
        $regions = [];
        foreach (['Africa' => '002', 'America' => '019', 'Antarctica' => 'AQ', 'Asia' => '142', 'Australia' => 'AU', 'Europe' => '150', 'Pacific' => '009'] as $key => $code) {
            $regions[$key] = Locale::getDisplayRegion('-'.$code, app()->getLocale());
        }

        $zones = [];
        foreach (DateTimeZone::listIdentifiers() as $zone) {
            $region = strstr($zone, '/', true) ?: $zone;
            $offset = $now->setTimezone(new DateTimeZone($zone))->format('P');
            $zones[] = [
                'value' => $zone,
                'label' => ($zone === 'UTC' ? 'UTC' : self::city($zone)).' (UTC'.$offset.')',
                // Searched, not shown: people also look a zone up by its identifier.
                'note' => str_replace('_', ' ', $zone),
                'group' => $regions[$region] ?? (is_string($ocean = __('account::options.oceans.'.$region)) && ! str_starts_with($ocean, 'account::') ? $ocean : $region),
            ];
        }

        return $zones;
    }

    /** @return list<array{value: string, label: string, note: string, flag: string}> */
    private static function countries(): array
    {
        $codes = [];
        foreach (ResourceBundle::create('en', 'ICUDATA-region')?->get('Countries') ?? [] as $code => $name) {
            if (preg_match('/\A[A-Z]{2}\z/', (string) $code) && ! in_array($code, ['XA', 'XB', 'ZZ', 'EZ', 'UN', 'QO', 'EU'], true)) {
                $codes[] = (string) $code;
            }
        }

        $countries = array_map(fn (string $code): array => [
            'value' => $code,
            'label' => self::country($code),
            // Searched, not shown: the English name finds the country in every language.
            'note' => (string) Locale::getDisplayRegion('-'.$code, 'en'),
            'flag' => self::flag($code),
        ], $codes);
        $collator = new \Collator(app()->getLocale());
        usort($countries, fn (array $a, array $b): int => (int) $collator->compare($a['label'], $b['label']));

        return $countries;
    }

    /** Largest first. Data of GeoNames, see app/data/cities. @return list<string> */
    private static function cities(string $country): array
    {
        $path = dirname(__DIR__, 2).'/data/cities/'.$country.'.json';

        return preg_match('/\A[A-Z]{2}\z/', $country) && is_file($path)
            ? (array) json_decode((string) file_get_contents($path), true)
            : [];
    }

    /** @return list<string> */
    private static function words(string $key, ?string $locale = null): array
    {
        return array_values((array) __('account::options.'.$key, [], $locale));
    }

    /**
     * @param  list<string>  $values
     * @return list<array{value: string, label: string}>
     */
    private static function plain(array $values): array
    {
        return array_map(fn (string $value): array => ['value' => $value, 'label' => $value], $values);
    }
}
