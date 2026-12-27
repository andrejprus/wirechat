<?php

declare(strict_types=1);

use Database\Seeders\Demo\Correspondence;
use Database\Seeders\Demo\Dataset;
use Database\Seeders\Demo\Directory as People;
use Database\Seeders\Demo\Episodes;
use Database\Seeders\Demo\GroupProjects;
use Database\Seeders\Demo\Highlights;
use Database\Seeders\Demo\PrivateDialogue;
use Database\Seeders\Demo\SocialGraph;
use Database\Seeders\Demo\Tests\DemoTestCase;
use Database\Seeders\Demo\Timeline;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Facades\Wirechat;

uses(DemoTestCase::class);

it('keeps canonical roles, distinct peers and exact privacy distributions across seeds', function (int $seed) {
    $s = Dataset::from(['seed' => $seed, 'reference' => '2025-11-12']);
    $people = new People($s);
    $graph = new SocialGraph($people);
    $memberships = array_fill(1, 100, 0);
    $peers = $memberships;
    $totals = (new Timeline($s))->counts($graph->introductions());

    foreach ([
        [85, 13, [6, 1, 5], 2500], [45, 1, [5, 14, 9], 2000], [52, 3, [16, 7], 1500],
        [68, 10, [7, 6], 1800], [43, 2, [11, 12], 1250], [56, 19, [8, 15], 1500],
        [38, 4, [17, 8], 1200], [72, 6, [10, 13], 1500], [48, 18, [1, 9, 5], 1400],
        [90, 16, [3, 10, 20], 1600],
    ] as $offset => [$size, $owner, $admins, $floor]) {
        $i = $offset + 1;
        $group = $graph->groups[$i];
        expect($group['owner'])->toBe($owner)
            ->and($group['admins'])->toBe($admins)
            ->and($group['members'])->toHaveCount($size)
            ->and(array_unique($group['members']))->toHaveCount($size)
            ->and(array_diff([1, $owner, ...$admins], $group['members']))->toBe([])
            ->and($totals["group/{$i}"])->toBeGreaterThanOrEqual($floor);
        foreach ($group['members'] as $member) {
            $memberships[$member]++;
        }
    }

    $edges = [];
    foreach ([...$graph->pairs, ...$graph->requests] as $i => $edge) {
        ['a' => $a, 'b' => $b] = $edge;
        $key = min($a, $b).'/'.max($a, $b);
        self::assertNotSame($a, $b);
        self::assertArrayNotHasKey($key, $edges);
        $edges[$key] = true;
        if ($i < 250) {
            $peers[$a]++;
            $peers[$b]++;
        }
    }
    expect($edges)->toHaveCount(290)
        ->and(min($memberships))->toBeGreaterThanOrEqual(1)
        ->and(min($peers))->toBeGreaterThanOrEqual(2)
        ->and($peers[1])->toBeGreaterThanOrEqual(35)
        ->and($people->settings(1)->changed())->toBe([])
        ->and($people->settings(2)->changed())->toHaveCount(7);
    $flags = array_map(fn ($id) => $people->settings($id)->toArray(), range(1, 100));
    expect(array_map(fn ($flag) => count(array_filter(array_column($flags, $flag))), array_keys($flags[0])))
        ->toBe([85, 90, 75, 70, 65, 85, 80]);
    expect(array_sum(array_filter($totals, fn ($key) => str_starts_with($key, 'private/'), ARRAY_FILTER_USE_KEY)))
        ->toBeGreaterThanOrEqual(10000);
})->with([0, 147, 2026, 2147483647]);

it('allocates the last possible unique pair exactly once even with a small odd message budget', function () {
    foreach ([4, 5, 8, 13, 19] as $users) {
        $pairs = intdiv($users * ($users - 1), 2);
        $s = Dataset::from(['profile' => 'small', 'users' => $users, 'private' => $pairs, 'messages' => 8 * ($pairs + 6) + 35 + $users]);
        $graph = new SocialGraph(new People($s));
        $counts = (new Timeline($s))->counts($graph->introductions());
        expect($graph->requests)->toBe([])
            ->and(array_unique(array_map(fn ($p) => min($p['a'], $p['b']).'/'.max($p['a'], $p['b']), $graph->pairs)))->toHaveCount($pairs)
            ->and(array_sum($counts) + $graph->introductions())->toBe($s->messages)
            ->and(min($counts))->toBeGreaterThanOrEqual(8);
    }
});

