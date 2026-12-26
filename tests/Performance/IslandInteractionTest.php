<?php

use App\Models\User;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Wirechat\Wirechat\Tests\Fixtures\Islands\IslandProbe;
use Wirechat\Wirechat\Tests\Support\IslandRequest;
use Wirechat\Wirechat\Tests\Support\LivewireProbe;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\TestCase;

uses(TestCase::class);

it('measures real named call metadata, root, linked, mixed and failed effects separately', function () {
    PerformanceFixtures::guard();
    View::addNamespace('island-probe', dirname(__DIR__).'/Fixtures/Islands/views');
    $this->actingAs(new User);
    $probe = app(LivewireProbe::class);
    $results = [];
    $measure = function (string $operation, Closure $request, int $root, int $fragments, int $status = 200) use ($probe, &$results) {
        [$result, $metrics] = $probe->measure($request);
        expect($metrics['status'])->toBe($status)
            ->and($metrics['root_renders'])->toBe($root)
            ->and($metrics['fragment_count'])->toBe($fragments)
            ->and($metrics['island_renders'])->toBeGreaterThanOrEqual($fragments)
            ->and($metrics['remounts'])->toBe(0);
        $results[$operation] = $metrics;

        return $result;
    };
    $component = $measure('mount with placeholders', fn () => Livewire::test(IslandProbe::class), 1, 0);
    $measure('deferred activation', fn () => IslandRequest::call($component, 'deferred', '__lazyLoadIsland'), 0, 1);
    $measure('lazy activation', fn () => IslandRequest::call($component, 'lazy', '__lazyLoadIsland'), 0, 1);
    $measure('refresh', fn () => $component->call('$refresh'), 1, 0);
    $measure('outside', fn () => $component->call('advance'), 1, 0);
    $measure('inside', fn () => IslandRequest::call($component, 'editor', 'advance'), 0, 1);
    $measure('model', fn () => IslandRequest::call($component, 'editor', '$commit', updates: ['input' => 'ok!']), 0, 1);
    $measure('unchanged target', fn () => IslandRequest::call($component, 'editor'), 0, 1);
    $measure('linked', fn () => IslandRequest::call($component, 'linked', 'advance'), 0, 2);
    $measure('nested outer', fn () => IslandRequest::call($component, 'outer'), 0, 1);
    $measure('nested inner', fn () => IslandRequest::call($component, 'inner'), 0, 1);
    $measure('event', fn () => $component->dispatch('probe-refresh'), 1, 0);
    $measure('targeted event', fn () => IslandRequest::call($component, 'editor', '__dispatch', ['probe-refresh', []]), 0, 1);
    $measure('root and fragment', fn () => $component->call('refreshIncluded'), 1, 1);
    $measure('renderless', fn () => IslandRequest::call($component, 'editor', 'acknowledge'), 0, 0);
    $measure('invalid', fn () => IslandRequest::call($component, 'editor', 'save', updates: ['input' => 'x']), 0, 1)->assertHasErrors('input');
    $measure('correction', fn () => IslandRequest::call($component, 'editor', 'save', updates: ['input' => 'valid']), 0, 1)->assertHasNoErrors();
    $measure('authorized', fn () => IslandRequest::call($component, 'editor', 'restricted'), 0, 1);
    auth()->forgetGuards();
    $measure('denied', fn () => IslandRequest::call($component, 'editor', 'restricted'), 0, 0, 403);

    if ($out = getenv('WIRECHAT_ISLANDS_OUT')) {
        file_put_contents($out, json_encode($results, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n", LOCK_EX);
    }
});
