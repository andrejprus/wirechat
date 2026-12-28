<?php

namespace Wirechat\Wirechat\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\UnreadMessages;
use Wirechat\Wirechat\Settings\UserSettings;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Mute;

/**
 * What a signed-in device shows as notifications right now. The device asks
 * again after every change, so reading, muting and deleting clear them too.
 *
 * The routes run the panel's guards and middleware before this.
 */
class DeviceFeedController
{
    private const CHATS = 30;

    private const MESSAGES = 6;

    public function __invoke(Request $request): JsonResponse
    {
        $panel = Wirechat::currentPanel();
        $user = $request->user();
        abort_unless($panel instanceof Panel && $user instanceof Model, 404);

        $settings = Wirechat::settings($user);
        $chats = $settings->notifications_enabled ? $this->chats($panel, $user, $settings) : [];

        return response()->json([
            'channel' => 'private-'.$panel->getId().'.participant.'
                .MorphClassResolver::encode($user->getMorphClass()).'.'.$user->getKey(),
            'key' => $this->socketKey($panel),
            'total' => array_sum(array_column($chats, 'unread')),
            'chats' => $chats,
        ])->header('Cache-Control', 'no-store, private');
    }

    /** Only Reverb serves its socket on the site's own address. */
    private function socketKey(Panel $panel): ?string
    {
        $connection = config('broadcasting.connections.'.config('broadcasting.default'));

        return $panel->hasBroadcasting() && ($connection['driver'] ?? null) === 'reverb' ? $connection['key'] : null;
    }

    /** @return list<array<string, mixed>> Newest first. */
    private function chats(Panel $panel, Model $user, UserSettings $settings): array
    {
        $messages = Wirechat::messageModelTable();
        $ids = (new UnreadMessages($user))->forTotal()
            ->select($messages.'.conversation_id')
            ->groupBy($messages.'.conversation_id')
            ->orderByRaw('max('.$messages.'.created_at) desc')
            ->limit(self::CHATS)
            ->toBase()
            ->pluck('conversation_id')
            ->all();

        if ($ids === []) {
            return [];
        }

        $query = Wirechat::conversationModelClass()::query()->whereKey($ids)->with('group.cover');
        $conversations = $panel->applyConversationsQueryModifier($query, $user)->get()->keyBy->getKey();

        $chats = [];
        foreach ($ids as $id) {
            $conversation = $conversations->get($id);
            if (! $conversation instanceof Conversation || ! $this->announces($conversation, $settings) || ! Access::viewChat($user, $conversation)) {
                continue;
            }

            $chat = $this->chat($panel, $user, $conversation, $settings);
            if ($chat !== null) {
                $chats[] = $chat;
            }
        }

        return $chats;
    }

    private function announces(Conversation $conversation, UserSettings $settings): bool
    {
        // A first contact waits quietly in Requests, as in the browser.
        if ($conversation->isPrivate() && $conversation->hasActiveMessageRequest()) {
            return false;
        }

        return $conversation->isGroup()
            ? $settings->group_message_notifications_enabled
            : $settings->direct_message_notifications_enabled;
    }

    /** @return ?array<string, mixed> Null when there is nothing to announce. */
    private function chat(Panel $panel, Model $user, Conversation $conversation, UserSettings $settings): ?array
    {
        $history = (new UnreadMessages($user))->inConversation($conversation);
        $participant = $conversation->participant($user);
        if ($history === null || $participant === null) {
            return null;
        }

        $muted = Mute::active($participant->muted_until);
        $unread = $muted ? 0 : (clone $history)->count();
        $latest = $history->with(['participant.participantable', 'attachment'])
            ->reorder()->latest()->orderByDesc(Wirechat::messageModel()->getKeyName())
            // A muted chat still announces a mention of this member.
            ->limit($muted ? 100 : self::MESSAGES)
            ->get()
            ->reject(fn (Message $message): bool => isset($message->meta['service']) || Mute::silences($participant, $message))
            ->values();

        if ($latest->isEmpty()) {
            return null;
        }

        $group = $conversation->isGroup();
        $title = $group
            ? ($conversation->group?->name ?: __('wirechat::chat.group.invite_link.page.labels.group_fallback'))
            : $this->name($latest->first());
        $preview = $settings->notification_previews_enabled;

        return [
            'id' => (string) $conversation->getKey(),
            'path' => parse_url($panel->chatUrl($conversation->getKey()), PHP_URL_PATH),
            'title' => $title,
            'group' => $group,
            'unread' => $muted ? $latest->count() : $unread,
            'sound' => $settings->sound_enabled,
            'avatar' => $group ? $conversation->group?->cover_url : $latest->first()->sendable?->wirechat_avatar_url,
            'messages' => $latest->take(self::MESSAGES)->reverse()->values()->map(fn (Message $message): array => [
                'id' => (string) $message->getKey(),
                'sender' => $this->name($message),
                'avatar' => $message->sendable?->wirechat_avatar_url,
                'text' => $preview ? $this->text($message) : __(
                    'wirechat::chats.settings.notifications.preview_disabled.'.($group ? 'group_body' : 'private_body'),
                    ['sender' => $this->name($message)],
                ),
                'at' => (int) ($message->created_at?->getTimestampMs() ?? 0),
            ])->all(),
        ];
    }

    private function name(Message $message): string
    {
        return $message->sendable?->wirechat_name ?: __('wirechat::chat.labels.user');
    }

    private function text(Message $message): string
    {
        if ((string) $message->body !== '') {
            return mb_substr($message->body, 0, 500);
        }

        return match ($message->attachment?->typed_meta->recording()) {
            'voice' => __('wirechat::chat.recording.voice_message'),
            'video_message' => __('wirechat::chat.recording.video_message'),
            default => '📎 '.__('wirechat::chats.labels.attachment'),
        };
    }
}
