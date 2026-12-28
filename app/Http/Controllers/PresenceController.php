<?php

namespace Wirechat\Wirechat\Http\Controllers;

use DateTimeZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Wirechat\Wirechat\Enums\ChatAction;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Services\ChatActivity;
use Wirechat\Wirechat\Services\MessageReceipts;
use Wirechat\Wirechat\Services\Presence;

/** The routes run the panel's guards and middleware before this. */
class PresenceController
{
    /**
     * The heartbeat of a tab. It answers with the statuses of the chats that the
     * tab shows, as far as this user may see them.
     */
    public function beat(Request $request, Presence $presence): JsonResponse|Response
    {
        abort_unless(Wirechat::currentPanel()?->hasPresence(), 404);

        $input = $request->validate([
            'tab' => ['required', 'string', 'alpha_dash', 'max:64'],
            'state' => ['required', Rule::in(['active', 'away', 'received'])],
            'watch' => ['sometimes', 'array', 'max:200'],
            'watch.*' => ['string', 'max:64', 'distinct'],
            'timezone' => ['sometimes', 'nullable', 'string', 'max:64'],
        ]);

        $user = $request->user();

        if ($input['state'] === 'received') {
            app(MessageReceipts::class)->nudgeSenders($user, $presence->received($user));

            return response()->noContent();
        }

        $before = $presence->beat($user, $input['tab'], $input['state'] === 'active');

        if ($input['state'] !== 'active') {
            return response()->noContent();
        }

        app(MessageReceipts::class)->nudgeSenders($user, $before);

        $timezone = $input['timezone'] ?? null;
        if ($timezone === null || ! in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
            $timezone = (string) config('app.timezone', 'UTC');
        } elseif ($request->hasSession() && $request->session()->get(Presence::TIMEZONE_KEY) !== $timezone) {
            $request->session()->put(Presence::TIMEZONE_KEY, $timezone);
        }

        $statuses = $presence->forConversations($user, array_values($input['watch'] ?? []), $timezone);

        // Only chats the status pass found to be the viewer's to see.
        $receipts = app(MessageReceipts::class)->covered($user, array_keys($statuses));

        // So that open tabs stop or start sending hints after the setting changes.
        $typing = Wirechat::settings($user)->typing_indicator_enabled;

        return response()->json(['statuses' => (object) $statuses, 'receipts' => (object) $receipts, 'typing' => $typing])
            ->header('Cache-Control', 'no-store, private');
    }

    public function typing(Request $request, ChatActivity $activity): Response
    {
        abort_unless(Wirechat::currentPanel()?->hasPresence(), 404);

        $input = $request->validate([
            'conversation' => ['required', 'string', 'max:64'],
            'action' => ['required', Rule::enum(ChatAction::class)],
        ]);

        $conversation = Wirechat::conversationModelClass()::find($input['conversation']);

        abort_unless(
            $conversation !== null && $activity->signal($request->user(), $conversation, ChatAction::from($input['action'])),
            403,
        );

        return response()->noContent();
    }
}
