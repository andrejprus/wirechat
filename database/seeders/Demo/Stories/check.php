<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Stories;

use InvalidArgumentException;
use RuntimeException;
use UnexpectedValueException;

if (PHP_SAPI !== 'cli' || realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) {
    return;
}

require_once __DIR__.'/Vocabulary.php';
require_once __DIR__.'/Dialogue.php';

function ensure(bool $condition, string $reason): void
{
    if (! $condition) {
        throw new UnexpectedValueException($reason);
    }
}

/** Check every authored branch, including options not reached by the sampling seed. */
function inspectSource(string $topic): array
{
    $source = file_get_contents(__DIR__."/$topic.txt");
    ensure($source !== false && mb_check_encoding($source, 'UTF-8'), "Bad UTF-8 in $topic");
    $openings = $counts = $slots = $notes = [];
    $branches = $quotes = $details = 0;
    foreach (preg_split('/\R\h*\R/u', trim($source)) as $card) {
        $turns = preg_split('/\R/u', $card);
        $header = array_shift($turns);
        ensure((bool) preg_match('/^(ru|lt|en|pl|uk)(?: (notes|[1-9]|10))?$/', $header, $match), "Bad header in $topic");
        $locale = $match[1];
        $slot = $match[2] ?? null;
        $reference = "$topic $header";
        if ($slot === 'notes') {
            ensure(! isset($notes[$locale]) && count($turns) >= 10, "Incomplete notebook for $reference");
            $notes[$locale] = count($turns);
        } else {
            ensure(count($turns) === 8, "Missing turns in $reference");
            $opening = explode(' || ', explode(' | ', $turns[0])[0])[0];
            $opening = preg_replace('/[\p{P}\p{N}\p{S}\s]+/u', ' ', mb_strtolower($opening));
            ensure(! isset($openings[$locale][$opening]), "Repeated opening in $reference");
            $openings[$locale][$opening] = true;
            $counts[$locale] = ($counts[$locale] ?? 0) + 1;
            if ($slot !== null) {
                $slots[$locale][$slot] = true;
            }
        }
        foreach ($turns as $index => $turn) {
            $where = "$reference turn ".($index + 1);
            ensure($turn !== '' && trim($turn) === $turn && ! str_contains($turn, '  '), "Spacing in $where");
            if (in_array($locale, ['lt', 'en', 'pl'], true)) {
                ensure(! preg_match('/\p{Cyrillic}/u', $turn), "Unexpected script in $where");
            }
            ensure(substr_count($turn, ' || ') <= 1 && substr_count($turn, ' | ') <= 1, "Ambiguous alternatives in $where");
            ensure(! preg_match('/ \| .* \|\| /u', $turn), "Private wording after shared detail in $where");
            $branches += (int) str_contains($turn, ' || ');
            $details += (int) str_contains($turn, ' | ');
            $turn = str_replace([' || ', ' | '], ' ', $turn);
            ensure(! preg_match('/\||^\+ [1-7] /u', $turn), "Bad delimiter in $where");
            if (preg_match('/^\+?([1-7]) /', $turn, $anchor)) {
                $target = (int) $anchor[1] - 1;
                ensure($slot !== 'notes' && $target < $index && ($index - $target) % 2, "Unusable quote in $where");
                $quotes++;
            }
            preg_match_all('/@([a-z_]+)/', $turn, $matches);
            foreach ($matches[1] as $name) {
                ensure(isset(Vocabulary::WORDS[$locale][$name]) || isset(Vocabulary::WORDS['common'][$name]), "Unknown @$name in $where");
            }
            $plain = preg_replace_callback('/\{([^{}]*)\}/u', static function ($match) use ($where) {
                $options = explode('~', $match[1]);
                ensure(count($options) >= 2 && count(array_unique($options)) === count($options) && ! in_array('', $options, true),
                    "Empty or repeated alternative in $where");

                return '';
            }, $turn);
            ensure(! preg_match('/[{}~]/u', $plain), "Unbalanced alternatives in $where");
        }
    }

    foreach (['ru' => 25, 'lt' => 5, 'en' => 4, 'pl' => 3, 'uk' => 3] as $locale => $minimum) {
        ensure(($counts[$locale] ?? 0) >= $minimum && isset($notes[$locale]), "Missing $topic $locale collection");
        ensure(isset($slots[$locale][9], $slots[$locale][10]) && count($slots[$locale]) >= 3, "Missing media in $topic $locale");
    }
    ensure(count($slots['ru']) === 10 && $branches >= 50 && $quotes >= 10 && $details >= 20, "Insufficient variety in $topic");

    return [array_sum($counts), array_sum($notes), $branches, $quotes];
}

