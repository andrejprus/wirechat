<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Stories;

use InvalidArgumentException;
use LogicException;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Local, addressable scripts. A thread depends solely on its arguments, so
 * skipping already committed episodes can't change later conversations.
 */
final class Dialogue
{
    private const array TOPICS = [
        1 => 'vilnius', 'laravel', 'cars', 'travel', 'home', 'pets', 'photography', 'food', 'ai', 'market',
    ];

    private const array LOCALES = ['ru', 'lt', 'en', 'pl', 'uk'];

    /**
     * @return list<array{speaker: int, body: ?string, reply: ?int, emoji: string, media: ?string}>
     */
    public static function thread(int $topic, int $episode, string $locale, string $kind, int $seed, ?string $media = null): array
    {
        if (! isset(self::TOPICS[$topic]) || $episode < 0 || ! in_array($locale, self::LOCALES, true)
            || ! in_array($kind, ['group', 'private', 'self'], true)
            || ! in_array($media, [null, 'image', 'document', 'video'], true)) {
            throw new InvalidArgumentException('Unknown demo topic, episode, language, chat or attachment type.');
        }

        $key = "$seed/$topic/$locale/$kind/$media";
        $deck = self::deck($topic)[$locale];
        $id = "$key/$episode";

        if ($kind === 'self') {
            return self::notes($deck['notes'], $media, $locale, $id, $key, $episode);
        }

        $stories = $deck[$media ?? 'text'];
        $count = count($stories);
        $round = intdiv($episode, $count);
        // A regular contributor shouldn't start the same conversations in
        // exactly the same order every month. Each pass still visits every
        // card once, and can be replayed directly at a checkpoint.
        $index = self::card($key, $count, $round, $episode % $count);
        [$file, $lines] = $stories[$index];
        $rows = [];
        $offset = $media !== null ? 1 : 0;
        if ($offset === 1) {
            $rows[] = self::upload($file);
        }

        foreach (array_slice($lines, 0, 8 - $offset) as $i => $line) {
            // Alternating voices collapse to two in DMs. A + marks a third
            // or fourth voice. A digit quotes a specific 1-based script line.
            preg_match('/^(\+)?([1-7])? (.*)$/u', $line, $match);
            $speaker = $i % 2 + ($kind === 'group' && ($match[1] ?? '') === '+' ? 2 : 0);
            $reply = ($match[2] ?? '') !== '' ? $offset + (int) $match[2] - 1 : $offset + $i - 1;
            $body = self::render($match[3] ?? $line, $locale, $id, "$key/$index/$i", $round, $kind === 'private');
            $rows[] = [
                'speaker' => $speaker,
                'body' => $body,
                'reply' => $reply < 0 || $i === 0 || $rows[$reply]['speaker'] === $speaker ? null : $reply,
                'emoji' => self::reaction($body, "$id/$i"),
                'media' => null,
            ];
        }

        return $rows;
    }

    private static function card(string $key, int $count, int $round, int $position): int
    {
        if ($count <= 2) {
            return (self::pick($key, $count) + $position) % $count;
        }

        $shuffle = static function (int $pass) use ($key, $count): array {
            $engine = new Xoshiro256StarStar(hash('sha256', "$key/pass/$pass", true));

            return (new Randomizer($engine))->shuffleArray(range(0, $count - 1));
        };
        $order = $shuffle($round);
        // Keep the last slot stable, so looking back never needs recursion.
        if ($round && $position < 2 && $order[0] === $shuffle($round - 1)[$count - 1]) {
            return $order[1 - $position];
        }

        return $order[$position];
    }

    /** @return array{speaker: 0, body: null, reply: null, emoji: string, media: string} */
    private static function upload(string $file): array
    {
        return ['speaker' => 0, 'body' => null, 'reply' => null, 'emoji' => '❤️', 'media' => $file];
    }

    /**
     * Saved messages are a personal notebook. No replies to imaginary peers.
     *
     * @param  'image'|'document'|'video'|null  $media
     * @return list<array{speaker: int, body: ?string, reply: null, emoji: string, media: ?string}>
     */
    private static function notes(array $notes, ?string $media, string $locale, string $id, string $key, int $episode): array
    {
        $rows = [];
        $start = match ($media) {
            'image' => self::pick($id, 8),
            'document' => 8,
            'video' => 9,
            null => self::pick($id, count($notes)),
        };
        if ($media !== null) {
            $rows[] = self::upload(self::file($start + 1));
        }

        $order = array_keys($notes);
        usort($order, static fn (int $a, int $b) => strcmp(hash('xxh64', "$id/$a"), hash('xxh64', "$id/$b")));
        foreach (array_unique([$start, ...$order]) as $index) {
            $body = self::render($notes[$index], $locale, $id, "$key/$index", $episode);
            $rows[] = ['speaker' => 0, 'body' => $body, 'reply' => null, 'emoji' => '👍', 'media' => null];
            if (count($rows) === 8) {
                break;
            }
        }

        return $rows;
    }

