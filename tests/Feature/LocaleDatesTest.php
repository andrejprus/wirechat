<?php

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Js;
use Livewire\Livewire;
use Wirechat\Wirechat\Helpers\Helper;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Show;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers;

afterEach(fn () => Carbon::setTestNow());

it('writes the invite link creation date in the order of the locale', function (string $locale, string $expected) {
    testPanelProvider()->groupInvitations();
    Carbon::setTestNow('2026-03-05 14:07:00');

    $owner = User::factory()->create();
    $invite = primaryInviteFor($owner);
    app()->setLocale($locale);

    Livewire::actingAs($owner)
        ->test(Show::class, ['conversation' => $invite->inviteable->conversation, 'invite' => $invite, 'panel' => testPanelProvider()->getId()])
        ->assertSee($expected);
})->with([
    ['en', 'Mar 5, 2026 2:07 PM'],
    ['de', '05.03.2026 14:07'],
    ['fr', '05/03/2026 14:07'],
    ['tr', '05.03.2026 14:07'],
    ['ru', '05.03.2026 14:07'],
    ['lt', '2026-03-05 14:07'],
]);

// The browser reformats message date separators with Intl; this is what shows without it.
it('writes an older message date in the order of the locale', function (string $locale, string $expected) {
    Carbon::setTestNow('2026-04-09 12:00:00');
    app()->setLocale($locale);

    expect(Helper::formatChatDate(Carbon::parse('2026-03-05 09:00:00')))->toBe($expected);
})->with([
    ['en', '05/03/2026'],
    ['de', '05/03/2026'],
    ['fr', '05/03/2026'],
    ['tr', '05/03/2026'],
    ['ru', '05.03.2026'],
    ['lt', '2026-03-05'],
]);

it('says of a banned person that they are banned, not that you cannot join', function (string $locale) {
    $owner = User::factory()->create();
    $conversation = $owner->createGroup('Group');
    $banned = User::factory()->create(['name' => 'Micheal']);
    $conversation->addParticipant($banned)->banByAdmin($owner);
    app()->setLocale($locale);

    $key = 'wirechat::chat.group.add_members.messages.member_blocked';
    expect(__($key))->not->toBe($key);

    Livewire::actingAs($owner)
        ->test(AddMembers::class, ['conversation' => $conversation, 'panel' => testPanelProvider()->getId()])
        ->set('search', 'Micheal')
        ->assertSee('Micheal')
        ->assertSee(__($key))
        ->assertDontSee(__('wirechat::chat.group.join.lobby.labels.join_blocked'));
})->with(['en', 'de', 'fr', 'tr', 'ru', 'lt']);

it('gives the emoji picker its interface in the language of the app', function (string $locale, string $search) {
    testPanelProvider()->emojiPicker();

    $user = User::factory()->create();
    $conversation = $user->createConversationWith(User::factory()->create());
    app()->setLocale($locale);

    $strings = __('wirechat::chat.emoji_picker');
    expect($strings['searchLabel'])->toBe($search)
        ->and($strings['skinTones'])->toHaveCount(6)
        ->and($strings['skinToneLabel'])->toContain('{skinTone}');

    Livewire::actingAs($user)
        ->test(Chat::class, ['conversation' => $conversation->id, 'panel' => testPanelProvider()->getId()])
        ->assertSeeHtml('x-init="$el.i18n = '.Js::from($strings)->toHtml().'"');
})->with([['ru', 'Искать'], ['lt', 'Ieškoti']]);
