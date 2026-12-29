<?php

namespace Wirechat\Wirechat\Services;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Facades\WirechatEncryption;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\MessageReaction;
use Wirechat\Wirechat\Support\Access;

/**
 * Which chats are end-to-end encrypted, what may be written into them and whose keys
 * count. The server never holds a key that opens a message. Without its tables there
 * is no secret chat and nothing here changes anything.
 */
class SecretChats
{
    public const string PREFIX = 'wcs1:';

    /** Members of an encrypted group: every key version is wrapped for each of their browsers. */
    public const int MAX_MEMBERS = 30;

    /** Browsers one person may have a key for at a time. */
    public const int MAX_DEVICES = 20;

    private const string GROUP = 'group:';

    private const int MAX_ENVELOPE = 90_000;

    /** @var (Closure(Model): ?int)|null */
    private static ?Closure $currentDevice = null;

    /** @var (Closure(Model, int): bool)|null */
    private static ?Closure $deviceExists = null;

    private bool $ready = false;

    /** @var array<string, bool>|null Whether it is a group, by conversation. */
    private ?array $ids = null;

    /**
     * How the application names the signed-in browser, so that ending it ends its key.
     *
     * @param  Closure(Model): ?int  $current
     * @param  Closure(Model, int): bool  $exists
     */
    public static function trustDevicesUsing(Closure $current, Closure $exists): void
    {
        self::$currentDevice = $current;
        self::$deviceExists = $exists;
    }

    public function currentDevice(Model $user): ?int
    {
        return self::$currentDevice ? (self::$currentDevice)($user) : null;
    }

    public function ready(): bool
    {
        return $this->ready = $this->ready || Schema::hasTable($this->table('chats'));
    }

    /**
     * Whether keys can be made. Apart from ready(): a host that has not migrated yet
     * must still treat its secret chats as secret.
     */
    public function keepsEpochs(): bool
    {
        return Schema::hasTable($this->table('epochs'));
    }

    public function table(string $name): string
    {
        return Wirechat::formatTableName('secret_'.$name);
    }

    public function query(string $name): Builder
    {
        return DB::table($this->table($name));
    }

    public function isSecret(mixed $conversationId): bool
    {
        if ($conversationId === null || $conversationId === '') {
            return false;
        }

        if ($this->ids === null) {
            if (! $this->ready()) {
                return false;
            }

            $this->ids = [];

            foreach ($this->query('chats')->pluck('pair', 'conversation_id') as $id => $pair) {
                $this->ids[(string) $id] = str_starts_with((string) $pair, self::GROUP);
            }
        }

        return isset($this->ids[(string) $conversationId]);
    }

    public function isGroup(mixed $conversationId): bool
    {
        return $this->isSecret($conversationId) && $this->ids[(string) $conversationId];
    }

