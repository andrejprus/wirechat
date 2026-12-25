<?php

/*
 * A second click before the answer would repeat the action, so the control is
 * disabled while its request runs.
 */

test('controls that act on the server are disabled while their request runs', function (string $view, string $method) {
    $source = file_get_contents(dirname(__DIR__, 2)."/resources/views/livewire/{$view}.blade.php");

    // Each control that calls the method also waits for it.
    preg_match_all('/wire:click="(?:\'?)'.$method.'\b/', $source, $calls);

    expect(count($calls[0]))->toBeGreaterThan(0)
        ->and(substr_count($source, 'wire:loading.attr="disabled" wire:target="'.$method.'"'))->toBe(count($calls[0]));
})->with([
    ['chats/settings/security-privacy', 'toggleGroupsCanAddMe'],
    ['chats/settings/security-privacy', 'toggleReadReceipts'],
    ['chat/partials/body', 'reactToMessage'],
    ['chat/group/members/list', 'loadMore'],
    ['chat/group/members/list', 'sendMessage'],
    ['chat/group/members/list', 'makeAdmin'],
    ['chat/group/members/list', 'dismissAdmin'],
    ['chat/group/members/list', 'removeFromGroup'],
    ['chat/group/members/list', 'banMember'],
    ['chat/group/members/past', 'loadMore'],
    ['new/chat', 'createConversation'],
    ['chat/group/links/links', 'resetLink'],
]);

test('the notification switches are disabled while one is saved', function () {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/views/livewire/chats/settings/notifications.blade.php');

    expect($source)->toContain('wire:loading.attr="disabled" wire:target="toggleNotificationSetting"');
});
