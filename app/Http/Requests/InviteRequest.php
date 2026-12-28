<?php

namespace Wirechat\Wirechat\Http\Requests;

use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Panel;

/**
 * Resolves the invite of the current panel from the token in the route.
 *
 * The request's model helpers look up primary keys only, so they do not fit.
 */
#[FailOnUnknownFields(false)]
class InviteRequest extends FormRequest
{
    private Panel $panel;

    private Invite $invite;

    public function authorize(#[RouteParameter] string $token): bool
    {
        $panel = Wirechat::currentPanel();

        abort_if($panel === null || ! $panel->hasGroupInvitations(), 404);

        $invite = Wirechat::inviteModelClass()::query()
            ->where('panel_id', $panel->getId())
            ->where('token', $token)
            ->with('inviteable')
            ->firstOrFail();

        if (! $invite->isActive()) {
            abort_if($this->expectsJson(), 410, __('wirechat::errors.invite_link_inactive'));

            // Still gone, but said in the reader's language with a way on.
            throw new HttpResponseException(response()->view('wirechat::pages.invite-inactive', [
                'panel' => $panel->getId(),
                'home' => $panel->chatsUrl(),
            ], 410));
        }

        $this->panel = $panel;
        $this->invite = $invite;

        return true;
    }

    public function panel(): Panel
    {
        return $this->panel;
    }

    public function invite(): Invite
    {
        return $this->invite;
    }
}
