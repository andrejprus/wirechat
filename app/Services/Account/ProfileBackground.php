<?php

declare(strict_types=1);

namespace App\Services\Account;

use Illuminate\Validation\ValidationException;

/**
 * The optional entries of a profile: education, places of work, links to other
 * networks and the marital status. The form carries each list as one JSON text.
 * What is stored are keys, never words of one language.
 */
final class ProfileBackground
{
    /** List => how many entries it takes. */
    public const array LISTS = ['education' => 5, 'workplaces' => 5, 'social_links' => 8];

    public const array LEVELS = ['school', 'vocational', 'incomplete_higher', 'bachelor', 'master', 'doctorate', 'courses'];

    public const array STATUSES = ['single', 'relationship', 'engaged', 'married', 'civil_partnership', 'complicated', 'separated', 'divorced', 'widowed'];

    private const int TEXT = 120;

    private const int FIRST_YEAR = 1940;

    /** A graduation may lie ahead. */
    private const int STUDY_AHEAD = 8;

    /**
     * The stored entries as the form's text.
     *
     * @param  list<array<string, mixed>>|null  $rows
     */
    public static function encode(?array $rows): string
    {
        return $rows ? (string) json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
    }

    /**
     * The entries of a form's text, whatever it holds.
     *
     * @return list<array<array-key, mixed>>
     */
    public static function decode(mixed $text): array
    {
        $rows = is_string($text) && $text !== '' ? json_decode($text, true, 3) : null;

        return is_array($rows) ? array_values(array_filter($rows, is_array(...))) : [];
    }

    /**
     * The checked entries of one list. An entry left empty is dropped.
     *
     * @return list<array<string, mixed>>|null
     */
    public static function validate(string $list, ?string $text): ?array
    {
        if ($text === null) {
            return null;
        }

        $rows = json_decode($text, true, 3);
        if (! is_array($rows) || ! array_is_list($rows)) {
            self::refuse($list, __('account::profile.format'));
        }

        $entries = [];
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                self::refuse($list, __('account::profile.format'));
            }

            $fail = static fn (string $problem): never => self::refuse($list, __('account::background.entry', ['number' => $index + 1]).' '.__('account::background.errors.'.$problem));
            $entry = match ($list) {
                'education' => self::education($row, $fail),
                'workplaces' => self::workplace($row, $fail),
                default => self::link($row, $fail),
            };

