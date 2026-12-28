<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Wirechat\Wirechat\Facades\Wirechat;

/** Logical identities, never database IDs. The same plan drives creation and verification. */
final readonly class SocialGraph
{
    public array $groups;

    public array $pairs;

    public array $requests;

    public function __construct(public Directory $directory)
    {
        $this->groups = $this->memberships();
        [$pairs, $requests] = $this->connections();
        $this->pairs = $pairs;
        $this->requests = $requests;
    }

    private function memberships(): array
    {
        $s = $this->directory->spec;
        $groups = [];
        $seen = [];
        for ($i = 1; $i <= $s->groups; $i++) {
            $topic = Communities::topic($i);
            [, $target, $owner, $admins, $cast] = Communities::TOPICS[$topic];
            $size = min(100, $s->users, max(4, (int) round($target * min(1, $s->users / 100))));
            $scores = [];
            foreach ($this->directory->people as $person => $profile) {
                $rank = array_search($topic, $this->directory->topics($person), true);
                $scores[$person] = ($rank === false ? 0 : 150 - 20 * $rank)
                    + ($profile['city'] === 'Vilnius' && ($topic === 1 || $topic === 10) ? 70 : 0)
                    + ($profile['locale'] === 'lt' && $topic === 1 ? 18 : 0)
                    + $s->number("group:{$i}:{$person}", 100)
                    - ($seen[$person] ?? 0) * 7;
            }
            arsort($scores, SORT_NUMERIC);
            $ranked = array_keys($scores);
            if ($i > 10 || $owner > $s->users) {
                $owner = $ranked[0];
                $admins = array_slice($ranked, 1, 2);
                $cast = [];
            }
            $admins = array_values(array_filter($admins, fn ($id) => $id <= $s->users && $id !== $owner));
            $fixed = array_values(array_unique(array_filter([$owner, ...$admins, 1, ...$cast], fn ($id) => $id <= $s->users)));
            $remaining = array_values(array_diff($ranked, array_keys($seen), $fixed));
            $left = $s->groups - $i;
            $new = max(0, count($remaining) - $left * 100);
            $size = min($s->users, max($size, count($fixed) + $new));
            Dataset::ensure($size <= 100, 'Too few groups for these participants and the recurring cast.');
            $priority = max($new, min(intdiv($size, 3), (int) ceil(count($remaining) / ($left + 1))));
            $members = array_slice(array_values(array_unique([...$fixed, ...array_slice($remaining, 0, $priority), ...$ranked])), 0, $size);
            foreach ($members as $id) {
                $seen[$id] = ($seen[$id] ?? 0) + 1;
            }
            $groups[$i] = compact('topic', 'owner', 'admins', 'members');
        }
        Dataset::ensure(count($seen) === $s->users, 'Increase --groups to give everyone a community.');

        return $groups;
    }

    private function connections(): array
    {
        $s = $this->directory->spec;
        $pairs = [];
        $used = [];
        $key = static fn ($a, $b) => min($a, $b).'-'.max($a, $b);
        $add = function (int $a, int $b, ?int $topic = null) use ($s, &$used, &$pairs, $key): void {
            if ($a === $b || $b > $s->users || isset($used[$key($a, $b)]) || count($pairs) >= $s->private) {
                return;
            }
            $used[$key($a, $b)] = true;
            $topic ??= $this->sharedTopic($a, $b);
            $number = count($pairs) + 1;
            $accepted = $number > 4 && $number % 11 === 0;
            $pairs[$number] = compact('a', 'b', 'topic', 'accepted');
        };

        // Design review, sale, colleagues, family trips and a photo walk.
        foreach ([2 => 5, 16 => 10, 5 => 2, 4 => 7, 10 => 4, 19 => 6, 14 => 2, 9 => 9, 6 => 8] as $friend => $topic) {
            $add(1, $friend, $topic);
        }
        // A ring through compatible neighbours ensures two connections per person.
        $circle = range(2, $s->users);
        usort($circle, function ($a, $b): int {
            $rank = fn ($n) => [$this->directory->topics($n)[0], $this->directory->people[$n]['city'], $n];

            return $rank($a) <=> $rank($b);
        });
        foreach ($circle as $index => $person) {
            $add($person, $circle[($index + 1) % count($circle)]);
        }
        foreach (array_unique([...range(2, min(20, $s->users)), ...$circle]) as $friend) {
            if (count($pairs) >= $s->private || count($pairs) - count($circle) >= 38) {
                break;
            }
            $add(1, $friend);
        }

        // Expanding rings avoid constructing a quadratic list of candidate pairs.
        for ($offset = 2; $offset < count($circle) && count($pairs) < $s->private; $offset++) {
            foreach ($circle as $index => $person) {
                $add($person, $circle[($index + $offset) % count($circle)]);
            }
        }
        for ($b = 2; count($pairs) < $s->private && $b <= $s->users; $b++) {
            $add(1, $b);
        }
        Dataset::ensure(count($pairs) === $s->private, 'Insufficient unique pairs.');

        $requests = [];
        $count = min($s->profile === 'small' ? 8 : 40, intdiv($s->users * ($s->users - 1), 2) - count($pairs));
        for ($i = 1; $i < $s->users && count($requests) < $count; $i++) {
            foreach (array_reverse($circle) as $peer) {
                if (isset($used[$key($i, $peer)]) || $peer === $i) {
                    continue;
                }
                $number = count($requests) + 1;
                [$a, $b] = $number % 3 === 0 ? [$i, $peer] : [$peer, $i];
                $used[$key($i, $peer)] = true;
                $dismissed = $number > (int) ceil($count * 0.6);
                $topic = $this->sharedTopic($a, $b);
                $requests[$number] = compact('a', 'b', 'dismissed', 'topic');
                if ($number === $count || $number % ($s->profile === 'small' ? 3 : 7) === 0) {
                    break;
                }
            }
        }

        return [$pairs, $requests];
    }

    public function sharedTopic(int $a, int $b): int
    {
        $common = array_intersect($this->directory->topics($a), $this->directory->topics($b));
        if ($common) {
            return reset($common);
        }

        foreach ($this->groups as $group) {
            if (in_array($a, $group['members'], true) && in_array($b, $group['members'], true)) {
                return $group['topic'];
            }
        }

        return 1;
    }

    /** A pair can keep one language throughout, including its initial request. */
    public function language(string $key, array $members): ?string
    {
        $spec = $this->directory->spec;
        if ($spec->locales !== Dataset::LANGUAGES) {
            return null;
        }
        $languages = array_unique(array_map(fn ($id) => $this->directory->people[$id]['locale'], $members));
        if (count($languages) === 1) {
            return reset($languages);
        }
        $preferred = $spec->locale("pair:{$key}");

        return in_array($preferred, $languages, true) ? $preferred : 'ru';
    }

    /** Count the persisted first contacts and farewells before allocating the rest of the history. */
    public function introductions(): int
    {
        $s = $this->directory->spec;
        // Accepted requests include the recipient's reply after gaining access.
        $total = 2 * count(array_filter($this->pairs, fn ($pair) => $pair['accepted']));
        $limit = Wirechat::conversationModel()->pendingMessageLimit(Wirechat::getPanel('chats'));
        Dataset::ensure($limit > 0 || (! $total && ! $this->requests), 'Enable first contact requests on the test panel.');
        foreach ($this->requests as $i => $request) {
            if (! $request['dismissed']) {
                $total += min($limit, 1 + $i % 3);
            }
        }
        if ($s->moderation) {
            foreach (array_slice($this->groups, 0, 2) as $group) {
                $count = count($group['members']);
                $total += $count === 100 ? 0 : min(3, $s->users - $count);
            }
        }

        return $total;
    }
}
