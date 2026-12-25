<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\New\Group;

/*
 * wire:click leaves the browser's default action alone (only wire:submit
 * prevents it), so a control with a click handler must not also navigate or submit.
 */

/** @return list<string> The opening tags of the elements with the given name. */
function openingTags(string $html, string $name): array
{
    preg_match_all('/<'.$name.'\b(?:"[^"]*"|\'[^\']*\'|[^>"\'])*>/s', $html, $tags);

    return $tags[0];
}

/** @return list<string> The buttons with wire:click inside the forms. */
function formActionButtons(string $html): array
{
    preg_match_all('/<form\b.*?<\/form>/s', $html, $forms);

    return array_values(array_filter(
        openingTags(implode('', $forms[0]), 'button'),
        fn (string $button): bool => str_contains($button, 'wire:click'),
    ));
}

beforeEach(function () {
    testPanelProvider()->createChatAction()->createGroupAction();
    testPanelProvider()->registerRoutes(true);
});

it('keeps buttons with their own action from submitting the surrounding form', function () {
    $auth = User::factory()->create();
    $panel = testPanelProvider()->heart()->getId();
    $group = $auth->createGroup('Test');

    $pages = [
        'chat footer' => Livewire::actingAs($auth)->test(Chat::class, ['conversation' => $group->id, 'panel' => $panel])->html(),
        'new group' => Livewire::actingAs($auth)->test(Group::class, ['panel' => $panel])
            ->set('photo', UploadedFile::fake()->image('photo.png'))
            ->html(),
    ];

    foreach ($pages as $page => $html) {
        $buttons = formActionButtons($html);

        expect($buttons)->not->toBeEmpty($page);

        foreach ($buttons as $button) {
            expect($button)->toContain('type="button"');
        }
    }
});

it('saves the group name by submitting its form', function () {
    $auth = User::factory()->create();
    $group = $auth->createGroup('Test');

    $html = Livewire::actingAs($auth)
        ->test(Info::class, ['conversation' => $group, 'panel' => testPanelProvider()->getId()])
        ->html();

    $save = array_values(array_filter(
        openingTags($html, 'button'),
        fn (string $button): bool => str_contains($button, '@click="editing=false"') && str_contains($button, 'x-show="editing"'),
    ));

    expect($html)->toContain('wire:submit="updateGroupName"')
        ->and($save)->not->toBeEmpty()
        ->and($save[0])->not->toContain('type="button"');
});

it('gives a conversation in the list either a link or a click handler', function (bool $widget) {
    $auth = User::factory()->create();
    $auth->createConversationWith(User::factory()->create(), 'hello');

    $html = Livewire::actingAs($auth)
        ->test(Chats::class, ['widget' => $widget, 'panel' => testPanelProvider()->getId()])
        ->html();

    $rows = array_values(array_filter(
        openingTags($html, 'a'),
        fn (string $link): bool => str_contains($link, 'rounded-2xl'),
    ));

    expect($rows)->toHaveCount(1)
        ->and(str_contains($rows[0], 'href="'))->toBe(! $widget)
        ->and(str_contains($rows[0], '@click="'))->toBe($widget);
})->with(['page' => false, 'widget' => true]);
