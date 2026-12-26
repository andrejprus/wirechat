<?php

use App\Models\User;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Wirechat\Wirechat\Tests\Fixtures\Islands\IslandProbe;
use Wirechat\Wirechat\Tests\Support\IslandRequest;

beforeEach(function () {
    View::addNamespace('island-probe', dirname(__DIR__, 2).'/Fixtures/Islands/views');
});

it('runs input hooks and the included view composer without rendering the parent on a live update', function () {
    $composed = [];
    View::composer(['island-probe::probe', 'island-probe::editor'], function ($view) use (&$composed) {
        $composed[] = $view->name();
        $view->with('composed', 'composed-'.$view->getData()['revision']);
    });

    $component = Livewire::test(IslandProbe::class)
        ->assertSee('Parent 0 root')
        ->assertSee('Editor 0 initial shared-0 isolated composed-0');
    expect($component->invade()->trace)->toContain('mount', 'render', 'rendering', 'rendered', 'dehydrate')
        ->and($composed)->toBe(['island-probe::probe', 'island-probe::editor']);

    $composed = [];
    IslandRequest::call($component, 'editor', '$commit', updates: ['input' => 'draft']);

    $effects = IslandRequest::effects($component);
    expect($component->invade()->trace)->toBe(['hydrate', 'updatedInput', 'with', 'dehydrate'])
        ->and($composed)->toBe(['island-probe::editor'])
        ->and(IslandRequest::snapshot($component)['data']['input'])->toBe('draft')
        ->and($effects)->not->toHaveKey('html')
        ->and($effects['islandFragments'])->toHaveCount(1)
        ->and($effects['islandFragments'][0])->toContain('Editor 0 draft shared-0 isolated composed-0');
});

it('updates every linked occurrence once and shares the computed value for the request', function () {
    $component = Livewire::test(IslandProbe::class);
    $linked = collect(IslandRequest::snapshot($component)['memo']['islands'])->where('name', 'linked');
    expect($linked)->toHaveCount(2)
        ->and($linked->pluck('token')->unique())->toHaveCount(2);

    IslandRequest::call($component, 'linked', 'advance', [3])->assertReturned(3);

    $effects = IslandRequest::effects($component);
    expect($effects)->not->toHaveKey('html')
        ->and($effects['islandFragments'])->toHaveCount(2)
        ->and($effects['islandFragments'][0])->toContain('Summary initial #3')
        ->and($effects['islandFragments'][1])->toContain('Detail initial #3')
        ->and($component->invade()->trace)->toBe(['hydrate', 'advance', 'with', 'computed', 'with', 'dehydrate']);
});

it('keeps ordinary islands out of parent updates and always islands out of sibling updates', function () {
    $component = Livewire::test(IslandProbe::class)
        ->assertSee('Always 0')->assertSee('Waiting')->assertDontSee('Skipped 0')
        ->dispatch('probe-refresh')->assertSet('revision', 1);

    $effects = IslandRequest::effects($component);
    expect($effects)->not->toHaveKey('islandFragments')
        ->and($effects['html'])->toContain('Parent 1 root', 'Always 1')
        ->not->toContain('Editor ')
        ->not->toContain('Waiting')
        ->not->toContain('Skipped ');

    IslandRequest::call($component, 'skipped');
    $effects = IslandRequest::effects($component);
    expect($effects)->not->toHaveKey('html')
        ->and($effects['islandFragments'])->toHaveCount(1)
        ->and($effects['islandFragments'][0])->toContain('Skipped 1')->not->toContain('Always ');

    // A bubbling listener can carry an origin element inside the editor.
    IslandRequest::call($component, 'editor', '__dispatch', ['probe-refresh', []]);
    $effects = IslandRequest::effects($component);
    expect($effects)->not->toHaveKey('html')
        ->and($effects['islandFragments'][0])->toContain('Editor 2 initial');
});

it('refreshes an unnamed region by the identity supplied on mount', function () {
    $component = Livewire::test(IslandProbe::class);
    $unnamed = collect(IslandRequest::snapshot($component)['memo']['islands'])
        ->sole(fn ($island) => $island['name'] === $island['token']);

    IslandRequest::call($component, $unnamed['name']);

    expect(IslandRequest::effects($component)['islandFragments'][0])->toContain('Unnamed 0');
});