it('keeps the dates chronological across both Vilnius clock changes', function (string $reference) {
    $s = Dataset::from(compact('reference'));
    $timeline = new Timeline($s);
    $ref = $s->reference->getTimestamp();
    foreach (['group/1' => 314, 'private/1' => 250, 'group/10' => 200, 'private/2' => 22, 'self/1' => 9] as $key => $count) {
        $dates = [];
        for ($i = 0; $i < $count; $i++) {
            array_push($dates, ...$timeline->burst($key, $i, $count, 1));
        }
        $chronological = $dates;
        sort($chronological, SORT_NUMERIC);
        expect($dates)->toBe($chronological)->and(end($dates))->toBeLessThan($ref);
        if ($key === 'group/1') {
            expect(reset($dates))->toBe($ref - 180 * 86400);
        }
    }
    expect($timeline->burst('group/10', 199, 200, 10)[4])->toBeLessThan($timeline->burst('private/2', 21, 22, 10)[0])
        ->and($timeline->burst('private/2', 21, 22, 10)[7])->toBeLessThan($timeline->burst('group/10', 199, 200, 10)[7]);
})->with(['2025-03-30T06:00:00+03:00', '2025-10-26T04:30:00+02:00']);

it('keeps an identical logical transcript when the commit interval changes or a run is resumed', function () {
    $digest = function (int $batch, ?array $stored = null): array {
        $s = Dataset::from(['profile' => 'small', 'batch' => $batch, 'reference' => '2025-09-01'], $stored);
        $graph = new SocialGraph(new People($s));
        $chats = [];
        foreach ($graph->groups as $n => $group) {
            $chats["group/{$n}"] = ['topic' => $group['topic'], 'members' => array_flip($group['members'])];
        }
        $counts = (new Timeline($s))->counts($graph->introductions());
        $deck = new Episodes($graph, []);
        $hash = hash_init('sha256');
        foreach ($deck->batches($chats, $counts) as $page) {
            self::assertLessThanOrEqual($batch, count($page) * 8);
            foreach ($page as $plan) {
                $script = $deck->script($plan, $chats[$plan['key']]);
                hash_update($hash, json_encode([$plan['id'], $script], JSON_THROW_ON_ERROR));
            }
        }

        return [hash_final($hash), $s->jsonSerialize()];
    };
    [$expected, $stored] = $digest(8);
    expect($digest(97, $stored)[0])->toBe($expected)
        ->and($digest(5000)[0])->toBe($expected)
        ->and(DB::table('demo_datasets')->count())->toBe(0);
});

it('keeps eight turns per private exchange with valid local quotes and consistent objects', function () {
    $s = Dataset::from(['reference' => '2025-11-12']);
    $people = new People($s);
    $counts = [];
    foreach (['ru', 'lt', 'en'] as $language) {
        $topics = PrivateDialogue::library($language);
        expect($topics)->toHaveKey(0);
        foreach ($topics as $topic => $stories) {
            $counts[$language][$topic] = count($stories);
            foreach ($stories as $story) {
                foreach (range(1, 15) as $take) {
                    $rows = PrivateDialogue::render($story, [1, 2], $people->people, $s, $language, "sample/{$take}", $topic);
                    $bodies = array_column($rows, 'body');
                    $sample = implode("\n", $bodies);
                    $valid = count($rows) === 8 && ! in_array('', $bodies, true)
                        && mb_check_encoding($sample) && ! preg_match('/[@|~{}\[\]]| +\n|\n +|  /u', $sample)
                        && count(array_unique(array_column($rows, 'person'))) === 2;
                    foreach ($rows as $j => $row) {
                        $reply = $row['reply'];
                        $valid = $valid && mb_strlen($row['body']) <= 1700 &&
                            ($reply === null || ($reply < $j && $rows[$reply]['person'] !== $row['person']));
                    }
                    self::assertTrue($valid, "Invalid {$language} dialogue {$story['heading']} in variant {$take}.");
                }
            }
        }
    }
    expect(array_keys($counts['ru']))->toEqualCanonicalizing(range(0, 10));
});

