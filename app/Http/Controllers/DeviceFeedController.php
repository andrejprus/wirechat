<?php

namespace Wirechat\Wirechat\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Enums\NotificationContent;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\UnreadMessages;
use Wirechat\Wirechat\Services\ChatLocks;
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
        $content = $settings->notificationContent();
        if ($content->isAnonymous() && $chats !== []) {
            // Keeping it off a locked screen is up to the app: it says that it can.
            $chats = [$this->anonymous($panel, $chats, $content, $request->boolean('lockscreen'))];
        }

        $total = array_sum(array_column($chats, 'unread'));
        // After the above: the host's entries are no unread messages.
        $chats = [...$chats, ...$panel->getDeviceNotifications($user, $settings, $request->boolean('lockscreen'))];

        return response()->json([
            'channel' => 'private-'.$panel->getId().'.participant.'
                .MorphClassResolver::encode($user->getMorphClass()).'.'.$user->getKey(),
            'key' => $this->socketKey($panel),
            'total' => $total,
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

        $visible = [];
        foreach ($ids as $id) {
            $conversation = $conversations->get($id);
            if ($conversation instanceof Conversation && $this->announces($conversation, $settings) && Access::viewChat($user, $conversation)) {
                $visible[] = $conversation;
            }
        }

        $chats = [];
        foreach ($this->unread($user, $visible) as [$conversation, $unread, $latest]) {
            $chats[] = $this->chat($panel, $user, $conversation, $settings, $unread, $latest);
        }

        return $chats;
    }

    /**
     * What each chat has to announce, leaving out those with nothing. The
     * device asks often, so the member rows, counts and authors of all chats
     * are read together. A host's own models are asked one chat at a time.
     *
     * @param  list<Conversation>  $conversations
     * @return list<array{Conversation, int, Collection<int, Message>}>
     */
    private function unread(Model $user, array $conversations): array
    {
        $reader = new UnreadMessages($user);
        $messages = Wirechat::messageModelTable();
        $key = Wirechat::messageModel()->getKeyName();
        $together = Wirechat::participantModelClass() === Participant::class
            ? array_filter($conversations, static fn (Conversation $conversation): bool => $conversation::class === Conversation::class
                && ! $conversation->relationLoaded('participants'))
            : [];
        $members = $together === [] ? collect() : Participant::query()
            ->whereParticipantable($user)
            ->whereIn('conversation_id', array_map(static fn (Conversation $conversation) => $conversation->getKey(), $together))
            ->get()
            ->keyBy('conversation_id');
        $counted = $members->reject(static fn (Participant $member): bool => Mute::active($member->muted_until))->keys()->all();
        $counts = $counted === [] ? collect() : $reader->forTotal()
            ->whereIn($messages.'.conversation_id', $counted)
            ->select($messages.'.conversation_id')
            ->selectRaw('count(*) as aggregate')
            ->groupBy($messages.'.conversation_id')
            ->toBase()
            ->pluck('aggregate', 'conversation_id');

        $found = [];
        foreach ($conversations as $index => $conversation) {
            $batched = isset($together[$index]);
            $participant = $batched ? $members->get($conversation->getKey()) : $conversation->participant($user);
            if ($participant === null) {
                continue;
            }

            $history = $batched ? $reader->after($conversation, $participant) : $reader->inConversation($conversation);
            if ($history === null) {
                continue;
            }

            $muted = Mute::active($participant->muted_until);
            $unread = match (true) {
                $muted => 0,
                $batched => (int) $counts->get($conversation->getKey(), 0),
                default => (clone $history)->count(),
            };
            $latest = $history
                // A long text sent as several messages is announced by its first one.
                ->where(static fn ($query) => $query->whereNull('meta->split->part')->orWhere('meta->split->part', 1))
                ->reorder()->latest()->orderByDesc($key)
                // A muted chat still announces a mention of this member.
                ->limit($muted ? 100 : self::MESSAGES)
                ->get()
                ->reject(fn (Message $message): bool => isset($message->meta['service']) || Mute::silences($participant, $message))
                ->values();

            if ($latest->isNotEmpty()) {
                $found[] = [$conversation, $muted ? $latest->count() : $unread, $latest];
            }
        }

        Wirechat::messageModel()
            ->newCollection(array_merge([], ...array_map(static fn (array $chat): array => $chat[2]->all(), $found)))
            ->load(['participant.participantable', 'attachment']);

        return $found;
    }

    /**
     * One notification for all unread chats, naming no person, chat or text.
     *
     * @param  non-empty-list<array<string, mixed>>  $chats
     * @return array<string, mixed>
     */
    private function anonymous(Panel $panel, array $chats, NotificationContent $content, bool $keepsOffLockScreen): array
    {
        $unread = $content === NotificationContent::COUNT ? array_sum(array_column($chats, 'unread')) : 1;
        $latest = collect($chats)->flatMap(fn (array $chat): array => $chat['messages'])->sortBy('at')->last();
        $app = (string) config('app.name');

        return [
            'id' => 'account',
            'path' => parse_url((string) $panel->chatsUrl(), PHP_URL_PATH),
            'title' => $app,
            'group' => false,
            'unread' => $unread,
            'sound' => $chats[0]['sound'],
            'avatar' => null,
            'secret' => $content === NotificationContent::HIDDEN && $keepsOffLockScreen,
            'mode' => $content->value,
            'messages' => [[
                'id' => $latest['id'],
                'sender' => $app,
                'avatar' => null,
                'text' => $content === NotificationContent::COUNT
                    ? __('wirechat::chats.settings.notifications.content.new_messages', ['count' => $unread])
                    : __('wirechat::chats.settings.notifications.preview_disabled.private_title'),
                'at' => $latest['at'],
            ]],
        ];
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

    /**
     * @param  Collection<int, Message>  $latest  Newest first, not empty.
     * @return array<string, mixed>
     */
    private function chat(Panel $panel, Model $user, Conversation $conversation, UserSettings $settings, int $unread, Collection $latest): array
    {
        if (app(ChatLocks::class)->has($conversation->getKey(), $user)) {
            return $this->locked($panel, $conversation, $settings, $unread, $latest->first());
        }

        $group = $conversation->isGroup();
        $title = $group
            ? ($conversation->group?->name ?: __('wirechat::chat.group.invite_link.page.labels.group_fallback'))
            : $this->name($latest->first());
        $preview = $settings->notificationContent()->showsText();

        return [
            'id' => (string) $conversation->getKey(),
            'path' => parse_url($panel->chatUrl($conversation->getKey()), PHP_URL_PATH),
            'title' => $title,
            'group' => $group,
            'unread' => $unread,
            'mode' => $settings->notificationContent()->value,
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

    /**
     * A chat with a PIN: that something new is in it, naming no person, chat or text.
     *
     * @return array<string, mixed>
     */
    private function locked(Panel $panel, Conversation $conversation, UserSettings $settings, int $unread, Message $latest): array
    {
        $app = (string) config('app.name');

        return [
            'id' => (string) $conversation->getKey(),
            'path' => parse_url($panel->chatUrl($conversation->getKey()), PHP_URL_PATH),
            'title' => $app,
            'group' => false,
            'unread' => $unread,
            'mode' => NotificationContent::GENERIC->value,
            'sound' => $settings->sound_enabled,
            'avatar' => null,
            'messages' => [[
                'id' => (string) $latest->getKey(),
                'sender' => $app,
                'avatar' => null,
                'text' => __('wirechat::chat_lock.new_message'),
                'at' => (int) ($latest->created_at?->getTimestampMs() ?? 0),
            ]],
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
