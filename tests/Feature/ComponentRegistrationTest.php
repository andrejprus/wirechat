<?php

use Livewire\Livewire;
use Wirechat\Wirechat\Livewire as UI;

it('resolves every current and compatibility alias to the intended component after provider boot', function () {
    $contracts = [
        UI\Pages\Chats::class => ['wirechat.pages.index'],
        UI\Pages\Chat::class => ['wirechat.pages.view'],
        UI\Chats\Chats::class => ['wirechat.chats'],
        UI\Chats\ChatsDrawer::class => ['wirechat.chats.drawer'],
        UI\Chats\Requests::class => ['wirechat.chats.requests'],
        UI\Chats\Settings\Index::class => ['wirechat.chats.settings'],
        UI\Chats\Settings\Notifications::class => ['wirechat.chats.settings.notifications'],
        UI\Chats\Settings\SecurityPrivacy::class => ['wirechat.chats.settings.security-privacy'],
        UI\Modals\Modal::class => ['wirechat.modal'],
        UI\Widgets\Wirechat::class => ['wirechat'],
        UI\New\Chat::class => ['wirechat.new.chat'],
        UI\New\Group::class => ['wirechat.new.group'],
        UI\Chat\Chat::class => ['wirechat.chat'],
        UI\Chat\Info::class => ['wirechat.chat.info'],
        UI\Chat\Drawer::class => ['wirechat.chat.drawer'],
        UI\Chat\Group\Info::class => ['wirechat.chat.group.info'],
        UI\Chat\Group\Permissions::class => ['wirechat.chat.group.permissions'],
        UI\Chat\Group\Members\AddMembers::class => ['wirechat.chat.group.members.add', 'wirechat.chat.group.add-members'],
        UI\Chat\Group\Members\Members::class => ['wirechat.chat.group.members.list', 'wirechat.chat.group.members'],
        UI\Chat\Group\Members\PastMembers::class => ['wirechat.chat.group.members.past', 'wirechat.chat.group.past-members'],
        UI\Chat\Group\Members\Banned::class => ['wirechat.chat.group.members.banned', 'wirechat.chat.group.banned-members'],
        UI\Chat\Group\Links\Links::class => ['wirechat.chat.group.links.links', 'wirechat.chat.group.link.list', 'wirechat.chat.group.invite-link'],
        UI\Chat\Group\Links\ListLinks::class => ['wirechat.chat.group.links.list'],
        UI\Chat\Group\Links\Create::class => ['wirechat.chat.group.links.create', 'wirechat.chat.group.link.create', 'wirechat.chat.group.create-invite-link'],
        UI\Chat\Group\Links\Show::class => ['wirechat.chat.group.links.show', 'wirechat.chat.group.link.show', 'wirechat.chat.group.invite-link-details'],
        UI\Chat\Group\Links\Send::class => ['wirechat.chat.group.links.send', 'wirechat.chat.group.link.send', 'wirechat.chat.group.send-invite-link'],
        UI\Chat\Group\Join\Lobby::class => ['wirechat.chat.group.join.lobby'],
        UI\Chat\Group\Join\Requests::class => ['wirechat.chat.group.join.requests'],
    ];

    foreach ($contracts as $class => $aliases) {
        foreach ($aliases as $alias) {
            expect(Livewire::new($alias)::class)->toBe($class);
        }
    }

    expect(Livewire::exists('app.settings.profile'))->toBeFalse();
});

it('allows a host to override a single name without replacing its other aliases', function () {
    Livewire::component('wirechat.chat.group.members', UI\Chat\Group\Members\PastMembers::class);
    expect(Livewire::new('wirechat.chat.group.members'))->toBeInstanceOf(UI\Chat\Group\Members\PastMembers::class)
        ->and(Livewire::new('wirechat.chat.group.members.list'))->toBeInstanceOf(UI\Chat\Group\Members\Members::class);
});
