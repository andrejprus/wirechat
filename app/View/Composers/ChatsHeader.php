<?php

namespace Wirechat\Wirechat\View\Composers;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Support\Access;

/**
 * livewire.chats.partials.header.
 */
class ChatsHeader extends Composer
{
    public static function canKeepHeader(): bool
    {
        return self::shippedViews(
            'livewire.chats.chats', 'livewire.chats.partials.header', 'livewire.chats.partials.list-chips',
            'livewire.chats.partials.loading-indicator', 'livewire.presence',
        );
    }

    /** A published message search may show what changes; the shipped one never updates itself. */
    public static function canKeepMessageSearch(): bool
    {
        return self::shippedViews('livewire.chats.partials.message-search');
    }

    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $component = $this->renderedBy($component, Chats::class);
        $component->headerSignature = self::shippedViews('livewire.chats.partials.header')
            ? self::signature($component)
            : null;

        return $component->listHeader;
    }

    /** Compare visible controls, the list chips among them, on an independent page or search result. */
    public static function signature(Chats $component): ?string
    {
        $icons = $component->showsListHeader ? $component->listActionIcons : [];

        // A custom Blade icon can receive arbitrary component arguments. Only
        // retain the header when the displayed attributes can be compared.
        foreach ($icons as $icon) {
            if (array_any($icon['attributes'], static fn ($value) => $value !== null && ! is_scalar($value))) {
                return null;
            }
        }

        return hash('xxh128', serialize([
            $component->heading, $component->createChatAction, $component->chatsSearch,
            $component->redirectToHomeAction, app()->getLocale(),
            $component->showsListHeader ? $component->listHeader : null, $icons,
            $component->panel()->hasPresence(), $component->panel()->hasBroadcasting(),
            self::chips($component),
        ]));
    }

    /** Everything the chips above the list show; they sit outside its islands. */
    private static function chips(Chats $component): array
    {
        return [
            $component->contactLists->isNotEmpty(), $component->hasArchivedChats, $component->showingArchive(),
            $component->activeContactList()?->getKey(),
            array_map(static fn (array $chip): array => [
                $chip['list']->getKey(), $chip['list']->name, $chip['list']->icon, $chip['list']->colour,
                $chip['list']->parent_id, $chip['onPath'],
            ], $component->contactListChips()),
        ];
    }

    public static function values(Chats $component): array
    {
        $panel = $component->panel();

        $hasSettings = $panel->hasSettings();
        $hasMessageRequests = $panel->hasMessageRequests();
        $canCreateGroups = $panel->hasGroups() && $panel->hasCreateGroupAction() && Access::createGroups(auth()->user());

        $incoming = $hasMessageRequests ? $component->incomingMessageRequestsCount() : 0;
        // While requests wait they have a button of their own; a menu must not only repeat it.
        $requestsInMenu = $hasMessageRequests && ($incoming === 0 || $hasSettings || $canCreateGroups);
        $hasContactLists = $panel->hasContactLists();
        $menuActions = count(array_filter([$hasSettings, $requestsInMenu, $canCreateGroups, $hasContactLists]));

        return [
            'hasSettings' => $hasSettings,
            'hasMessageRequests' => $hasMessageRequests,
            'pendingMessageRequestsCount' => $incoming,
            'canCreateGroups' => $canCreateGroups,
            'hasContactLists' => $hasContactLists,
            'hasHeaderMenuActions' => $menuActions > 0,
            'hasSingleHeaderMenuAction' => $menuActions === 1,
            'homeUrl' => $panel->getHomeUrl(),
        ];
    }

    public static function actionIcons(Chats $component): array
    {
        $panel = $component->panel();
        $icons = [];
        if ($component->redirectToHomeAction && $component->listHeader['homeUrl']) {
            $icons['home'] = self::actionIcon(
                $panel->redirectToHomeActionIcon(),
                $panel->redirectToHomeActionIconAttributes()->getAttributes(),
            );
        }
        if ($component->createChatAction) {
            $icons['create'] = self::actionIcon(
                $panel->createChatActionIcon(),
                $panel->createChatActionIconAttributes()->getAttributes(),
            );
        }

        return $icons;
    }

    /** Resolve host HTML once. The icon view ignores attributes for raw markup. */
    private static function actionIcon(string|Htmlable|null $icon, array $attributes): array
    {
        if ($icon instanceof Htmlable) {
            return ['icon' => new HtmlString($icon->toHtml()), 'attributes' => []];
        }

        return ['icon' => $icon, 'attributes' => $attributes];
    }
}
