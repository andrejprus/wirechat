<?php

namespace Wirechat\Wirechat\Services;

use Wirechat\Wirechat\Panel;

/**
 * What another page left in the session for the chat list to open, once: an
 * invite, or a chat.
 */
class ChatHandoffs
{
    /** Whether anything may be waiting, so that a list need not take it where there is nothing. */
    public function waiting(): bool
    {
        return session()->hasAny(['wirechat_pending_invite_token', 'wirechat_pending_conversation_id']);
    }

    /**
     * Takes what is meant for this panel. A page may render more than one panel,
     * so another panel's is left intact.
     *
     * @return array{inviteToken: ?string, invitePanel: ?string, conversationId: int|string|null, conversationPanel: ?string}
     */
    public function pull(Panel $panel): array
    {
        $panelId = $panel->getId();
        $taken = ['inviteToken' => null, 'invitePanel' => null, 'conversationId' => null, 'conversationPanel' => null];

        if (session('wirechat_pending_invite_panel', $panelId) === $panelId) {
            $token = session()->pull('wirechat_pending_invite_token');
            $taken['invitePanel'] = session()->pull('wirechat_pending_invite_panel');
            $taken['inviteToken'] = is_string($token) && $panel->hasGroupInvitations() ? $token : null;
        }

        if (session('wirechat_pending_conversation_panel', $panelId) === $panelId) {
            $id = session()->pull('wirechat_pending_conversation_id');
            $taken['conversationPanel'] = session()->pull('wirechat_pending_conversation_panel');
            $taken['conversationId'] = is_int($id) || is_string($id) ? $id : null;
        }

        return $taken;
    }
}
