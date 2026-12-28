<?php

namespace Wirechat\Wirechat\Http\Controllers;

use DateTimeZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Queries\ConversationMedia;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\DateFormats;
use Wirechat\Wirechat\Support\Access;

/** The photos and videos the viewer of a chat moves between. */
class MediaController
{
    public function index(Request $request, string $conversation, PanelRegistry $panels): JsonResponse
    {
        $input = $request->validate([
            'from' => ['required', 'integer', 'min:1'],
            'direction' => ['nullable', Rule::in(['before', 'after'])],
            'timezone' => ['nullable', 'string', 'max:64'],
        ]);

        $user = $request->user();
        $panel = $panels->getCurrent();
        $chat = Wirechat::conversationModelClass()::find($conversation);

        // The same answer for a chat that is not there and one that is not theirs.
        abort_unless($chat !== null && Access::conversation($user, 'viewChat', $chat)
            && ! $chat->hidesAttachmentsFrom($user, $panel), 404);
        abort_if(app(ChatLocks::class)->isClosed($chat->getKey(), $user), 423);

        $media = new ConversationMedia($chat);
        $page = $media->page((int) $input['from'], $input['direction'] ?? null) ?? abort(404);

        $timezone = $input['timezone'] ?? null;
        if ($timezone === null || ! in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
            $timezone = (string) config('app.timezone', 'UTC');
        }

        $captions = $media->captions($page['messages']);

        $formats = app(DateFormats::class)->for($user);

        return response()->json([
            'items' => array_map(fn (Message $message): array => [
                'id' => $message->attachment->getKey(),
                'messageId' => $message->getKey(),
                'video' => str_starts_with((string) $message->attachment->mime_type, 'video/'),
                'src' => $message->attachment->url,
                'name' => $message->attachment->original_name,
                'duration' => $message->attachment->durationSeconds(),
                'sender' => (string) ($message->participant->participantable->wirechat_name ?? ''),
                'time' => $formats->dateTime($message->created_at->toImmutable()->setTimezone($timezone)),
                'caption' => $captions[$message->getKey()]->body ?? null,
                'captionMessageId' => $captions[$message->getKey()]->id ?? null,
                'tags' => array_values(array_filter(array_column((array) ($message->meta['mentions'] ?? []), 'label'), is_string(...))),
            ], $page['messages']),
            'earlier' => $page['earlier'],
            'later' => $page['later'],
            'total' => $page['total'],
            'offset' => $page['offset'],
        ])->header('Cache-Control', 'no-store, private');
    }
}