    private static function reaction(string $body, string $id): string
    {
        return match (true) {
            (bool) preg_match('/😂|🤣|😅|🙃|ахах|ха-ха|😆/iu', $body) => '😂',
            (bool) preg_match('/😭|😢|🥲|😔|обидно|печаль|прикро|gaila|szkoda|such a shame/iu', $body) => '😢',
            (bool) preg_match('/спасибо|благодар|дякую|ačiū|dzięki|dziękuję|thanks?|🙏/iu', $body) => '🙏',
            (bool) preg_match('/😍|❤️|🥰|люблю|обожаю|kocham|love|myliu/iu', $body) => '❤️',
            (bool) preg_match('/😮|😳|ничего себе|\bого\b|\bwow\b|невже/iu', $body) => '😮',
            default => self::pick($id, 5) === 0 ? '❤️' : '👍',
        };
    }

    private static function file(int $slot): string
    {
        return match ($slot) {
            1, 2, 3, 4, 5, 6, 7, 8 => $slot.'.jpg',
            9 => 'notes.txt',
            10 => 'motion.mp4',
            default => throw new LogicException('Unknown story attachment.'),
        };
    }

    private static function pick(string $key, int $size): int
    {
        return hexdec(substr(hash('xxh64', $key), 0, 7)) % $size;
    }

    private static function render(string $text, string $locale, string $id, string $line, int $round, bool $private = false): string
    {
        // A friend can ask directly instead of addressing the entire group.
        // Both openings support the same optional follow-up from the author.
        [$text, $detail] = array_pad(explode(' | ', $text, 2), 2, null);
        $versions = explode(' || ', $text, 2);
        $text = $private ? ($versions[1] ?? $versions[0]) : $versions[0];
        if ($detail !== null && self::pick($id.'/detail/'.$line, 2)) {
            $text .= ' | '.$detail;
        }

        // Cycle authored wording before repeating it. A named detail (time,
        // amount, location...) has the same value wherever it recurs.
        $variant = $round;
        $choice = 0;
        $text = preg_replace_callback('/\{([^{}]*)\}/u', static function ($match) use (&$variant, &$choice, $line) {
            $options = explode('~', $match[1]);
            $n = count($options);
            $position = $variant % $n;
            $variant = intdiv($variant, $n);
            $index = ($position + self::pick($line.'/'.($choice++).'/'.$variant, $n)) % $n;

            return $options[$index];
        }, $text);

        $text = preg_replace_callback('/@([a-z_]+)/', static function ($match) use ($locale, $id) {
            $name = $match[1];
            $values = Vocabulary::WORDS[$locale][$name] ?? Vocabulary::WORDS['common'][$name]
                ?? throw new LogicException("Missing story detail @$name for $locale.");

            return $values[self::pick("$id/$name", count($values))];
        }, $text);

        if (str_contains($text, ' | ')) {
            [$text, $extra] = explode(' | ', $text);
            $separator = str_starts_with($extra, '\\n') ? '' : (preg_match('/[\\p{L}\\p{N}»]$/u', $text) ? '. ' : ' ');
            $text .= $separator.$extra;
        }

        return trim(str_replace('\\n', "\n", $text));
    }

    /** Load each immutable topic once, without a growing cache of episodes. */
    private static function deck(int $topic): array
    {
        static $topics = [];

        if (isset($topics[$topic])) {
            return $topics[$topic];
        }

        $file = __DIR__.'/'.self::TOPICS[$topic].'.txt';
        $deck = [];
        foreach (preg_split('/\R\h*\R/u', trim(file_get_contents($file))) as $card) {
            $lines = preg_split('/\R/u', $card);
            $header = array_shift($lines);
            if (! preg_match('/^(ru|lt|en|pl|uk)(?: (notes|[1-9]|10))?$/', $header, $parts)) {
                throw new LogicException("Invalid story header in $file: $header");
            }

            $locale = $parts[1];
            $slot = $parts[2] ?? null;
            if ($slot === 'notes') {
                if (isset($deck[$locale]['notes']) || count($lines) < 10) {
                    throw new LogicException("Invalid notebook $file $locale");
                }

                $deck[$locale]['notes'] = $lines;

                continue;
            }

            if (count($lines) !== 8) {
                throw new LogicException("Expected 8 turns for $header in $file: ".$lines[0]);
            }

            $story = [$slot ? self::file((int) $slot) : null, $lines];
            $deck[$locale]['text'][] = $story;
            if ($slot !== null) {
                $deck[$locale][match ($slot) {
                    '9' => 'document',
                    '10' => 'video',
                    default => 'image',
                }][] = $story;
            }
        }

        return $topics[$topic] = $deck;
    }
}
