<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

/** Initial exchanges, and a continuing story for the longest private chat. */
final class Correspondence
{
    /** @return array{plain: string, walk: string} Message bodies only. */
    public static function linkExamples(): array
    {
        $file = __DIR__.'/Correspondence/link-examples.txt';
        Dataset::ensure(is_file($file) && is_readable($file), 'Missing link examples.');
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        Dataset::ensure(is_array($lines) && count($lines) === 2, 'Expected two link examples.');

        return ['plain' => $lines[0], 'walk' => $lines[1]];
    }

    /** @return list<array{int, string}> Literal saved messages, never asset or preview sources. */
    public static function bookmarks(): array
    {
        $file = __DIR__.'/Correspondence/bookmarks.txt';
        Dataset::ensure(is_file($file) && is_readable($file), 'Missing bookmarks.');
        $paragraphs = preg_split('/\R\h*\R/u', trim(file_get_contents($file)));
        Dataset::ensure(count($paragraphs) === 3, 'Expected three saved bookmark messages.');

        return array_map(static fn (string $text): array => [1, $text], $paragraphs);
    }

    /** @return array{list<string>, string} pending messages and the answer if accepted */
    public static function introduction(Dataset $spec, string $key, string $locale, int $topic): array
    {
        static $questions = [];
        if (! $questions) {
            $file = __DIR__.'/Correspondence/introductions.txt';
            Dataset::ensure(is_file($file) && is_readable($file), 'Missing introduction scripts.');
            foreach (preg_split('/\R\h*\R/u', trim(file_get_contents($file))) as $paragraph) {
                $lines = preg_split('/\R/u', $paragraph);
                $language = array_shift($lines);
                Dataset::ensure(isset(Dataset::LANGUAGES[$language]) && count($lines) === 10, 'Invalid introduction language or topic count.');
                foreach ($lines as $i => $line) {
                    $parts = explode('|', $line);
                    Dataset::ensure(count($parts) === 2 && ! in_array('', $parts, true), "Invalid {$language} introduction at {$i}.");
                    $questions[$language][$i + 1] = $parts;
                }
            }
        }
        Dataset::ensure(isset($questions[$locale][$topic]), "Missing introduction for {$key}.");
        [$question, $answer] = $questions[$locale][$topic];
        [$greetings, $second, $last] = match ($locale) {
            'lt' => [['Sveiki!', 'Labas!', 'Laba diena!'], 'Galiu parašyti plačiau.', 'Ačiū, lauksiu atsakymo.'],
            'en' => [['Hi!', 'Hello!', 'Hey there!'], 'I can send more details if that helps.', 'No rush. Thanks for your time!'],
            'uk' => [['Вітаю!', 'Добрий день!', 'Привіт!'], 'Можу написати докладніше.', 'Дякую! Напишіть, коли матимете час.'],
            'pl' => [['Dzień dobry!', 'Cześć!', 'Hej!'], 'Mogę napisać więcej, jeśli trzeba.', 'Dzięki, poczekam na odpowiedź.'],
            default => [['Добрый день!', 'Здравствуйте!', 'Привет!'], 'Если нужно, могу написать подробнее.', 'Буду ждать ответа. Спасибо!'],
        };
        $greeting = $greetings[$spec->number("greeting:{$key}", count($greetings))];

        return [["{$greeting} {$question}", $second, $last], $answer];
    }

    /** Never repeat a chapter or replace the opening photos and their late reply.
     *
     * @return array<int, array{string, list<array{int, string, ?int}>}>
     */
    public static function workshop(int $episodes): array
    {
        $room = max(0, $episodes - 4);
        if (! $room) {
            return [];
        }

        $file = __DIR__.'/Correspondence/workshop.txt';
        Dataset::ensure(is_file($file) && is_readable($file), 'Missing the workshop script.');
        $book = [];
        foreach (preg_split('/\R\h*\R/u', trim(file_get_contents($file))) as $paragraph) {
            $lines = preg_split('/\R/u', $paragraph);
            $title = array_shift($lines);
            Dataset::ensure(preg_match('/\A[a-z-]+\z/', $title) && ! isset($book[$title]) && count($lines) === 8,
                "Invalid or repeated chapter {$title}.");
            $chapter = [];
            foreach ($lines as $n => $line) {
                Dataset::ensure(preg_match('/\A([12])(?:>([1-7]))? (.+)\z/u', $line, $turn) && (int) $turn[2] <= $n,
                    "Invalid author or quote in chapter {$title}, line ".($n + 1).'.');
                $chapter[] = [(int) $turn[1], str_replace('\\n', "\n", $turn[3]), $turn[2] === '' ? null : (int) $turn[2] - 1];
            }
            $book[$title] = $chapter;
        }

        $chapters = [];
        $count = min((int) ceil($room / 3), count($book));
        foreach (array_slice($book, 0, $count, true) as $title => $chapter) {
            $slot = 1 + intdiv(count($chapters) * $room, $count);
            $chapters[$slot] = [$title, $chapter];
        }

        return $chapters;
    }
}
