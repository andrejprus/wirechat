<?php

use App\Models\User;
use Livewire\Livewire;
use Symfony\Component\Finder\Finder;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Info;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Livewire\New\Group;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Traits\Actionable;
use Wirechat\Wirechat\Traits\Actor;

arch('app')
    ->expect('Wirechat\Wirechat')
    ->not->toUse(['die', 'dd', 'dump']);

arch('Traits test ')
    ->expect('Wirechat\Wirechat\Traits')
    ->toBeTraits();

arch('Make sure Actor is only used in Participant Model')
    ->expect(Actor::class)
    ->toOnlyBeUsedIn(Participant::class);

arch('Make sure Actionable is used in Conversation Model')
    ->expect(Actionable::class)
    ->toBeUsedIn(Conversation::class);

arch('Ensure Widget Trait is used in Components')
    ->expect(Widget::class)
    ->toBeUsedIn([
        Chat::class,
        Chats::class,
        Wirechat\Wirechat\Livewire\New\Chat::class,
        Group::class,
        // 'Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers',
        Info::class,
        Members::class,
    ]);

it('js encodes dynamic blade action arguments', function () {
    $viewsPath = dirname(__DIR__, 2).'/resources/views';
    $patterns = [
        'raw Blade expression in wire:click arguments' => '/wire:click(?:\.\w+)*="[^"]*\{\{/',
        'raw Blade expression in Alpine or DOM event arguments' => '/(?:@click|@change|x-on:[^=]+|onclick)="[^"]*\{\{/',
        'manual json_encode in Blade action arguments' => '/(?:@click|@change|x-on:[^=]+|onclick|wire:click(?:\.\w+)*)="[^"]*json_encode\(/',
        'PHP-built JavaScript action snippets' => '/\$[A-Za-z0-9_]+Action\s*=/',
    ];
    $violations = [];

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($viewsPath, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($files as $file) {
        if (! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        $contents = file_get_contents($file->getPathname());
        // Blade compiles attributes on x-components before rendering them.
        $contents = preg_replace('/<x-[^>]*>/s', '', $contents) ?? $contents;

        foreach ($patterns as $description => $pattern) {
            if (preg_match($pattern, $contents) === 1) {
                $violations[] = str_replace($viewsPath.'/', '', $file->getPathname()).': '.$description;
            }
        }
    }

    expect($violations)->toBeEmpty();
});

it('keeps PHP blocks out of the blade views', function () {
    $violations = [];

    $root = dirname(__DIR__, 2);

    foreach (Finder::create()->files()->in([$root.'/resources/views', $root.'/resources/demo/views'])->name('*.blade.php') as $view) {
        if (preg_match('/@(?:end)?php\b|<\?(?:php|=)/', $view->getContents()) === 1) {
            $violations[] = str_replace($root.'/', '', $view->getPathname());
        }
    }

    expect($violations)->toBeEmpty('Prepare the data in PHP: render(), a view composer or a support class.');
});

it('prepares the variables of a partial that the application has published', function () {
    $directory = sys_get_temp_dir().'/wirechat-published-'.uniqid();
    mkdir($directory.'/livewire/chats/partials', recursive: true);
    file_put_contents($directory.'/livewire/chats/partials/header.blade.php', '<div>published:{{ $hasHeaderMenuActions ? "menu" : "plain" }}</div>');
    view()->prependNamespace('wirechat', $directory);

    testPanelProvider()->heading('Chats')->settings();

    Livewire::actingAs(User::factory()->create())
        ->test(Chats::class)
        ->assertSee('published:menu');

    unlink($directory.'/livewire/chats/partials/header.blade.php');
});

it('closes modals and drawers with events their Livewire.on listeners receive', function () {
    // Livewire.on() ignores the plain DOM events that Alpine's $dispatch() sends.
    foreach (Finder::create()->files()->name('*.blade.php')->in(__DIR__.'/../../resources/views') as $file) {
        expect(preg_match('/(x-on:|@)click[\w.]*="\s*\$dispatch\(\'close(ChatListDrawer|ChatDrawer|WirechatModal)/', $file->getContents()))
            ->toBe(0, $file->getRelativePathname());
    }
});