            if ($entry !== null) {
                $entries[] = $entry;
            }
        }

        if (count($entries) > self::LISTS[$list]) {
            self::refuse($list, __('account::background.errors.too_many', ['max' => self::LISTS[$list]]));
        }

        return $entries === [] ? null : $entries;
    }

    /**
     * The rows of the info panel for one list.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{label: string, value: string, icon: array{path: string, hue: int, chroma: float}, url?: string}>
     */
    public static function details(string $list, array $rows): array
    {
        return array_map(static fn (array $row): array => match ($list) {
            'education' => [
                'label' => __('account::background.education'),
                'value' => self::lines([
                    [__('account::background.levels.'.($row['level'] ?? '')), $row['institution'] ?? null],
                    [$row['study'] ?? null, $row['year'] ?? null],
                ]),
                'icon' => ProfileIcons::of((string) ($row['level'] ?? '')),
            ],
            'workplaces' => [
                'label' => __('account::background.workplaces'),
                'value' => self::lines([
                    [$row['position'] ?? null, $row['company'] ?? null],
                    [$row['city'] ?? null, self::period($row)],
                ]),
                'icon' => ProfileIcons::of('work'),
            ],
            default => [
                'label' => self::network((string) ($row['network'] ?? '')),
                'value' => (string) preg_replace('~\Ahttps://(www\.)?~', '', rtrim((string) ($row['url'] ?? ''), '/')),
                'icon' => ProfileIcons::of((string) ($row['network'] ?? '')),
                'url' => (string) ($row['url'] ?? ''),
            ],
        }, $rows);
    }

    /**
     * The entries of one list as the info panel shows them: under the heading of
     * the list, what was studied or done first and the rest on one line under it.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{section: string, label: string, value: string, icon: array{path: string, hue: int, chroma: float}, url?: string}>
     */
    public static function cards(string $list, array $rows): array
    {
        $section = __('account::background.'.$list);

        if ($list === 'social_links') {
            return array_map(static fn (array $link): array => ['section' => $section] + $link, self::details($list, $rows));
        }

        return array_map(static function (array $row) use ($list, $section): array {
            [$title, $place, $rest, $icon] = $list === 'education'
                ? [$row['institution'] ?? null, __('account::background.levels.'.($row['level'] ?? '')), [$row['study'] ?? null, $row['year'] ?? null], (string) ($row['level'] ?? '')]
                : [$row['position'] ?? null, (string) ($row['company'] ?? ''), [$row['city'] ?? null, self::period($row)], 'work'];
            // An education leads with the institution, a job with the position. Without
            // one, the level or the company leads and is not repeated below.
            $below = array_filter([$title === null ? null : $place, ...$rest]);

            return [
                'section' => $section,
                'label' => implode(' · ', $below),
                'value' => (string) ($title ?? $place),
                'icon' => ProfileIcons::of($icon),
            ];
        }, $rows);
    }

    /** One line of text for the administration. */
    public static function summary(string $list, mixed $text): string
    {
        return implode('; ', array_map(
            static fn (array $row): string => str_replace("\n", ', ', $row['url'] ?? $row['value']),
            self::details($list, self::decode($text)),
        ));
    }

    public static function network(string $network): string
    {
        return SocialLinks::NAMES[$network] ?? __('account::background.networks.'.$network);
    }

    /** @return list<array{value: string, label: string, icon: array{path: string, hue: int, chroma: float}}> */
    public static function levels(): array
    {
        return self::choices(self::LEVELS, static fn (string $level): string => __('account::background.levels.'.$level));
    }

    /** @return list<array{value: string, label: string, icon: array{path: string, hue: int, chroma: float}}> */
    public static function statuses(): array
    {
        return self::choices(self::STATUSES, static fn (string $status): string => __('account::background.statuses.'.$status));
    }

    /** @return list<array{value: string, label: string, icon: array{path: string, hue: int, chroma: float}}> */
    public static function networks(): array
    {
        return self::choices(SocialLinks::NETWORKS, self::network(...));
    }

    public static function latestYear(string $list): int
    {
        return (int) now()->format('Y') + ($list === 'education' ? self::STUDY_AHEAD : 0);
    }

    public static function firstYear(): int
    {
        return self::FIRST_YEAR;
    }

    /**
     * @param  list<string>  $values
     * @param  callable(string): string  $label
     * @return list<array{value: string, label: string, icon: array{path: string, hue: int, chroma: float}}>
     */
    private static function choices(array $values, callable $label): array
    {
        return array_map(static fn (string $value): array => ['value' => $value, 'label' => $label($value), 'icon' => ProfileIcons::of($value)], $values);
    }

    /** @param list<list<mixed>> $lines */
    private static function lines(array $lines): string
    {
        return implode("\n", array_filter(array_map(static fn (array $parts): string => implode(' · ', array_filter($parts)), $lines)));
    }

    /** @param array<string, mixed> $row */
    private static function period(array $row): ?string
    {
        $from = $row['from'] ?? null;
        $to = ($row['current'] ?? false) ? __('account::background.now') : ($row['to'] ?? null);

        return implode(' – ', array_filter([$from, $to])) ?: null;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @param  callable(string): never  $fail
     * @return array<string, mixed>|null
     */
    private static function education(array $row, callable $fail): ?array
    {
        $entry = array_filter([
            'level' => self::text($row, 'level', $fail),
            'institution' => self::text($row, 'institution', $fail),
            'study' => self::text($row, 'study', $fail),
            'year' => self::year($row, 'year', self::latestYear('education'), $fail),
        ], static fn (mixed $value): bool => $value !== null);

        if ($entry === []) {
            return null;
        }

        if (! in_array($entry['level'] ?? null, self::LEVELS, true)) {
            $fail('level');
        }

        return $entry;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @param  callable(string): never  $fail
     * @return array<string, mixed>|null
     */
    private static function workplace(array $row, callable $fail): ?array
    {
        $latest = self::latestYear('workplaces');
        $current = ($row['current'] ?? false) === true;
        $entry = array_filter([
            'company' => self::text($row, 'company', $fail),
            'position' => self::text($row, 'position', $fail),
            'city' => self::text($row, 'city', $fail),
            'from' => self::year($row, 'from', $latest, $fail),
            'to' => $current ? null : self::year($row, 'to', $latest, $fail),
            'current' => $current ?: null,
        ], static fn (mixed $value): bool => $value !== null);

        if ($entry === []) {
            return null;
        }

        if (! isset($entry['company'])) {
            $fail('company');
        }

        if (isset($entry['from'], $entry['to']) && $entry['from'] > $entry['to']) {
            $fail('period');
        }

        return $entry;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @param  callable(string): never  $fail
     * @return array{network: string, url: string}|null
     */
    private static function link(array $row, callable $fail): ?array
    {
        $network = self::text($row, 'network', $fail);
        $value = self::text($row, 'url', $fail, SocialLinks::LENGTH);

        if ($value === null) {
            return null;
        }

        if (! in_array($network, SocialLinks::NETWORKS, true)) {
            $fail('network');
        }

        $url = SocialLinks::normalise($network, $value);

        return $url === null ? $fail('url') : ['network' => $network, 'url' => $url];
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @param  callable(string): never  $fail
     */
    private static function text(array $row, string $key, callable $fail, int $length = self::TEXT): ?string
    {
        $value = $row[$key] ?? null;
        if ($value !== null && ! is_string($value)) {
            $fail('text');
        }

        $value = trim((string) preg_replace('/[\p{Cc}\p{Zl}\p{Zp}\s]+/u', ' ', (string) $value));
        if (mb_strlen($value) > $length) {
            $fail('text');
        }

        return $value === '' ? null : $value;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @param  callable(string): never  $fail
     */
    private static function year(array $row, string $key, int $latest, callable $fail): ?int
    {
        $value = $row[$key] ?? null;
        if ($value === null || $value === '') {
            return null;
        }

        $year = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => self::FIRST_YEAR, 'max_range' => $latest]]);

        return $year === false ? $fail('year') : $year;
    }

    private static function refuse(string $list, string $message): never
    {
        throw ValidationException::withMessages(['details.'.$list => $message]);
    }
}
