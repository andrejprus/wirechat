<?php

/**
 * Audit evidence (Phase 01): where the bytes of one rendered message go. Renders the
 * window with 10 and with 110 messages and compares the difference.
 *   BENCH_OUT=html.jsonl vendor/bin/pest tests/Bench/HtmlCompositionTest.php
 */

require_once __DIR__.'/SweepSupport.php';

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;

uses(BenchCase::class);

function htmlParts(string $html): array
{
    $sum = function (string $pattern) use ($html): int {
        preg_match_all($pattern, $html, $m);

        return array_sum(array_map('strlen', $m[0]));
    };

    return [
        'total' => strlen($html),
        'class_attributes' => $sum('/\sclass="[^"]*"/'),
        'alpine_and_wire_attributes' => $sum('/\s(?:x-[\w:.\-]+|wire:[\w:.\-]+|@[\w:.\-]+|:[\w\-]+)(?:="[^"]*")?/'),
        'svg_elements' => $sum('/<svg\b.*?<\/svg>/s'),
        'comments' => $sum('/<!--.*?-->/s'),
        'whitespace_runs' => $sum('/\s{2,}/'),
        'livewire_block_markers' => $sum('/<!--\[if (?:END)?BLOCK\]><!\[endif\]-->/'),
        'after_collapsing_whitespace' => strlen((string) preg_replace('/\s{2,}/', ' ', $html)),
    ];
}

it('splits the message html', function () {
    benchBoot();
    DB::beginTransaction();
    $data = benchSeedChat(200, 200);
    DB::commit();
    test()->actingAs(User::findOrFail($data['me']->id));
    $parts = fn (int $n) => htmlParts(Livewire::test(Chat::class, ['conversation' => $data['conversation']->id, 'chunk' => $n])->html());
    $small = $parts(10);
    $big = $parts(110);
    $per = [];
    foreach ($big as $key => $value) {
        $per[$key] = (int) round(($value - $small[$key]) / 100);
    }
    benchWrite('html-per-message', ['bytes_per_message' => $per, 'note' => 'categories overlap']);
});
