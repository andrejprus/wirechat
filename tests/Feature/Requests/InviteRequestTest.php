<?php

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Models\Invite;

beforeEach(function () {
    testPanelProvider()->groupInvitations()->inviteJoinRedirect(null);
});

function requestInvite(?string $panel = null): Invite
{
    $owner = User::factory()->create();

    return $owner->createGroup('Test')->group->inviteLinks()->create([
        'panel_id' => $panel ?? testPanelProvider()->getId(),
        'created_by_id' => $owner->getKey(),
        'created_by_type' => $owner->getMorphClass(),
        'token' => Invite::generateToken(),
        'is_primary' => true,
    ]);
}

it('shows and joins a found invite', function () {
    $invite = requestInvite();

    $this->get(testPanelProvider()->inviteRoute($invite->token))->assertOk();
    $this->post(testPanelProvider()->inviteJoinRoute($invite->token))
        ->assertRedirect()
        ->assertSessionHas('wirechat_pending_invite_token', $invite->token);
});

it('answers a missing token and a token of another panel with 404', function (Closure $token) {
    $token = $token();

    $this->get(testPanelProvider()->inviteRoute($token))->assertNotFound();
    $this->post(testPanelProvider()->inviteJoinRoute($token))
        ->assertNotFound()
        ->assertSessionMissing('wirechat_pending_invite_token');
})->with([
    'missing' => [fn () => Invite::generateToken()],
    'other panel' => [fn () => requestInvite('other')->token],
]);

it('takes the token from the route, not from the input', function () {
    $invite = requestInvite();
    $other = requestInvite();

    $this->post(testPanelProvider()->inviteJoinRoute($invite->token), ['token' => $other->token])
        ->assertSessionHas('wirechat_pending_invite_token', $invite->token);
});

it('gives the join redirect hook the request with its input unchanged', function () {
    $invite = requestInvite();
    testPanelProvider()->inviteJoinRedirect(fn (Request $request) => '/next?'.http_build_query($request->all()));

    $this->post(testPanelProvider()->inviteJoinRoute($invite->token), ['ref' => 'mail'])
        ->assertRedirect('/next?ref=mail');
});

it('keeps working when the application rejects unknown fields in form requests', function () {
    $invite = requestInvite();
    FormRequest::failOnUnknownFields();

    $this->post(testPanelProvider()->inviteJoinRoute($invite->token), ['ref' => 'mail'])
        ->assertSessionHas('wirechat_pending_invite_token', $invite->token);
});
