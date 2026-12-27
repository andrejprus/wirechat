<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

/** Local classifieds. Each item, its seller and its illustration appear together exactly once. */
final class Marketplace
{
    /** @return array<string,array{int, list<array{string,string}>}> */
    private static function listings(): array
    {
        static $listings = null;
        if ($listings !== null) {
            return $listings;
        }
        $file = __DIR__.'/Projects/listings.ru.txt';
        Dataset::ensure(is_file($file) && is_readable($file), 'Missing marketplace listings.');
        $entries = [];
        foreach (preg_split('/\R\h*\R/u', trim(file_get_contents($file))) as $paragraph) {
            $lines = preg_split('/\R/u', $paragraph);
            $header = array_shift($lines);
            Dataset::ensure((bool) preg_match('/^([a-z-]+) ([1-9])$/D', $header, $match) && ! isset($entries[$match[1]])
                && count($lines) === 8, "Invalid listing {$header}.");
            $turns = [];
            foreach ($lines as $k => $line) {
                Dataset::ensure((bool) preg_match('/^([ABC]) (\S.*)$/u', $line, $turn)
                    && ($k > 2 || $turn[1] === ($k === 2 ? 'B' : 'A')), "Invalid speaker for {$header} at {$k}.");
                $turns[] = [$turn[1], $turn[2]];
            }
            $entries[$match[1]] = [(int) $match[2], $turns];
        }

        return $listings = $entries;
    }

    /** @return list<string> */
    public static function photos(): array
    {
        return array_map(fn ($slug) => "10/listing-{$slug}.jpg", array_keys(self::listings()));
    }

    /** Fit individual ads between the group project and recent sale without moving existing callbacks. */
    public static function schedule(Directory $directory, array $members, int $episodes, array $reserved): array
    {
        $spec = $directory->spec;
        if (! ($spec->locales['ru'] ?? 0) || $episodes <= 7) {
            return [];
        }
        $photos = $spec->usesBundledScenes();
        $available = array_diff($members, [1, 2, 16, 20]);
        $sellers = array_filter($available, fn ($id) => $directory->people[$id]['city'] === 'Vilnius');
        sort($members);
        $items = self::listings();
        $count = min(count($items), count($sellers), intdiv($episodes - 6 - count($reserved), 2));
        $result = [];
        foreach (array_slice($items, 0, $count, true) as $slug => [$interest, $turns]) {
            $scores = [];
            foreach ($members as $id) {
                $scores[$id] = $spec->number("listing/{$slug}/{$id}", 100)
                    + (in_array($interest, $directory->topics($id), true) ? 80 : 0)
                    + ($directory->people[$id]['city'] === 'Vilnius' ? 45 : 0);
            }
            arsort($scores, SORT_NUMERIC);
            $ranked = array_keys($scores);
            $seller = array_values(array_intersect($ranked, $sellers))[0];
            $sellers = array_diff($sellers, [$seller]);
            [$buyer, $other] = array_values(array_diff($ranked, [$seller]));
            $cast = ['A' => $seller, 'B' => $buyer, 'C' => $other];
            $rows = [];
            foreach ($turns as $k => [$letter, $body]) {
                $person = $cast[$letter];
                $reply = match (true) {
                    $k === 2 => $photos ? 1 : 0,
                    ($k === 3 || $k === 6) && $person !== $rows[$k - 1][0] => $k - 1,
                    default => null,
                };
                $rows[] = $k === 1 && $photos ? [$seller, null, null, "album/listing-{$slug}.jpg"] : [$person, $body, $reply];
            }
            $position = intdiv((count($result) + 1) * ($episodes - 6), $count + 1);
            while (isset($reserved[$position]) || isset($result[$position])) {
                $position++;
            }
            if ($position < $episodes - 6) {
                $result[$position] = ["listing/{$slug}", $rows, 'ru'];
            }
        }

        return $result;
    }
}
