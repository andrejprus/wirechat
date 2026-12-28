<?php

namespace Wirechat\Wirechat\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\GroupRules;

/** A group's rules on a page of their own. */
class GroupRulesController
{
    public function __construct(private readonly GroupRules $rules) {}

    /** For members, and for anyone signed in when the group is public. */
    public function show(Request $request): View
    {
        $panel = $this->panel();
        $query = Wirechat::conversationModelClass()::query();
        $conversation = $query->whereKey((string) $request->route('conversation'))->first();
        $group = $conversation?->isGroup() ? $conversation->group : null;

        // One answer for "no such group" and "not yours to read".
        abort_unless($group instanceof Group && $this->rules->canRead($request->user(), $group), 404);

        return $this->page($panel, $group, $panel->chatRouteIfRegistered($conversation->getKey()));
    }

    /** For those holding an invite link, before they join. */
    public function invite(Request $request): View
    {
        $panel = $this->panel();
        abort_unless($panel->hasGroupInvitations(), 404);

        $invite = Wirechat::inviteModelClass()::query()->forPanel($panel->getId())
            ->where('token', (string) $request->route('token'))->with('inviteable')->first();
        $group = $invite?->inviteable;

        abort_unless($invite !== null && $invite->isActive() && $group instanceof Group && $group->conversation !== null, 404);

        // A password keeps everything about the group but its name from those outside.
        abort_if($group->hasPassword() && ! $this->rules->canRead($request->user(), $group), 404);

        return $this->page($panel, $group, $panel->inviteRouteIfRegistered($invite->token));
    }

    private function panel(): Panel
    {
        $panel = Wirechat::currentPanel();
        abort_unless($panel !== null && $panel->hasGroupRules(), 404);

        return $panel;
    }

    private function page(Panel $panel, Group $group, ?string $back): View
    {
        return view('wirechat::pages.group-rules', [
            'pageLayout' => $panel->getInvitePageLayout(),
            'groupName' => $group->name ?: __('wirechat::chat.group.invite_link.page.labels.group_fallback'),
            'segments' => $this->rules->segments($group->rules),
            'back' => $back,
        ]);
    }
}