    /** Before anybody else joins, so that no request ever sees the group as an ordinary one. */
    public function markGroup(mixed $conversationId): void
    {
        $this->query('chats')->insert([
            'conversation_id' => $conversationId, 'pair' => self::GROUP.$conversationId, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->forgetChats();
    }

    /**
     * Those who are members now: not who left, was removed or blocked.
     *
     * @return list<Model>
     */
    public function members(Conversation $chat): array
    {
        return array_values($chat->participants()->with('participantable')->oldest('id')->get()
            ->map(static fn (Model $participant): mixed => $participant->getRelationValue('participantable'))
            ->filter()->all());
    }

    public function forgetChats(): void
    {
        $this->ids = null;
    }

    /** Leaves secret chats out of a query by the column that names the conversation. */
    public function exclude(mixed $query, string $column): void
    {
        if ($this->ready()) {
            $query->whereNotIn($column, fn ($ids) => $ids->from($this->table('chats'))->select('conversation_id'));
        }
    }

    public function ref(Model $participant): string
    {
        return $participant->getMorphClass().':'.$participant->getKey();
    }

    /**
     * Those a chat key is for: both sides of a chat, or the members of a group.
     *
     * @param  Model|null  $peer  The other side of the user's chat, or null for a group.
     * @return list<Model>
     */
    public function people(Conversation $chat, Model $user, ?Model $peer): array
    {
        return $peer === null ? $this->members($chat) : [$user, $peer];
    }

    /**
     * @param  list<Model>  $people
     * @return list<string> Sorted.
     */
    public function refs(array $people): array
    {
        $refs = array_map($this->ref(...), $people);
        sort($refs, SORT_STRING);

        return $refs;
    }

    public function canSend(Conversation $chat, Model $user, ?Model $peer): bool
    {
        $participant = $chat->participant($user);

        return $participant !== null && Access::post($user, $chat, $participant, $peer);
    }

    /**
     * The envelope the user may store now, or the refusal: 422 for anything else than
     * one, 409 under a key that is out of date, 403 from a browser without a key.
     *
     * @return array{v: int, u: string, i: string, c: string, d?: string, s?: string}
     */
    public function accept(Conversation $chat, Model $user, ?Model $peer, string $body): array
    {
        $envelope = $this->envelope($body, $peer === null);
        abort_if($envelope === null, 422, __('wirechat::secret.only_encrypted'));

        $people = $this->people($chat, $user, $peer);
        $this->sweep($people);
        // Under a key that a removed member or device no longer shares.
        abort_unless($envelope['v'] === $this->version($chat->getKey())
            && $this->isCurrent($chat->getKey(), $this->refs($people)), 409);
        // Signed by a browser of the sender. Readers check the signature itself.
        abort_unless($peer !== null || $this->query('devices')->where('owner', $this->ref($user))
            ->where('uuid', $envelope['d'] ?? '')->whereNull('revoked_at')->exists(), 403);

        return $envelope;
    }

    public function pair(Model $one, Model $other): string
    {
        $refs = [$this->ref($one), $this->ref($other)];
        sort($refs, SORT_STRING);

        return implode('|', $refs);
    }

    /**
     * The parts of an envelope, or null when the text is not one. A group message also
     * names the sending browser (d) and carries its signature (s).
     *
     * @return array{v: int, u: string, i: string, c: string, d?: string, s?: string}|null
     */
    public function envelope(mixed $body, bool $signed = false): ?array
    {
        if (! is_string($body) || strlen($body) > self::MAX_ENVELOPE || ! preg_match('/\Awcs1:[A-Za-z0-9_-]{40,}\z/', $body)) {
            return null;
        }

        $parts = json_decode((string) base64_decode(strtr(substr($body, strlen(self::PREFIX)), '-_', '+/')), true);

        if (! is_array($parts) || array_keys($parts) !== ($signed ? ['v', 'u', 'i', 'c', 'd', 's'] : ['v', 'u', 'i', 'c'])
            || ($signed && (! is_string($parts['d']) || ! self::isUuid($parts['d'])
                || ! is_string($parts['s']) || ! preg_match('/\A[A-Za-z0-9_-]{86}\z/', $parts['s'])))
            || ! is_int($parts['v']) || $parts['v'] < 1
            || ! is_string($parts['u']) || ! self::isUuid($parts['u'])
            || ! is_string($parts['i']) || ! preg_match('/\A[A-Za-z0-9_-]{16}\z/', $parts['i'])
            // At least the tag and one block of padding.
            || ! is_string($parts['c']) || ! preg_match('/\A[A-Za-z0-9_-]{100,}\z/', $parts['c'])) {
            return null;
        }

        return ['v' => $parts['v'], 'u' => $parts['u'], 'i' => $parts['i'], 'c' => $parts['c']]
            + ($signed ? ['d' => $parts['d'], 's' => $parts['s']] : []);
    }

    public static function isUuid(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $value) === 1;
    }

    /** Fail closed: every way of storing through a model passes here. */
    public function guard(): void
    {
        foreach (array_unique([Message::class, Wirechat::messageModelClass()]) as $class) {
            Event::listen('eloquent.saving: '.$class, function (Message $message): void {
                $this->refusePlainText($message);
            });
        }

        foreach (array_unique([Attachment::class, Wirechat::attachmentModelClass()]) as $class) {
            Event::listen('eloquent.saving: '.$class, function (Attachment $file): void {
                if ($this->ready() && $file->attachable_type === (new (Wirechat::messageModelClass()))->getMorphClass()) {
                    $chat = Wirechat::messageModelClass()::query()->withoutGlobalScopes()->whereKey($file->attachable_id)->value('conversation_id');
                    abort_if($this->isSecret($chat), 422, __('wirechat::secret.only_encrypted'));
                }
            });
        }

        foreach (array_unique([MessageReaction::class, Wirechat::messageReactionModelClass()]) as $class) {
            Event::listen('eloquent.saving: '.$class, function (MessageReaction $reaction): void {
                if ($this->ready()) {
                    abort_if($this->isSecret($reaction->message?->conversation_id), 422, __('wirechat::secret.only_encrypted'));
                }
            });
        }
    }

    private function refusePlainText(Message $message): void
    {
        $attributes = $message->getAttributes();
        $stored = $message->exists ? $message->getRawOriginal('conversation_id') : null;
        $chat = $attributes['conversation_id'] ?? $stored;
        $refuse = static fn () => abort(422, __('wirechat::secret.only_encrypted'));

        if ($stored !== null && (string) $stored !== (string) $chat && $this->isSecret($stored)) {
            $refuse();
        }

        if (! $this->isSecret($chat) || ($message->exists && ! $message->isDirty(['body', 'type', 'meta', 'conversation_id']))) {
            return;
        }

        $body = $attributes['body'] ?? null;

        if (is_string($body) && WirechatEncryption::isEncrypted($body)) {
            $meta = json_decode((string) ($attributes['meta'] ?? ''), true);
            $body = WirechatEncryption::decryptStringFromStorage($body, is_array($meta) ? $meta : []);
        }

        $type = $message->type;
        $meta = $message->meta;

        if ($this->envelope($body, $this->isGroup($chat)) === null || $type === MessageType::ATTACHMENT
            // Nothing readable may travel beside the text: no quote, mention or caption.
            || (is_array($meta) && array_diff(array_keys($meta), ['encryption', 'edited_at']) !== [])) {
            $refuse();
        }
    }

    /**
     * Ends the keys of browsers that are no longer trusted devices.
     *
     * @param  iterable<Model>  $owners
     */
    public function sweep(iterable $owners): void
    {
        if (self::$deviceExists === null) {
            return;
        }

        foreach ($owners as $owner) {
            $devices = $this->query('devices')->where('owner', $this->ref($owner))
                ->whereNull('revoked_at')->whereNotNull('trusted_device_id')->get(['uuid', 'trusted_device_id']);

            foreach ($devices as $device) {
                if (! (self::$deviceExists)($owner, (int) $device->trusted_device_id)) {
                    $this->query('devices')->where('uuid', $device->uuid)->update(['revoked_at' => now()]);
                    $this->query('keys')->where('recipient', 'device:'.$device->uuid)->delete();
                }
            }
        }
    }

    /**
     * Everybody a new chat key has to be wrapped for: each device of both people and
     * each person's recovery key.
     *
     * @param  list<string>  $owners
     * @return list<string>
     */
    public function recipients(array $owners): array
    {
        $recipients = $this->query('identities')->whereIn('owner', $owners)->pluck('owner')
            ->map(static fn (string $owner): string => 'recovery:'.$owner)->all();

        foreach ($this->query('devices')->whereIn('owner', $owners)->whereNull('revoked_at')->pluck('uuid') as $uuid) {
            $recipients[] = 'device:'.$uuid;
        }

        sort($recipients, SORT_STRING);

        return $recipients;
    }

    public function version(mixed $conversationId): int
    {
        // Wraps go with revoked browsers: the epochs keep a number from being used twice.
        return max(
            (int) $this->query('keys')->where('conversation_id', $conversationId)->max('version'),
            (int) $this->query('epochs')->where('conversation_id', $conversationId)->max('version'),
        );
    }

    /**
     * Whether the newest key was made for exactly those who must have it. A removed or
     * added device or member makes it stale and the next sender makes a new one.
     *
     * @param  list<string>  $owners
     */
    public function isCurrent(mixed $conversationId, array $owners): bool
    {
        $held = $this->query('epochs')->where('conversation_id', $conversationId)
            ->where('version', $this->version($conversationId))->value('recipients');

        return $held !== null && json_decode((string) $held, true) === $this->recipients($owners);
    }

    /** Removes what an erased account kept here. Its chats keep their ciphertext. */
    public function forget(Model $owner): void
    {
        if (! $this->ready()) {
            return;
        }

        $ref = $this->ref($owner);
        $recipients = ['recovery:'.$ref];

        foreach ($this->query('devices')->where('owner', $ref)->pluck('uuid') as $uuid) {
            $recipients[] = 'device:'.$uuid;
        }

        $this->query('keys')->whereIn('recipient', $recipients)->delete();
        $this->query('devices')->where('owner', $ref)->delete();
        $this->query('identities')->where('owner', $ref)->delete();
    }

    /** The class behind a participant, for hosts that use a morph map. */
    public function morphClass(string $type): string
    {
        return Relation::getMorphedModel($type) ?? $type;
    }
}