it('refreshes nested regions independently after mounting them together', function () {
    $component = Livewire::test(IslandProbe::class)->assertSee('Outer 0')->assertSee('Inner 0');

    IslandRequest::call($component, 'outer', 'advance');
    expect(IslandRequest::effects($component)['islandFragments'][0])->toContain('Outer 1')->not->toContain('Inner ');

    IslandRequest::call($component, 'inner');
    expect(IslandRequest::effects($component)['islandFragments'][0])->toContain('Inner 1')->not->toContain('Outer ');
});

it('registers a child only when the lazy placeholder activates and loads deferred content separately', function () {
    $component = Livewire::test(IslandProbe::class)
        ->assertSee('wire:intersect.once="__lazyLoadIsland"', false)->assertSee('Loading lazy')
        ->assertSee('wire:init="__lazyLoadIsland"', false)->assertSee('Loading deferred')
        ->assertDontSee('Lazy 0')->assertDontSee('Late 0')->assertDontSee('Deferred 0');
    expect(array_column(IslandRequest::snapshot($component)['memo']['islands'], 'name'))->not->toContain('late');

    IslandRequest::call($component, 'deferred', '__lazyLoadIsland');
    expect(IslandRequest::effects($component)['islandFragments'][0])->toContain('Deferred 0')->not->toContain('Lazy 0');

    IslandRequest::call($component, 'lazy', '__lazyLoadIsland');
    expect(IslandRequest::effects($component)['islandFragments'][0])->toContain('Lazy 0', 'Late 0')
        ->and(array_column(IslandRequest::snapshot($component)['memo']['islands'], 'name'))->toContain('late');

    IslandRequest::call($component, 'late', 'advance');
    expect(IslandRequest::effects($component)['islandFragments'][0])->toContain('Late 1');
});

it('returns the requested insertion mode with the entire selected view', function (string $mode) {
    $component = Livewire::test(IslandProbe::class);
    IslandRequest::call($component, 'included', 'advance', mode: $mode);

    $effects = IslandRequest::effects($component);
    expect($effects)->not->toHaveKey('html')
        ->and($effects['islandFragments'])->toHaveCount(1)
        ->and($effects['islandFragments'][0])->toContain("mode={$mode}", 'Included 1 directive isolated');
})->with(['morph', 'append', 'prepend']);

it('delivers an explicit server fragment alongside the parent and lets runtime data override the directive', function () {
    $component = Livewire::test(IslandProbe::class)
        ->assertSee('Partial partial')->assertSee('Included 0 directive isolated')
        ->call('refreshIncluded');

    $effects = IslandRequest::effects($component);
    expect($effects['html'])->toContain('Parent 1 root')->not->toContain('Included ')
        ->and($effects['islandFragments'][0])->toContain('Included 1 runtime isolated');
});

it('renders local validation errors, then clears them and dispatches the success event', function () {
    $component = Livewire::test(IslandProbe::class);
    IslandRequest::call($component, 'editor', 'save', updates: ['input' => ''])
        ->assertHasErrors(['input' => 'required'])->assertNotDispatched('probe-saved');

    $message = IslandRequest::snapshot($component)['memo']['errors']['input'][0];
    expect(IslandRequest::effects($component)['islandFragments'][0])->toContain('role="alert"', e($message));

    IslandRequest::call($component, 'editor', 'save', updates: ['input' => 'valid'])
        ->assertHasNoErrors()->assertDispatched('probe-saved', revision: 1);
    expect(IslandRequest::effects($component)['islandFragments'][0])->toContain('Editor 1 valid')->not->toContain('role="alert"');
});

it('keeps the action authorization check on an island request after access is lost', function () {
    $this->actingAs(new User);
    $component = Livewire::test(IslandProbe::class);
    IslandRequest::call($component, 'editor', 'restricted')->assertSet('revision', 1);

    auth()->forgetGuards();
    IslandRequest::call($component, 'editor', 'restricted')->assertForbidden();
    expect(IslandRequest::effects($component))->toBeEmpty();
});

it('persists renderless state without sending HTML or fragments', function () {
    $component = Livewire::test(IslandProbe::class);
    IslandRequest::call($component, 'editor', 'acknowledge')->assertReturned(1);

    expect(IslandRequest::effects($component))->not->toHaveKeys(['html', 'islandFragments'])
        ->and(IslandRequest::snapshot($component)['data']['revision'])->toBe(1);
});

it('executes actions with an unknown island name and falls back to the parent render', function () {
    $component = Livewire::test(IslandProbe::class);
    IslandRequest::call($component, 'unknown', 'advance')->assertReturned(1);

    $effects = IslandRequest::effects($component);
    expect($effects)->not->toHaveKey('islandFragments')
        ->and($effects['html'])->toContain('Parent 1 root');
});
