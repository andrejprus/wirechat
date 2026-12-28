<?php

namespace Wirechat\Wirechat\Support;

/**
 * Cuts a long text into messages: at a paragraph, else a line, a sentence or a word.
 * Links, mentions and formatting stay whole, and a code block that has to be cut is
 * closed in one message and opened again in the next. Lengths are counted in code
 * points, as the `max` rule does. `resources/js/wirechat/split-text.ts` does the same
 * for the counter of the composer: change them together.
 */
final class MessageSplitter
{
    /** What is added to a part that ends inside a code block. */
    private const CLOSING_FENCE = "\n```";

    /** Where words end. Not the no-break space. */
    private const SPACES = [' ', "\t", "\n", '　'];

    private const LINKS = '~(?:https?://|www\.)\S+|[^\s@]+@[^\s@]+\.[^\s@]+|\[[^\]\n]*\]\([^)\s]*\)~u';

    private const FORMATTING = '~`[^`\n]+`|\*\*[^\n]+?\*\*|__[^\n]+?__|\~\~[^\n]+?\~\~~u';

    /**
     * @param  list<string>  $labels  mentioned names, which may hold spaces
     * @return list<string>|null Null when the text needs more than $maxParts messages.
     */
    public static function split(string $text, int $limit, int $maxParts, array $labels = []): ?array
    {
        // What trails a text that has to be cut would make an empty message of its own.
        if (mb_strlen($text) > $limit) {
            $text = (string) preg_replace('/\s+\z/u', '', $text);
        }

        if (mb_strlen($text) <= $limit) {
            return [$text];
        }

        if (mb_strlen($text) > $limit * $maxParts || ! preg_match_all('/\X/u', $text, $matches, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $clusters = array_column($matches[0], 0);
        $offsets = array_column($matches[0], 1);
        $count = count($clusters);
        $lengths = [0];

        foreach ($clusters as $index => $cluster) {
            $lengths[] = $lengths[$index] + mb_strlen($cluster);
        }

        $fences = self::fences($text, $limit);
        $protected = self::protectedRanges($text, $limit, $labels);
        $parts = [];
        $prefix = '';
        $from = 0;

        while ($from < $count) {
            $used = mb_strlen($prefix);

            if ($used + $lengths[$count] - $lengths[$from] <= $limit) {
                $rest = substr($text, $offsets[$from]);

                if (preg_match('/\S/u', $rest)) {
                    $parts[] = $prefix.$rest;
                }

                break;
            }

            /** @var array<int, int> $best the last cluster a cut of each quality can be made at */
            $best = [];

            for ($at = $from + 1; $at < $count && $used + $lengths[$at] - $lengths[$from] <= $limit; $at++) {
                $offset = $offsets[$at];
                $fence = self::fenceAt($fences, $offset);
                $length = $used + $lengths[$at] - $lengths[$from] + ($fence === null ? 0 : strlen(self::CLOSING_FENCE));

                if ($length > $limit || self::forbidden($protected, $fences, $offset)) {
                    continue;
                }

                $quality = self::quality($clusters, $at);
                // Code is only cut between its lines.
                $best[$fence !== null && $quality < 3 ? 0 : $quality] = $at;
            }

            $to = self::choose($best, $lengths, $from, $limit);

            if ($to === null) {
                return null;
            }

            $piece = $prefix.substr($text, $offsets[$from], $offsets[$to] - $offsets[$from]);
            $fence = self::fenceAt($fences, $offsets[$to]);
            $from = $to;

            if ($fence !== null) {
                $piece = preg_replace('/\n\z/', '', $piece).self::CLOSING_FENCE;
                $prefix = $fence['opening']."\n";

                if ($clusters[$from] === "\n") {
                    $from++;
                }
            } else {
                $piece = (string) preg_replace('/\s+\z/u', '', $piece);
                $prefix = '';

                while ($from < $count && $clusters[$from] === "\n") {
                    $from++;
                }
            }

            if (preg_match('/\S/u', $piece)) {
                $parts[] = $piece;
            }

            if (count($parts) >= $maxParts && $from < $count) {
                return null;
            }
        }

        return $parts;
    }

    /**
     * @param  array<int, int>  $best
     * @param  list<int>  $lengths
     */
    private static function choose(array $best, array $lengths, int $from, int $limit): ?int
    {
        // The best kind of cut that does not leave a message half empty.
        for ($quality = 4; $quality > 0; $quality--) {
            if (isset($best[$quality]) && ($lengths[$best[$quality]] - $lengths[$from]) * 2 >= $limit) {
                return $best[$quality];
            }
        }

        $spaced = array_diff_key($best, [0 => 0]);

        if ($spaced !== [] && ($lengths[max($spaced)] - $lengths[$from]) * 4 >= $limit) {
            return max($spaced);
        }

        return $best === [] ? null : max($best);
    }

    /**
     * 4 between paragraphs, 3 between lines, 2 between sentences, 1 between words.
     *
     * @param  list<string>  $clusters
     */
    private static function quality(array $clusters, int $at): int
    {
        $before = $clusters[$at - 1];
        $after = $clusters[$at];

        $spaced = in_array($before, self::SPACES, true);

        return match (true) {
            $before === "\n" && ($after === "\n" || ($clusters[$at - 2] ?? '') === "\n") => 4,
            $before === "\n" || $after === "\n" => 3,
            in_array($before, ['。', '！', '？'], true) => 2,
            $spaced && in_array($clusters[$at - 2] ?? '', ['.', '!', '?', '…'], true) => 2,
            $spaced => 1,
            default => 0,
        };
    }

    /**
     * Code blocks that are closed, as byte offsets of the text.
     *
     * @return list<array{start: int, body: int, end: int, stop: int, opening: string}>
     */
    private static function fences(string $text, int $limit): array
    {
        preg_match_all('/^[ \t]*```[^\n]*/m', $text, $matches, PREG_OFFSET_CAPTURE);
        $fences = [];

        foreach (array_chunk($matches[0], 2) as $pair) {
            if (count($pair) < 2) {
                break;
            }

            [[$opening, $start], [$closing, $end]] = $pair;

            // An opening line this long is not worth repeating.
            if (mb_strlen($opening) * 2 < $limit) {
                $fences[] = [
                    'start' => $start,
                    'body' => $start + strlen($opening) + 1,
                    'end' => $end - 1,
                    'stop' => $end + strlen($closing),
                    'opening' => rtrim($opening),
                ];
            }
        }

        return $fences;
    }

    /**
     * The code block whose lines a cut at this offset would divide.
     *
     * @param  list<array{start: int, body: int, end: int, stop: int, opening: string}>  $fences
     * @return array{start: int, body: int, end: int, stop: int, opening: string}|null
     */
    private static function fenceAt(array $fences, int $offset): ?array
    {
        foreach ($fences as $fence) {
            if ($offset > $fence['body'] && $offset < $fence['end']) {
                return $fence;
            }
        }

        return null;
    }

    /**
     * @param  list<array{int, int}>  $protected
     * @param  list<array{start: int, body: int, end: int, stop: int, opening: string}>  $fences
     */
    private static function forbidden(array $protected, array $fences, int $offset): bool
    {
        foreach ($protected as [$start, $stop]) {
            if ($offset > $start && $offset < $stop) {
                return true;
            }
        }

        // Neither an empty block at the end of a part nor one at the start of the next.
        foreach ($fences as $fence) {
            if (($offset > $fence['start'] && $offset <= $fence['body']) || ($offset >= $fence['end'] && $offset < $fence['stop'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * What must not be cut. A link or a mention longer than a message leaves no place
     * to cut it, so the whole text is refused; formatting that long is cut.
     *
     * @param  list<string>  $labels
     * @return list<array{int, int}>
     */
    private static function protectedRanges(string $text, int $limit, array $labels): array
    {
        $whole = [self::LINKS, ...array_map(static fn (string $label): string => '~@'.preg_quote($label, '~').'~u', $labels)];
        $ranges = [];

        foreach ([...$whole, self::FORMATTING] as $pattern) {
            preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE);

            foreach ($matches[0] as [$found, $offset]) {
                if ($pattern !== self::FORMATTING || mb_strlen($found) <= $limit) {
                    $ranges[] = [$offset, $offset + strlen($found)];
                }
            }
        }

        return $ranges;
    }
}
