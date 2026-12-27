<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

/** Printable reference sheets in the shared language, with short checklists in the thread's own language. */
final class Handouts
{
    /** @return array<int,list<string>> */
    private static function sections(string $collection): array
    {
        static $cache = [];
        if (isset($cache[$collection])) {
            return $cache[$collection];
        }
        $path = __DIR__."/Handouts/{$collection}.txt";
        Dataset::ensure(is_file($path) && is_readable($path), "Missing {$collection} handouts.");
        $text = trim(file_get_contents($path));
        $sheets = $collection === 'sheets';
        Dataset::ensure($sheets ? ! preg_match('/[^\x20-\x7e\r\n]/', $text) : mb_check_encoding($text, 'UTF-8'),
            "Invalid encoding for {$collection}.");
        $sections = [];
        foreach (preg_split('/\R\h*\R/u', $text) as $page) {
            $lines = preg_split('/\R/u', $page);
            $topic = count($sections) + 1;
            Dataset::ensure(explode('|', $lines[0])[0] === (string) $topic && count($lines) === ($sheets ? 11 : 6),
                "Malformed section {$topic} in {$collection}.");
            if ($sheets) {
                foreach ([0, 2, 3, 4, 5, 6, 7] as $i) {
                    Dataset::ensure(substr_count($lines[$i], '|') === 2, "Expected three columns in sheet {$topic}, line {$i}.");
                }
            } else {
                $languages = [];
                foreach (array_slice($lines, 1) as $line) {
                    $locale = explode('|', $line)[0];
                    Dataset::ensure(isset(Dataset::LANGUAGES[$locale]) && ! isset($languages[$locale]) && substr_count($line, '|') === 5,
                        "Malformed or duplicate note {$locale} for topic {$topic}.");
                    $languages[$locale] = true;
                }
            }
            $sections[$topic] = $lines;
        }
        Dataset::ensure(count($sections) === 10, "Incomplete handouts in {$collection}.");

        return $cache[$collection] = $sections;
    }

    public static function check(): void
    {
        self::sections('sheets');
        self::sections('notes');
    }

    private static function vary(string $text, int $edition): string
    {
        return preg_replace_callback('/\[([^~\[\]]+)~([^~\[\]]+)\]/u', static function ($pair) use (&$edition) {
            $choice = $edition & 1;
            $edition >>= 1;

            return $pair[1 + $choice];
        }, $text);
    }

    public static function checklist(int $topic, string $locale, int $edition, string $date): string
    {
        foreach (self::sections('notes')[$topic] as $line) {
            if (str_starts_with($line, $locale.'|')) {
                [, $title, $intro, $detail, $first, $second] = explode('|', self::vary($line, $edition));

                return "{$title}\n{$date}\n\n{$intro}\n{$detail}\n\n- {$first}\n- {$second}\n";
            }
        }
        throw new \InvalidArgumentException("No {$locale} note for topic {$topic}.");
    }

    /** PDF drawing commands. All copy comes from the curated ASCII sheets. */
    public static function page(int $topic, int $edition, string $date): string
    {
        $contents = implode("\n", self::sections('sheets')[$topic]);
        $lines = explode("\n", self::vary($contents, $edition));
        [, $category, $title] = explode('|', $lines[0]);
        [$banner, $accent, $wash] = match ($topic) {
            1, 4, 6 => ['0.05 0.24 0.22', '0.04 0.39 0.33', '0.92 0.97 0.94'],
            2, 9 => ['0.09 0.16 0.33', '0.14 0.31 0.68', '0.93 0.95 0.99'],
            5, 8 => ['0.32 0.15 0.09', '0.64 0.26 0.09', '0.99 0.95 0.89'],
            default => ['0.20 0.15 0.29', '0.38 0.26 0.53', '0.96 0.94 0.98'],
        };
        $ink = '0.10 0.13 0.18';
        $grey = '0.30 0.34 0.39';
        $white = '1 1 1';
        $draw = static function (string $text, int $x, int $y, int $size, string $colour, string $font = 'F1'): string {
            $copy = strtr($text, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);

            return "BT /{$font} {$size} Tf {$colour} rg {$x} {$y} Td ({$copy}) Tj ET\n";
        };

        // A4 points, measured up from the bottom. Keep the table and notes on one page.
        $page = "{$banner} rg 0 655 595 187 re f\n{$wash} rg 48 786 16 16 re f\n";
        $page .= "{$accent} rg 55 779 16 16 re f\n";
        $page .= $draw($category, 84, 786, 11, $white, 'F2');
        $page .= $draw($date, 486, 786, 11, $white);
        $page .= $draw($title, 48, 716, 32, $white, 'F2');
        $page .= $draw($lines[1], 49, 683, 12, $white);
        foreach (array_slice($lines, 2, 6) as $row => $line) {
            $y = 593 - $row * 50;
            if ($row % 2 === 1) {
                $page .= "{$wash} rg 48 ".($y - 19)." 499 49 re f\n";
            }
            foreach (explode('|', $line) as $column => $text) {
                $page .= $draw($text, [61, 190, 362][$column], $y, $row ? 11 : 9, $row ? $ink : $accent,
                    ! $row || ! $column ? 'F2' : 'F1');
            }
        }
        $page .= "{$accent} RG 1 w 48 575 m 547 575 l S 48 323 m 547 323 l S\n";
        $page .= $draw($lines[8], 48, 256, 19, $banner, 'F2');
        $page .= $draw($lines[9], 48, 224, 12, $ink);
        $page .= $draw($lines[10], 48, 201, 12, $ink);
        $page .= "0.81 0.84 0.85 RG 0.7 w 48 94 m 547 94 l S\n";
        $page .= $draw('VILNIUS     /     FIELD NOTES', 48, 65, 9, $grey, 'F2');

        return $page.$draw('1   /   1', 519, 65, 9, $grey);
    }
}
