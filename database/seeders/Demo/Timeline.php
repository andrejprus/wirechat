<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Allocate whole eight-turn scenes. The small remainder becomes extra saved
 * notes. Durations use real elapsed seconds across Vilnius DST boundaries.
 */
final readonly class Timeline
{
    private DateTimeZone $zone;

    public function __construct(private Dataset $spec)
    {
        $this->zone = new DateTimeZone('Europe/Vilnius');
    }

    /** @return array<string,int> */
    public function counts(int $alreadyWritten): array
    {
        $s = $this->spec;
        $total = $s->messages - $alreadyWritten;
        $groups = [];
        for ($i = 1; $i <= $s->groups; $i++) {
            $groups["group/{$i}"] = Communities::TOPICS[Communities::topic($i)][5];
        }
        $pairs = [];
        for ($i = 1; $i <= $s->private; $i++) {
            $pairs["private/{$i}"] = match (true) {
                $i === 1 => 80,
                $i <= 5 => 12,
                $i <= 20 => 4,
                default => 1 + $s->number("weight:{$i}", 4),
            };
        }
        $saved = [];
        for ($i = 1; $i <= $s->saved; $i++) {
            $saved["self/{$i}"] = $i === 1 ? 6 : 1 + $s->number("notes:{$i}", 3);
        }

        $turns = intdiv($total, 8);
        $required = count($groups) + count($pairs) + count($saved);
        Dataset::ensure($turns >= $required, 'Insufficient messages for conversations and first contact requests.');
        $free = $turns - $required;
        $savedBudget = count($saved) + (int) round($free * 0.035);
        $groupBudget = count($groups) + (int) round($free * 0.625);
        $minimum = array_fill_keys(array_keys($groups + $pairs + $saved), 1);
        if ($s->groups === 10 && $s->private === 250 && $s->saved === 15 && $total >= 26800) {
            foreach ($groups as $key => $weight) {
                $minimum[$key] = (int) ceil($weight / 8);
            }
            $savedBudget = max(64, (int) ($turns * 0.019));
            $groupBudget = max(array_sum(array_intersect_key($minimum, $groups)), (int) ($turns * 0.605));
        }
        $pairBudget = $turns - $savedBudget - $groupBudget;
        if ($pairBudget - count($pairs) >= 249 && $s->profile !== 'small') {
            $minimum['private/1'] = 250;
            $pairs['private/1'] = 1;
        }
        if ($pairBudget - count($pairs) >= 420) {
            foreach (range(2, 6) as $i) {
                $minimum["private/{$i}"] = 20;
            }
        }
        $counts = $this->allocate($groups, $groupBudget, $minimum)
            + $this->allocate($pairs, $pairBudget, $minimum)
            + $this->allocate($saved, $savedBudget, $minimum);
        $counts['self/'.$s->saved] += $total % 8;
        Dataset::ensure(array_sum($counts) === $total, 'Timeline allocation mismatch.');

        return $counts;
    }

    private function allocate(array $weights, int $budget, array $minimum): array
    {
        $left = $budget - array_sum(array_intersect_key($minimum, $weights));
        $sum = array_sum($weights);
        $allocated = $position = 0;
        $result = [];
        foreach ($weights as $key => $weight) {
            $position += $weight;
            $target = (int) round($left * $position / $sum);
            $result[$key] = ($minimum[$key] + $target - $allocated) * 8;
            $allocated = $target;
        }

        return $result;
    }

    /** Number of seconds before the reference clock. */
    private function inactivity(string $key): int
    {
        $s = $this->spec;
        [$kind, $index] = explode('/', $key);
        $n = (int) $index;
        $age = match ($key) {
            'group/1' => 17,
            'private/1' => 38,
            'group/2' => 61,
            'private/2' => 1000,
            'private/3' => 190,
            'private/4' => 259,
            'private/5' => 530,
            'group/3' => 1450,
            'group/4' => 3620,
            'group/5' => 195,
            'group/6' => 682,
            'group/7' => 94000,
            'group/8' => 2850,
            'group/9' => 15900,
            'group/10' => 420,
            'self/1' => 825,
            default => match (true) {
                $kind === 'group' => 60 + $s->number($key, 54000),
                $n % 11 === 0 => 86400 * (65 + $s->number($key, 75)),
                $n % 4 === 1 => 86400 * (6 + $s->number($key, 24)),
                $n % 4 === 2 => 86400 + $s->number($key, 44000),
                $n % 4 === 3 => 600 + $s->number($key, 81000),
                default => 86400 * (2 + $s->number($key, 5)),
            },
        };

        return min($age, (int) ($s->days * 86400 * 0.8));
    }

    /** @return list<int> Unix times for one chronological burst. */
    public function burst(string $key, int $episode, int $episodes, int $topic): array
    {
        $s = $this->spec;
        $ref = $s->reference->getTimestamp();
        $end = $ref - $this->inactivity($key);
        $first = $ref - $s->days * 86400;
        $duration = $end - $first;
        if (str_starts_with($key, 'private/') && $episodes < 20) {
            $duration = max(1200, (int) ($duration * (0.10 + $s->number("start:{$key}", 90) / 100)));
        }
        $step = max(1, intdiv($duration, $episodes));
        $last = $episode === $episodes - 1;
        if ($last && $s->days >= 5 && in_array($key, ['group/10', 'private/2'], true) && $step > 5200) {
            // The seller acknowledges the DM in the group after it has arrived.
            $ages = $key === 'group/10' ? [5000, 4992, 4870, 4780, 4440, 4380, 870, 420] : [4400, 4370, 4345, 4309, 4220, 4202, 1100, 1000];

            return array_map(fn ($age) => $ref - $age, $ages);
        }

        $slot = $key.'/'.$episode;
        $gaps = [0];
        for ($i = 1; $i <= 7; $i++) {
            $delay = 9 + $s->number("gap:{$slot}:{$i}", $i === 7 ? 400 : 69);
            if ($i === 7 && ! $last && $s->number("later:{$slot}", 9) === 0) {
                $delay += 1800 + $s->number("pause:{$slot}", 30600);
            }
            $gaps[] = end($gaps) + $delay;
        }
        $span = min($gaps[7], max(0, $step - 2));
        if ($last && $key === 'private/3' && $step > 3500) {
            $span = 3300;
        }
        $ceiling = $end - ($episodes - 1 - $episode) * $step;
        $low = $ceiling - $step + 1;
        $high = $ceiling - $span;
        $start = $high;
        if (! $last) {
            $candidate = $low + $s->number("burst:{$slot}", max(1, $high - $low + 1));
            $local = (new DateTimeImmutable('@'.$candidate))->setTimezone($this->zone);
            $weekend = (int) $local->format('N') >= 6;
            $hours = match (true) {
                $s->number("night:{$slot}", 90) === 0 => [0, 1, 23],
                in_array($topic, [2, 9], true) && ! $weekend => [8, 9, 10, 11, 12, 14, 16, 17, 19, 21],
                $weekend && in_array($topic, [1, 4, 7], true) => [9, 10, 11, 12, 14, 15, 17, 19],
                default => [7, 8, 9, 12, 13, 17, 18, 19, 19, 20, 20, 21, 22],
            };
            $hour = $hours[$s->number("hour:{$slot}", count($hours))];
            $suggested = $local->setTime($hour, $s->number("minute:{$slot}", 60), $s->number("second:{$slot}", 60))->getTimestamp();
            $start = max($low, min($high, $suggested));
            if ($key === 'group/1' && $episode === 0) {
                $start = $first;
            }
        }

        $times = array_map(fn ($delta) => $start + (int) round($span * $delta / $gaps[7]), $gaps);
        if ($key === 'self/1' && $episode === 0) {
            $times[1] = $times[0];
        }

        return $times;
    }
}
