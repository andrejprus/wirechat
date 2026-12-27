<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Http\Middleware\SetLocale;

/**
 * The interests the profile form suggests. The stored value stays the plain name
 * in the language it was chosen in; the emoji is found again from that name.
 */
final class InterestCatalogue
{
    /** Shown beside a word of the user's own. */
    private const string OWN = '🏷️';

    /** @return list<array{value: string, label: string, note: string, group: string, emoji: string}> */
    public static function options(): array
    {
        $names = self::lines('names');
        $english = self::lines('names', 'en');
        $categories = self::lines('categories');

        $options = [];
        foreach (self::emojis() as $category => $emojis) {
            foreach ($emojis as $index => $emoji) {
                $name = (string) $names[$category][$index];
                $options[] = [
                    'value' => $name,
                    'label' => $name,
                    // Searched, not shown.
                    'note' => $english[$category][$index].' '.$categories[$category],
                    'group' => (string) $categories[$category],
                    'emoji' => $emoji,
                ];
            }
        }

        return $options;
    }

    /**
     * The catalogue entry behind each suggested name, the emoji standing for it:
     * each entry has its own. Words of the user's own are left out.
     *
     * @param  list<string>  $values
     * @return array<string, string> by the name in lower case
     */
    public static function entriesFor(array $values): array
    {
        return array_diff(self::emojisFor($values), [self::OWN]);
    }

    /**
     * The emoji of each given name, in whatever language it was chosen: the
     * reader's list is searched first, then English, then the others.
     *
     * @param  list<string>  $values
     * @return array<string, string> by the name in lower case
     */
    public static function emojisFor(array $values): array
    {
        $wanted = array_fill_keys(array_map(mb_strtolower(...), $values), self::OWN);
        $missing = $wanted;

        foreach (array_unique([app()->getLocale(), 'en', ...array_keys(SetLocale::LOCALES)]) as $locale) {
            if ($missing === []) {
                break;
            }
            $names = self::lines('names', $locale);
            foreach (self::emojis() as $category => $emojis) {
                foreach ($emojis as $index => $emoji) {
                    $name = mb_strtolower((string) ($names[$category][$index] ?? ''));
                    if (isset($missing[$name])) {
                        $wanted[$name] = $emoji;
                        unset($missing[$name]);
                    }
                }
            }
        }

        return $wanted;
    }

    /** @return array<string, list<string>> */
    private static function emojis(): array
    {
        static $emojis;

        return $emojis ??= require dirname(__DIR__, 2).'/data/interests.php';
    }

    private static function lines(string $key, ?string $locale = null): array
    {
        return (array) __('account::interests.'.$key, [], $locale);
    }
}