it('preserves ordered chapters and dates for a long conversation and never claims absent photos', function () {
    $s = Dataset::from(['reference' => '2025-12-24T20:30:00Z', 'without-media' => true]);
    $graph = new SocialGraph(new People($s));
    $chat = ['members' => [1 => 402, 2 => 514], 'topic' => 5];
    $episodes = new Episodes($graph, []);
    $book = $personal = [];
    foreach ($episodes->batches(['private/1' => $chat], ['private/1' => 2000]) as $page) {
        foreach ($page as $plan) {
            $rows = $episodes->script($plan, $chat);
            if ($plan['dialogue']) {
                $heading = $plan['dialogue']['heading'];
                self::assertArrayNotHasKey($heading, $personal, "A personal exchange repeats in the same conversation: {$heading}");
                $personal[$heading] = true;
            }
            if ($plan['chapter']) {
                $book[] = $plan['chapter'][0];
                expect($plan['n'])->toBeGreaterThan(0)->toBeLessThan(247);
            }
            if ($plan['remaining'] < 3) {
                expect(implode(' ', array_column($rows, 'body')))->not->toContain('на фото', 'на миниатюру', 'и снимок');
            }
            self::assertSame([null], array_values(array_unique(array_column($rows, 'media'))));
        }
    }
    expect(count($personal))->toBeGreaterThan(15)
        ->and(array_unique($book))->toHaveCount(40)
        ->and(array_values(array_column(Correspondence::workshop(250), 0)))->toBe($book);
    $city = Highlights::lines('group/1', 0, true, [], $s->reference);
    expect($city[7][1])->toContain('завтра')->and($city[3][1])->toContain('майский');
    $library = Highlights::lines('self/1', 0, true, [], $s->reference);
    preg_match_all('~https://(\S+)~u', implode(' ', array_column($library, 1)), $bookmarks);
    expect($bookmarks[1])->toContain(
        'laravel.com/docs', 'livewire.laravel.com', 'alpinejs.dev', 'tailwindcss.com', 'vite.dev', 'www.php.net'
    );
});

it('matches ten one-off album scenes and alternates photographs without changing pet owners', function () {
    $spec = Dataset::from(['reference' => '2025-11-12']);
    $graph = new SocialGraph(new People($spec));
    $episodes = new Episodes($graph, []);
    $counts = (new Timeline($spec))->counts($graph->introductions());
    $chats = $special = $pictures = [];
    foreach ($graph->groups as $n => $group) {
        $chats["group/{$n}"] = ['topic' => $group['topic'], 'members' => array_flip($group['members'])];
    }
    foreach ($episodes->batches($chats, $counts) as $page) {
        foreach ($page as $plan) {
            $chat = $chats[$plan['key']];
            $rows = $episodes->script($plan, $chat);
            foreach ($rows as $j => $row) {
                if (! str_starts_with($row['media'] ?? '', 'album/')) {
                    continue;
                }
                $file = basename($row['media']);
                $pictures[$row['topic'].'/'.$file] = true;
                if ($file === '9.jpg') {
                    $special[$row['topic']] = $row['person'];
                    expect($j)->toBe(1)
                        ->and(count($rows))->toBe(8)
                        ->and($rows[2]['reply'])->toBe(1)
                        ->and(array_diff(array_column($rows, 'person'), array_keys($chat['members'])))->toBe([]);
                }
                if ($row['topic'] === 6 && (int) $file <= 6) {
                    self::assertSame([1 => 19, 15, 8, 24, 31, 28][(int) $file], $row['person']);
                }
            }
        }
    }
    expect($special)->toBe([1 => 4, 5, 7, 10, 2, 19, 4, 10, 18, 2])
        ->and(count($pictures))->toBeGreaterThanOrEqual(75);
});

