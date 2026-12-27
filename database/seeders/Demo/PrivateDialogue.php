<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Database\Seeders\Demo\Stories\Vocabulary;

/** Two friends make a plan, ask a favour or pick up a shared project. */
final class PrivateDialogue
{
    /** Each pair of photographs has a matching caption and a conversation about the subject. */
    public static function photo(Dataset $spec, int $topic, int $offset): array
    {
        static $photos = [];
        if (! isset($photos[$topic])) {
            $path = __DIR__."/Correspondence/Photos/{$topic}.txt";
            Dataset::ensure(is_file($path) && is_readable($path), "Missing photo dialogues for topic {$topic}.");
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            Dataset::ensure(count($lines) === 8, "Expected eight photo exchanges for topic {$topic}.");
            $stories = [];
            foreach ($lines as $line) {
                $turns = explode('|', $line);
                Dataset::ensure(count($turns) === 7 && ! in_array('', $turns, true), "Invalid caption or reply for topic {$topic}.");
                $stories[] = $turns;
            }
            $photos[$topic] = $stories;
        }
        $index = ($offset + $spec->number("private-photo/{$topic}", 8)) % 8;
        $slot = $index + 1;
        $album = $spec->usesBundledScenes() && intdiv($offset, 8) % 2 === 0;
        $photo = ($album ? 'album/' : '').$slot.'.jpg';

        return [
            'heading' => "photo/{$topic}/{$slot}", 'photo' => $photo,
            'owner' => PhotoStories::owner($topic, $photo),
            // A stride coprime to both two- and three-way choices visits
            // every combination of turns before the same exchange recurs.
            'variant' => $spec->number("captions/{$topic}/{$slot}", 4096) + 73 * intdiv($offset, 8),
            'words' => [], 'turns' => $photos[$topic][$index],
        ];
    }

    /** Choose before checkpointing so a skipped batch still advances the story. */
    public static function select(Dataset $spec, string $locale, int $topic, string $id, array &$counters): ?array
    {
        if (! in_array($locale, ['ru', 'lt', 'en'], true)) {
            return null;
        }
        $stories = self::library($locale);
        if (! isset($stories[$topic]) || $spec->number("everyday/{$id}", 3) === 0) {
            $topic = 0;
        }
        $key = "personal/{$locale}/{$topic}";
        $position = $counters[$key] ?? 0;
        $counters[$key] = $position + 1;
        $size = count($stories[$topic]);
        $index = ($position + $spec->number($key, $size)) % $size;

        return $stories[$topic][$index];
    }

    /** Each topic has its own rotation. Topic zero is shared everyday life. */
    public static function library(string $locale): array
    {
        static $library = [];
        if (isset($library[$locale])) {
            return $library[$locale];
        }
        Dataset::ensure(in_array($locale, ['ru', 'lt', 'en'], true), 'Invalid correspondence language.');
        $file = __DIR__."/Correspondence/pairs-{$locale}.txt";
        Dataset::ensure(is_file($file) && is_readable($file), "Missing {$locale} dialogues.");
        $stories = $titles = [];
        foreach (preg_split('/\R\h*\R/u', trim(file_get_contents($file))) as $paragraph) {
            $lines = preg_split('/\R/u', $paragraph);
            $heading = array_shift($lines);
            Dataset::ensure((bool) preg_match('/\A(10|[0-9]) ([a-z-]+)\z/', $heading, $key) && ! isset($titles[$heading]), "Invalid or duplicate dialogue: {$heading}.");
            $titles[$heading] = true;
            $words = [];
            while (isset($lines[0]) && preg_match('/^@([a-z]+)=(.+)$/u', $lines[0], $word)) {
                $words[$word[1]] = explode('|', $word[2]);
                array_shift($lines);
            }
            $turns = explode('|', implode('|', $lines));
            Dataset::ensure(count($turns) === 8 && ! in_array('', $turns, true), "Expected eight lines in {$heading}.");
            $stories[(int) $key[1]][] = compact('heading', 'words', 'turns');
        }

        return $library[$locale] = $stories;
    }

    /** A variable shared by multiple turns keeps the same name, time or object. */
    public static function render(array $story, array $members, array $people, Dataset $spec, string $locale, string $id, int $topic): array
    {
        $key = $story['heading'].'/'.$id;
        $words = $story['words'] + Vocabulary::WORDS[$locale] + Vocabulary::WORDS['common'];
        $speaker = $spec->number("author/{$id}", 2);
        $variant = $story['variant'] ?? null;
        $rows = [];
        if (isset($story['photo'])) {
            $owner = array_search($story['owner'], $members, true);
            if ($owner !== false) {
                $speaker = $owner;
            }
            $rows[] = ['person' => $members[$speaker], 'body' => null, 'reply' => null, 'topic' => $topic, 'emoji' => '❤️', 'media' => $story['photo']];
        }
        foreach ($story['turns'] as $i => $line) {
            if ($i && ! str_starts_with($line, '+')) {
                $speaker = 1 - $speaker;
            }
            $person = $members[$speaker];
            $choice = 0;
            $body = preg_replace_callback('/\[([^\[\]]+)\]/u', static function ($match) use ($spec, $key, $i, &$choice, &$variant) {
                $options = explode('~', $match[1]);
                if ($variant !== null) {
                    $index = $variant % count($options);
                    $variant = intdiv($variant, count($options));

                    return $options[$index];
                }

                return $options[$spec->number("{$key}/{$i}/".$choice++, count($options))];
            }, ltrim($line, '+'));
            $words['name'] = [explode(' ', $people[$members[1 - $speaker]]['name'])[0]];
            $body = preg_replace_callback('/@([a-z_]+)/', static function ($match) use ($words, $spec, $key) {
                $word = $match[1];
                Dataset::ensure(isset($words[$word]), "Undefined {$word} in {$key}.");

                return $words[$word][$spec->number("{$key}/{$word}", count($words[$word]))];
            }, $body);
            $body = str_replace('\\n', "\n", $body);
            $previous = array_key_last($rows);
            $reply = $previous !== null && $rows[$previous]['person'] !== $person ? $previous : null;
            if (isset($story['photo']) && $i === 1) {
                $reply = 0;
            }
            $emoji = match (true) {
                (bool) preg_match('/😂|😅|😄|🤣/u', $body) => '😂',
                (bool) preg_match('/❤|😍|🥰|😊/u', $body) => '❤️',
                default => '👍',
            };
            $rows[] = compact('person', 'body', 'reply', 'topic', 'emoji') + ['media' => null];
        }

        return $rows;
    }
}
