<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;

/**
 * What the header of the chat list offers: its controls, their icons and what the
 * panel gives a list that was not told otherwise.
 *
 * @phpstan-type Values array{hasSettings: bool, hasMessageRequests: bool, pendingMessageRequestsCount: int, canCreateGroups: bool, hasContactLists: bool, hasHeaderMenuActions: bool, hasSingleHeaderMenuAction: bool, homeUrl: ?string}
 * @phpstan-type Icon array{icon: string|Htmlable|null, attributes: array<string, mixed>}
 */
class ChatListHeaderPresenter
{
    /** A panel may offer a new chat that this viewer may not start. */
    public function offersNewChat(?Panel $panel, Model|Authenticatable|null $viewer, ?bool $asked = null): bool
    {
        return ($asked ?? $panel?->hasCreateChatAction()) && Access::createChats($viewer);
    }

    /** Whether the panel leads back to its home. A widget never leaves the page it is on. */
    public function offersHome(?Panel $panel, bool $widget): ?bool
    {
        return $widget ? false : $panel?->hasRedirectToHomeAction();
    }

    /** A compact panel can leave out the whole header, the requests menu with it. */
    public function shows(Panel $panel, bool $newChat, bool $search, bool $home, ?string $heading): bool
    {
        return $newChat || $search || $home || ! empty($heading) || $panel->hasSettings();
    }

    /** Requests that wait for this viewer's answer, in chats that still exist. */
    public function incomingRequests(Model|Authenticatable $viewer): int
    {
        return Wirechat::messageRequestModelClass()::query()
            ->whereHas('conversation')
            ->pending()
            ->whereRecipient($viewer)
            ->count();
    }

    /**
     * @param  Closure(): int  $incomingRequests  asked only where the panel has message requests
     * @return Values
     */
    public function values(Panel $panel, Model|Authenticatable|null $viewer, Closure $incomingRequests): array
    {
        $hasSettings = $panel->hasSettings();
        $hasMessageRequests = $panel->hasMessageRequests();
        $canCreateGroups = $panel->hasGroups() && $panel->hasCreateGroupAction() && Access::createGroups($viewer);

        $incoming = $hasMessageRequests ? $incomingRequests() : 0;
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

    /**
     * The panel's icons of the buttons the header shows.
     *
     * @return array{home?: Icon, create?: Icon}
     */
    public function actionIcons(Panel $panel, bool $home, bool $newChat): array
    {
        $icons = [];
        if ($home) {
            $icons['home'] = $this->actionIcon(
                $panel->redirectToHomeActionIcon(),
                $panel->redirectToHomeActionIconAttributes()->getAttributes(),
            );
        }
        if ($newChat) {
            $icons['create'] = $this->actionIcon(
                $panel->createChatActionIcon(),
                $panel->createChatActionIconAttributes()->getAttributes(),
            );
        }

        return $icons;
    }

    /**
     * Resolve host HTML once. The icon view ignores attributes for raw markup.
     *
     * @param  array<string, mixed>  $attributes
     * @return Icon
     */
    private function actionIcon(string|Htmlable|null $icon, array $attributes): array
    {
        if ($icon instanceof Htmlable) {
            return ['icon' => new HtmlString($icon->toHtml()), 'attributes' => []];
        }

        return ['icon' => $icon, 'attributes' => $attributes];
    }
}