it('continues a discussion in every group with five distinct, older and relevant quotes', function () {
    foreach ([true, false] as $quotes) {
        $spec = Dataset::from(['reference' => '2025-11-12', 'batch' => 8, 'replies' => $quotes ? 17 : 0]);
        $graph = new SocialGraph(new People($spec));
        $episodes = new Episodes($graph, []);
        $counts = (new Timeline($spec))->counts($graph->introductions());
        $chats = $seen = [];
        foreach ($graph->groups as $n => $group) {
            $chats["group/{$n}"] = ['topic' => $group['topic'], 'members' => array_flip($group['members'])];
        }
        foreach ($episodes->batches($chats, $counts) as $page) {
            foreach ($page as $plan) {
                if (! $plan['chapter'] || str_starts_with($plan['chapter'][0], 'listing/')) {
                    continue;
                }
                $key = $plan['key'];
                $rows = $episodes->script($plan, $chats[$key]);
                $first = $rows[0];
                $previous = $seen[$key] ?? null;
                if ($previous && $quotes) {
                    self::assertSame($previous['id'].'/7', $first['followup']);
                    self::assertNotSame($previous['actor'], $first['person']);
                    self::assertGreaterThan(7 * 86400, $first['at'] - $previous['at']);
                } else {
                    self::assertArrayNotHasKey('followup', $first);
                }
                self::assertSame([], array_diff(array_column($rows, 'person'), array_keys($chats[$key]['members'])));
                self::assertSame([$plan['chapter'][2]], array_values(array_unique(array_column($rows, 'language'))));
                $seen[$key] = [
                    'id' => $plan['id'], 'at' => $rows[7]['at'], 'actor' => $rows[7]['person'],
                    'count' => ($previous['count'] ?? 0) + 1,
                ];
            }
        }
        expect(array_column($seen, 'count'))->toBe(array_fill(0, 10, 6));
    }
});

it('recognizes the long route, two-link bookmarks and thematic project links under the real panel settings', function () {
    $spec = Dataset::from(['reference' => '2025-11-12']);
    $notes = Highlights::lines('self/1', 0, true, [], $spec->reference);
    $links = static fn (string $body) => collect(Wirechat::linkifyMessage($body))
        ->where('is_link', true)->pluck('href')->all();
    $route = $links($notes[6][1]);
    expect($route)->toHaveCount(1)
        ->and(strlen($route[0]))->toBeGreaterThan(100)
        ->and($route[0])->toContain('?from=', '&mode=', '&stops=', '&day=')
        ->and($links($notes[3][1]))->toHaveCount(2);
    $groups = (new SocialGraph(new People($spec)))->groups;
    foreach ($groups as $n => $group) {
        $urls = [];
        foreach (GroupProjects::schedule($spec, "group/{$n}", 170, $group['members']) as $chapter) {
            foreach ($chapter[1] as [, $body]) {
                if (str_contains($body, 'https://')) {
                    $found = $links($body);
                    self::assertCount(substr_count($body, 'https://'), $found, "Unrecognized link in group/{$n}, {$chapter[0]}");
                    array_push($urls, ...$found);
                }
            }
        }
        expect(count(array_unique($urls)))->toBeGreaterThanOrEqual(2);
    }
});

