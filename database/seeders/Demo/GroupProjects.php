<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

/** A later chapter answers the specific question that closed the preceding one. */
final class GroupProjects
{
    private const array SUBJECTS = [
        'group/1' => 'river-walk.lt',
        'group/2' => 'reconnect.en',
        'group/3' => 'roadbook.ru',
        'group/4' => 'baltic-postcards.ru',
        'group/5' => 'alcove.ru',
        'group/6' => 'dog-walk.ru',
        'group/7' => 'window-light.ru',
        'group/8' => 'breakfast.lt',
        'group/9' => 'receipt-box.en',
        'group/10' => 'bookcase.ru',
    ];

    /**
     * Keep each story intact. A smaller roster can lack a speaker, and
     * the final six episodes are reserved for recent news, media and invitations.
     *
     * @return array<int, array{string, list<array{int, string, ?int}>, string, ?string}>
     */
    public static function schedule(Dataset $spec, string $key, int $episodes, array $members): array
    {
        $subject = self::SUBJECTS[$key] ?? null;
        if ($subject === null || $episodes < 14 || $spec->days < 21) {
            return [];
        }
        [$name, $locale] = explode('.', $subject);
        if (! ($spec->locales[$locale] ?? 0)) {
            return [];
        }

        $path = __DIR__."/Projects/{$subject}.txt";
        Dataset::ensure(is_file($path) && is_readable($path), "Missing project {$subject}.");
        $chapters = preg_split('/\R\h*\R/u', trim(file_get_contents($path)));
        Dataset::ensure(count($chapters) === 6, "Expected six chapters for {$name}.");
        $result = [];
        $previous = $lastSpeaker = null;
        $eligible = true;
        foreach ($chapters as $number => $paragraph) {
            $lines = preg_split('/\R/u', $paragraph);
            Dataset::ensure(count($lines) === 8, "Missing turn in {$subject}, chapter {$number}.");
            $rows = [];
            foreach ($lines as $k => $line) {
                Dataset::ensure((bool) preg_match('/^([1-9][0-9]*) (\S.*)$/u', $line, $match), "Invalid turn in {$subject}, chapter {$number}.");
                $speaker = (int) $match[1];
                $eligible = $eligible && in_array($speaker, $members, true);
                if ($k === 0) {
                    Dataset::ensure($lastSpeaker !== $speaker, "Missing change of speaker between chapters of {$name}.");
                }
                $reply = ($k === 2 || $k === 5) && $lastSpeaker !== $speaker ? $k - 1 : null;
                $rows[] = [$speaker, $match[2], $reply];
                $lastSpeaker = $speaker;
            }
            $position = intdiv(($number + 1) * ($episodes - 6), 7);
            $result[$position] = ["{$name}/{$number}", $rows, $locale, $previous];
            $previous = "{$key}/{$position}/7";
        }

        return $eligible ? $result : [];
    }
}
