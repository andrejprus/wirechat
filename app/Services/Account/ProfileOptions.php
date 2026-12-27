<?php

declare(strict_types=1);

namespace App\Services\Account;

use DateTimeImmutable;
use DateTimeZone;
use IntlDateFormatter;
use IntlException;
use Locale;
use ResourceBundle;

/**
 * The choices offered by the profile form, in the language of the reader. All of
 * them come from ICU, the language files or a list shipped with the application.
 */
final class ProfileOptions
{
    public const array LISTS = ['timezones', 'countries', 'cities', 'occupations', 'interests'];

    /** @return list<array{value: string, label: string, note?: string, group?: string, flag?: string}> */
    public static function list(string $list, string $country = ''): array
    {
        return match ($list) {
            'timezones' => self::timezones(),
            'countries' => self::countries(),
            'cities' => self::plain(self::cities($country)),
            'occupations' => self::plain(self::words('occupations')),
            'interests' => self::plain(self::words('interest_options')),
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

    public static function country(string $code): string
    {
        $name = preg_match('/\A[A-Z]{2}\z/', $code) ? Locale::getDisplayRegion('-'.$code, app()->getLocale()) : '';

        return $name === '' ? $code : $name;
    }

    /** The two regional indicator letters of a country code, drawn as its flag. */
    public static function flag(string $code): string
    {
        return preg_match('/\A[A-Z]{2}\z/', $code)
            ? mb_chr(0x1F1E6 + ord($code[0]) - ord('A')).mb_chr(0x1F1E6 + ord($code[1]) - ord('A'))
            : '';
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
        try {
            $formatter = new IntlDateFormatter(app()->getLocale(), IntlDateFormatter::NONE, IntlDateFormatter::NONE, $zone, null, 'VVV');
            $city = $formatter->format(0);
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
    private static function words(string $key): array
    {
        return array_values((array) __('account::options.'.$key));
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
