<?php

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Symfony\Component\Finder\Finder;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chats\Requests;
use Wirechat\Wirechat\Livewire\Chats\Settings\Notifications;
use Wirechat\Wirechat\Livewire\New\Chat as NewChat;

beforeEach(function () {
    // The dialogs answer 403 while the panel has their action off.
    testPanelProvider()->createChatAction()->createGroupAction();
    testPanelProvider()->registerRoutes(true);
});

it('never nests a link inside a button', function () {
    $offenders = [];

    foreach (Finder::create()->files()->in(__DIR__.'/../../resources/views')->name('*.blade.php') as $view) {
        if (preg_match('/<button\b(?:[^>"]|"[^"]*")*>\s*<(a\s|x-wirechat::dropdown-link)/s', $view->getContents())) {
            $offenders[] = $view->getRelativePathname();
        }
    }

    expect($offenders)->toBe([]);
});

it('names the chat controls and keeps the file inputs focusable', function () {
    testPanelProvider()->emojiPicker()->attachments();

    $auth = User::factory()->create();
    $conversation = $auth->createConversationWith(User::factory()->create());

    $html = Livewire::actingAs($auth)
        ->test(Chat::class, ['conversation' => $conversation->id, 'panel' => testPanelProvider()->getId()])
        ->assertSeeHtml('aria-label="Message"')
        ->assertSeeHtml('aria-label="Emoji"')
        ->assertSeeHtml('aria-label="Chat options"')
        ->assertSeeHtml('aria-label="Attach"')
        ->html();

    preg_match_all('/<input\b(?:[^>"]|"[^"]*")*type="file"(?:[^>"]|"[^"]*")*>/s', $html, $inputs);

    expect($inputs[0])->not->toBeEmpty();

    foreach ($inputs[0] as $input) {
        expect($input)->toContain('sr-only')
            ->not->toContain('display: none')
            ->not->toMatch('/\shidden[\s>]/');
    }
});

it('offers new chat results as buttons under a named dialog', function () {
    $auth = User::factory()->create();
    User::factory()->create(['name' => 'Findable Person']);

    Livewire::actingAs($auth)
        ->test(NewChat::class, ['panel' => testPanelProvider()->getId()])
        ->set('search', 'Findable')
        ->assertSeeHtml('data-wc-dialog-title')
        ->assertSeeHtml('<button type="button"'."\n".'                                    wire:click="createConversation(');
});

it('opens the member menu from a button', function () {
    $auth = User::factory()->create();
    $conversation = $auth->createGroup('Test');
    $conversation->addParticipant(User::factory()->create(['name' => 'Jane Member']));

    Livewire::actingAs($auth)
        ->test(Members::class, ['conversation' => $conversation, 'panel' => testPanelProvider()->getId()])
        ->assertSeeHtml('aria-label="Actions for Jane Member"')
        ->assertDontSeeHtml('aria-modal');
});

it('marks the message request tabs as a tab list', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(Requests::class, ['panel' => testPanelProvider()->getId()])
        ->assertSeeHtml('role="tablist"')
        ->assertSeeHtml('role="tab"')
        ->assertSeeHtml('aria-selected="true"')
        ->assertSeeHtml('role="tabpanel"');
});

it('names the notification switches', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(Notifications::class, ['panel' => testPanelProvider()->getId()])
        ->assertSeeHtml('aria-label="'.__('wirechat::chats.settings.notifications.options.'.array_key_first(__('wirechat::chats.settings.notifications.options')).'.label').'"');
});

it('keeps the toast live region outside the element that hides', function () {
    $html = Blade::render('<x-wirechat::toast />');

    expect(strpos($html, 'aria-live="polite"'))->toBeLessThan(strpos($html, 'x-show="bannerVisible"'));
});