function inspectRows(array $rows, string $kind, ?string $media, string $key): void
{
    ensure(array_is_list($rows) && count($rows) === 8, "Wrong number of rows for $key");
    $last = ['group' => 3, 'private' => 1, 'self' => 0][$kind];
    $replies = 0;
    foreach ($rows as $i => $row) {
        $where = "$key/$i";
        ensure(array_keys($row) === ['speaker', 'body', 'reply', 'emoji', 'media'], "Wrong fields in $where");
        $speaker = $row['speaker'];
        $reply = $row['reply'];
        ensure(is_int($speaker) && $speaker >= 0 && $speaker <= $last, "Bad speaker in $where");
        ensure(in_array($row['emoji'], ['👍', '❤️', '😂', '😮', '😢', '🙏'], true), "Bad reaction in $where");
        if ($reply !== null) {
            ensure(is_int($reply) && $reply >= 0 && $reply < $i && $rows[$reply]['speaker'] !== $speaker, "Bad reply in $where");
            $replies++;
        }
        if ($media !== null && $i === 0) {
            $valid = match ($media) {
                'image' => (bool) preg_match('/^[1-8]\.jpg$/D', $row['media'] ?? ''),
                'document' => $row['media'] === 'notes.txt',
                'video' => $row['media'] === 'motion.mp4',
                default => false,
            };
            ensure($valid && $row['body'] === null && $speaker === 0, "Bad upload in $where");

            continue;
        }
        $text = $row['body'];
        ensure($row['media'] === null && is_string($text) && mb_check_encoding($text, 'UTF-8')
            && $text !== '' && trim($text) === $text && mb_strlen($text) <= 1700, "Bad text in $where");
        ensure(! preg_match('/[{}~|]|@[a-z_]+|\\\\n|^\+ |[?!][.,]|lorem ipsum|^message \d+$|кресло продано|<script/iu', $text),
            "Unresolved or unsuitable text in $where");
        ensure(! preg_match('/[a-z]\p{Cyrillic}|\p{Cyrillic}[a-z]/iu', $text), "Mixed alphabets in a word in $where");
    }
    ensure($kind === 'self' ? $replies === 0 : $replies >= 3, "Bad reply count for $key");
}

/** Make sure the same checker that accepts real rows rejects broken fixtures. */
function challengeChecker(): void
{
    $good = Dialogue::thread(7, 0, 'ru', 'private', 13, 'image');
    inspectRows($good, 'private', 'image', 'positive');
    foreach ([
        [0, 'media', '9.jpg'], [0, 'media', null], [2, 'media', 'motion.mp4'],
        [2, 'reply', 5], [2, 'reply', 2], [3, 'reply', 1], [1, 'speaker', 3],
        [4, 'body', ''], [4, 'body', '@when'], [4, 'body', '{left~right}'],
        [4, 'body', "a\u{0430}"], [4, 'body', str_repeat('а', 1701)], [4, 'emoji', 'x'],
    ] as [$i, $field, $bad]) {
        $rows = $good;
        $rows[$i][$field] = $bad;
        try {
            inspectRows($rows, 'private', 'image', 'negative');
        } catch (UnexpectedValueException) {
            continue;
        }
        throw new RuntimeException("Undetected invalid $field at $i");
    }

    foreach ([0 => 0, 1 => -1, 2 => 'xx', 3 => 'channel', 5 => 'unknown'] as $index => $value) {
        $args = [1, 0, 'ru', 'group', 13, null];
        $args[$index] = $value;
        try {
            Dialogue::thread(...$args);
        } catch (InvalidArgumentException) {
            continue;
        }
        throw new RuntimeException("Undetected invalid argument $index");
    }
}

challengeChecker();
$topics = [1 => 'vilnius', 'laravel', 'cars', 'travel', 'home', 'pets', 'photography', 'food', 'ai', 'market'];
$total = $notebooks = $branches = $quotes = $checked = $multiline = $long = $short = 0;
$seen = [];
foreach ($topics as $topic => $name) {
    [$written, $notes, $private, $explicit] = inspectSource($name);
    $total += $written;
    $notebooks += $notes;
    $branches += $private;
    $quotes += $explicit;
    $voices = $uploads = [];
    foreach (['ru', 'lt', 'en', 'pl', 'uk'] as $locale) {
        foreach (['group', 'private', 'self'] as $kind) {
            foreach ([null, 'image', 'document', 'video'] as $media) {
                $args = [$topic, 4096, $locale, $kind, 15, $media];
                $later = Dialogue::thread(...$args);
                $key = "$name/$locale/$kind/$media";
                inspectRows($later, $kind, $media, $key.'/4096');
                $checked++;
                $fullRun = $locale === 'ru' && $kind === 'group' && $media === null;
                $limit = $fullRun ? 315 : ($locale === 'ru' ? 25 : 10);
                for ($i = 0; $i < $limit; $i++) {
                    $rows = Dialogue::thread($topic, $i, $locale, $kind, 15, $media);
                    inspectRows($rows, $kind, $media, "$key/$i");
                    $checked++;
                    if ($kind === 'group' && $locale === 'ru' && $media !== null) {
                        $uploads[$rows[0]['media']] = true;
                    }
                    if ($fullRun) {
                        $hash = hash('xxh128', implode("\n", array_column($rows, 'body')));
                        ensure(! isset($seen[$hash]), "Duplicate episode in $key/$i");
                        $seen[$hash] = true;
                        foreach ($rows as $row) {
                            $voices[$row['speaker']] = true;
                            $text = $row['body'];
                            $multiline += (int) str_contains($text, "\n");
                            $long += (int) (mb_strlen($text) >= 100);
                            $short += (int) (mb_strlen($text) <= 15);
                        }
                    }
                }
                ensure(Dialogue::thread(...$args) === $later, "Seek changed results for $key");
                $args[4] = 26;
                ensure(Dialogue::thread(...$args) !== $later, "Seed ignored for $key");
            }
        }
    }
    ensure(count($voices) === 4 && count($uploads) === 10, "Missing speakers or media for $name");
}
ensure($multiline > 100 && $long > 500 && $short > 100, 'Missing length diversity');
echo "$total scripts, $notebooks notes, $branches private alternatives, $quotes explicit quotes\n";
echo "$checked threads checked, ".count($seen)." distinct Russian group episodes, $long long / $multiline multiline / $short short messages\n";
echo "Stories verified\n";