it('assigns each classified and product photo to a distinct Vilnius seller with or without media', function () {
    $sellers = $items = [];
    foreach ([true, false] as $media) {
        $spec = Dataset::from(['reference' => '2025-11-12', 'without-media' => ! $media]);
        $people = new People($spec);
        $graph = new SocialGraph($people);
        $episodes = new Episodes($graph, []);
        $counts = (new Timeline($spec))->counts($graph->introductions());
        $market = ['topic' => 10, 'members' => array_flip($graph->groups[10]['members'])];
        $owners = [];
        foreach ($episodes->batches(['group/10' => $market], $counts) as $page) {
            foreach ($page as $plan) {
                if (! str_starts_with($plan['chapter'][0] ?? '', 'listing/')) {
                    continue;
                }
                $rows = $episodes->script($plan, $market);
                $product = $plan['chapter'][0];
                $seller = $rows[0]['person'];
                self::assertArrayNotHasKey($product, $owners);
                $owners[$product] = $seller;
                self::assertSame('Vilnius', $people->people[$seller]['city']);
                self::assertSame($seller, $rows[1]['person']);
                self::assertNotSame($seller, $rows[2]['person']);
                self::assertArrayNotHasKey('followup', $rows[0]);
                self::assertNull($rows[1]['reply']);
                if ($media) {
                    self::assertNull($rows[1]['body']);
                    $items[] = $rows[1]['media'];
                    self::assertSame('album/listing-'.basename($product).'.jpg', $rows[1]['media']);
                    self::assertFileExists(dirname(__DIR__).'/Albums/10/'.basename($rows[1]['media']));
                } else {
                    self::assertNotEmpty($rows[1]['body']);
                    self::assertSame([null], array_values(array_unique(array_column($rows, 'media'))));
                }
            }
        }
        expect(array_unique($owners))->toHaveCount(27);
        if (! $media) {
            self::assertSame($sellers, $owners);
        }
        $sellers = $owners;
    }
    expect(array_unique($items))->toHaveCount(27);
});

it('orders the attachment, caption and answer in eighty photo exchanges without assigning a pet to a new owner', function () {
    $spec = Dataset::from(['reference' => '2025-11-12']);
    $people = new People($spec);
    $photos = [];
    foreach (range(1, 10) as $topic) {
        foreach (range(0, 15) as $offset) {
            $story = PrivateDialogue::photo($spec, $topic, $offset);
            $photos[] = $topic.'/'.$story['photo'];
            $picture = (int) basename($story['photo']);
            $owner = $topic === 6 ? ([1 => 19, 15, 8, 24, 31, 28][$picture] ?? 2) : 2;
            $members = [1, $owner];
            foreach (range(1, 8) as $sample) {
                $rows = PrivateDialogue::render($story, $members, $people->people, $spec, 'ru', "photo/{$topic}/{$offset}/{$sample}", $topic);
                $text = implode(' ', array_column($rows, 'body'));
                $valid = count($rows) === 8 && $rows[0]['media'] === $story['photo'] && $rows[0]['body'] === null
                    && $rows[0]['person'] === $rows[1]['person'] && $rows[0]['person'] !== $rows[2]['person']
                    && $rows[1]['reply'] === null && $rows[2]['reply'] === 0 && mb_check_encoding($text)
                    && ! preg_match('/[@|~{}\[\]]| +\n|\n +|  /u', $text);
                if ($topic === 6 && $picture <= 6) {
                    $valid = $valid && $rows[0]['person'] === $owner;
                }
                self::assertTrue($valid, "Mismatch in {$story['heading']} variant {$sample}.");
            }
        }
    }
    expect(array_unique($photos))->toHaveCount(160);
});

it('varies complete photo exchanges deterministically across first and alternate albums', function () {
    $spec = Dataset::from(['reference' => '2025-11-12', 'seed' => 2026]);
    $users = (new People($spec))->people;
    foreach (range(1, 10) as $topic) {
        $seen = [];
        for ($offset = 0; $offset < 8 * 32; $offset++) {
            $story = PrivateDialogue::photo($spec, $topic, $offset);
            $rows = PrivateDialogue::render($story, [1, 2], $users, $spec, 'ru', "rotation/{$topic}/{$offset}", $topic);
            $signature = hash('xxh128', implode('|', array_column($rows, 'body')));
            self::assertArrayNotHasKey($signature, $seen, "Duplicate exchange for {$story['heading']} in round {$offset}.");
            $seen[$signature] = true;
        }
    }
});
