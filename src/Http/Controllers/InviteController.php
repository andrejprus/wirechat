<?php

namespace Wirechat\Wirechat\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Wirechat\Wirechat\Http\Requests\InviteRequest;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;

class InviteController extends Controller
{
    public function show(InviteRequest $request): View|RedirectResponse
    {
        $invite = $request->invite();
        $group = $invite->inviteable;

        abort_unless($group instanceof Group, 404);

        /** @var Conversation $conversation */
        $conversation = $group->conversation()->withCount('participants')->firstOrFail();
        $auth = $request->user();
        $panel = $request->panel();

        $isMember = false;
        $hasPendingJoinRequest = false;
        $joinBlocked = false;
        $requiresApproval = false;

        if ($auth !== null) {
            $isMember = $auth->belongsToConversation($conversation);

            // If the user is already a member, skip the invite preview entirely
            // and route them straight into the conversation.
            if ($isMember) {
                $chatRoute = $panel->chatRouteIfRegistered($conversation->id);

                if ($chatRoute !== null) {
                    return redirect()->to($chatRoute);
                }

                $mountUrl = $panel->chatUrl($conversation->id);

                abort_if($mountUrl === null, 404);

                $request->session()->put('wirechat_pending_conversation_id', $conversation->id);
                $request->session()->put('wirechat_pending_conversation_panel', $panel->getId());

                return redirect()->to($mountUrl);
            }

            $requiresApproval = $group->requiresInviteApproval();
            $hasPendingJoinRequest = $requiresApproval && $group->hasPendingJoinRequest($auth);
            $joinBlocked = $group->inviteJoinBlockedFor($auth);
        }

        return view('wirechat::pages.invite', [
            'panel' => $panel->getId(),
            'invite' => $invite,
            'group' => $group,
            'conversation' => $conversation,
            'membersPreview' => $conversation->participants()->with('participantable')->orderBy('id')->limit(5)->get(),
            'isMember' => $isMember,
            'hasPendingJoinRequest' => $hasPendingJoinRequest,
            'joinBlocked' => $joinBlocked,
            'requiresApproval' => $requiresApproval,
        ]);
    }

    public function join(InviteRequest $request): RedirectResponse
    {
        $invite = $request->invite();
        $panel = $request->panel();

        abort_unless($invite->inviteable instanceof Group, 404);

        $request->session()->put('wirechat_pending_invite_token', $invite->token);
        $request->session()->put('wirechat_pending_invite_panel', $panel->getId());

        $redirect = $panel->getInviteJoinRedirectUrl(request())
            ?? $panel->chatsUrl();

        abort_if($redirect === null, 404);

        return redirect()->to($redirect);
    }
}
