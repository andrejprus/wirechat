<?php

use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Wirechat\Wirechat\Tests\Fixtures\Islands\IslandProbe;
use Wirechat\Wirechat\Tests\Support\IslandRequest;
use Wirechat\Wirechat\Tests\Support\LivewireProbe;

it('counts transferred fragments even without root html and does not add encoded bytes twice', function () {
    View::addNamespace('island-probe', dirname(__DIR__, 2).'/Fixtures/Islands/views');
    $probe = app(LivewireProbe::class);
    [$component, $mount] = $probe->measure(fn () => Livewire::test(IslandProbe::class));
    expect($mount['root_renders'])->toBe(1)
        ->and($mount['mounts'])->toBe(1)
        ->and($mount['island_renders'])->toBeGreaterThan(1)
        ->and($mount['fragment_count'])->toBe(0)
        ->and($mount['root_html'])->toBe(strlen($component->html(false)))
        ->and($mount['island_memo'])->toBe(strlen(json_encode($component->snapshot['memo']['islands'])));

    [, $linked] = $probe->measure(fn () => IslandRequest::call($component, 'linked', 'advance'));
    $fragments = $component->effects['islandFragments'];
    $length = strlen(implode('', $fragments));
    expect($linked['root_html'])->toBe(0)
        ->and($linked['renders'])->toBe(0)
        ->and($linked['root_renders'])->toBe(0)
        ->and($linked['mounts'])->toBe(0)
        ->and($linked['island_renders'])->toBe(2)
        ->and($linked['fragment_count'])->toBe(2)
        ->and($linked['total_html'])->toBe($length)->toBeGreaterThan(0)
        ->and($linked['island_markers'])->toBeGreaterThan(0)->toBeLessThan($length)
        ->and($linked['fragment_json'])->toBe(strlen(json_encode($fragments)))
        ->and($linked['fragment_json_overhead'])->toBe($linked['fragment_json'] - $length)
        ->and($linked['root_json'])->toBe(0)
        ->and($linked['effects_json'])->toBe(strlen(json_encode($component->effects)))
        ->and($linked['other_effects_json'])->toBeGreaterThan(0)
        ->and($linked['response'])->toBeGreaterThan($linked['fragment_json'])
        ->and($linked['request_json'])->toBeGreaterThan($linked['snapshot']);

    [, $mixed] = $probe->measure(fn () => $component->call('refreshIncluded'));
    expect($mixed['root_html'])->toBeGreaterThan(0)
        ->and($mixed['root_json'])->toBe(strlen(json_encode($component->effects['html'])))
        ->and($mixed['root_json_overhead'])->toBe($mixed['root_json'] - $mixed['root_html'])
        ->and($mixed['fragment_html'])->toBeGreaterThan(0)
        ->and($mixed['total_html'])->toBe(strlen($component->effects['html'].$component->effects['islandFragments'][0]));
});

it('rejects unknown effect shapes instead of reporting an empty fragment', function (mixed $fragments) {
    LivewireProbe::effectSizes(['islandFragments' => $fragments]);
})->with([[null], ['html'], [[['html' => 'invalid']]], [['wrong' => 'shape']]])->throws(UnexpectedValueException::class);
