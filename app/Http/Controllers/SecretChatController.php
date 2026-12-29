<?php

namespace Wirechat\Wirechat\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Facades\WirechatEncryption;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * Secret chats and encrypted groups. The page is drawn by the browser alone: no Livewire state ever holds a
 * key, a recovery code or readable text. What arrives here is public keys, wrapped keys
 * and ciphertext.
 */
class SecretChatController extends Controller
{
    private const int PAGE = 200;

    private const int DEVICES = 20;

    public function __construct(private readonly SecretChats $secrets) {}

    public function show(string $conversation): View
    {
        [$chat, , $peer] = $this->chat($conversation, closed: true);
        $panel = $this->panel();

        if (app(ChatLocks::class)->isClosed($chat->getKey(), $this->user())) {
            return view('wirechat::pages.chat-lock', [
                'pageLayout' => $panel->getLayout(),
                'panel' => $panel->getId(),
                'conversation' => $chat,
            ]);
        }

        $id = $chat->getKey();
        $url = static fn (string $name, array $arguments = []): string => route('wirechat.secret.'.$panel->getId().'.'.$name, $arguments, false);
        $title = $peer === null ? __('wirechat::secret.group_title') : __('wirechat::secret.title');

        return view('wirechat::pages.secret-chat', [
            'pageLayout' => $panel->getLayout(),
            'panel' => $panel,
            'title' => $title,
            'subtitle' => $title,
            'group' => $peer === null,
            'conversationId' => $id,
            'peerName' => (string) ($peer === null ? $chat->group?->name : $peer->wirechat_name),
            'backUrl' => $panel->chatsRouteIfRegistered() ?? url('/'),
            'config' => [
                'conversation' => (string) $id,
                'group' => $peer === null,
                'me' => $this->secrets->ref($this->user()),
                'peer' => $peer === null ? '' : $this->secrets->ref($peer),
                'urls' => [
                    'state' => $url('state', ['conversation' => $id]),
                    'keys' => $url('keys', ['conversation' => $id]),
                    'messages' => $url('send', ['conversation' => $id]),
                    'identity' => $url('identity'),
                    'devices' => $url('devices'),
                    'history' => $url('history'),
                ],
                'text' => trans('wirechat::secret'),
                'replies' => $panel->hasMessageReplyAction(),
                'deletes' => $panel->hasDeleteMessageActions(),
                'maxLength' => min(4000, $panel->getMaxMessageLength()),
            ],
        ]);
    }

    /** Next to an ordinary chat that both already share. Never turns that one into this. */
    public function start(string $conversation): RedirectResponse
    {
        abort_unless($this->secrets->ready(), 404);
        $user = $this->user();
        $from = Wirechat::conversationModelClass()::query()->findOrFail($conversation);
        abort_unless($from->isPrivate() && Access::viewChat($user, $from) && $user->belongsToConversation($from), 403);
        abort_if($from->pendingMessageRequests()->exists(), 403);
        $peer = $from->peerParticipant($user)?->participantable;
        abort_unless($peer instanceof Model && $this->mayMessage($user, $peer), 403, __('wirechat::errors.cannot_message_user'));

        $pair = $this->secrets->pair($user, $peer);
        $existing = $this->secrets->query('chats')->where('pair', $pair)->value('conversation_id');

        $id = $existing ?? WriteTransaction::run(Wirechat::conversationModel(), function () use ($user, $peer, $pair) {
            $held = $this->secrets->query('chats')->where('pair', $pair)->value('conversation_id');

            if ($held !== null) {
                return $held;
            }

            $chat = Wirechat::conversationModel();
            $chat->type = ConversationType::PRIVATE;
            $chat->save();

            // Flagged before anybody joins, so that no request ever sees it as an ordinary chat.
            $this->secrets->query('chats')->insert(['conversation_id' => $chat->getKey(), 'pair' => $pair, 'created_at' => now(), 'updated_at' => now()]);

            foreach ([$user, $peer] as $member) {
                Wirechat::participantModelClass()::firstOrCreate(
                    ['conversation_id' => $chat->getKey(), 'participantable_type' => $member->getMorphClass(), 'participantable_id' => (string) $member->getKey()],
                    ['role' => ParticipantRole::OWNER]
                );
            }

            return $chat->getKey();
        });

        $this->secrets->forgetChats();

        return redirect()->route('wirechat.secret.'.$this->panel()->getId().'.show', ['conversation' => $id]);
    }

    public function state(Request $request, string $conversation): JsonResponse
    {
        [$chat, $participant, $peer] = $this->chat($conversation);
        $user = $this->user();
        $people = $this->people($chat, $peer);
        $this->secrets->sweep($people);

        $owners = $this->refs($people);
        $device = $request->query('device');
        $device = is_string($device) && SecretChats::isUuid($device) ? $device : '';
        $version = $this->secrets->version($chat->getKey());

        // The page says so while its reader uses it.
        if ($request->boolean('active')) {
            app(ChatLocks::class)->touch($chat->getKey(), $user);
        }

        if ($request->boolean('visible')) {
            $chat->markAsRead($user);
        }

        $messages = $chat->messages()->with('participant.participantable')->reorder()->orderByDesc('id')
            // Somebody who joined a group later holds no key for what came before.
            ->when($peer === null, static fn ($query) => $query->where($query->qualifyColumn('created_at'), '>=', $participant->getAttribute('created_at')))
            ->limit(self::PAGE)->get()->reverse()->values();

        // Those who have left stay in the directory, so that what they wrote can still be checked.
        $names = [];

        foreach ([...$people, ...$messages->map(fn (Message $message): mixed => $message->participant?->participantable)->filter()->all()] as $person) {
            $names[$this->secrets->ref($person)] = (string) $person->wirechat_name;
        }

        $wraps = $this->secrets->query('keys')->where('conversation_id', $chat->getKey())
            ->whereIn('recipient', ['device:'.$device, 'recovery:'.$this->secrets->ref($user)])->orderBy('version')->get();
        // Whoever made a key may have left since, and their signature is still checked.
        $directory = array_values(array_unique([...$owners, ...array_keys($names), ...$wraps->pluck('signer')->all()]));

        return $this->json([
            'canSend' => $this->canSend($chat, $peer),
            'identities' => $this->identities($directory),
            'devices' => $this->devices($directory),
            'members' => $owners,
            'names' => (object) $names,
            'version' => $version,
            'current' => $this->secrets->isCurrent($chat->getKey(), $owners),
            'epoch' => $this->epoch($chat, $version),
            'recipients' => $this->secrets->recipients($owners),
            'wraps' => $this->wraps($wraps),
            'messages' => $messages->map(fn (Message $message): array => $this->message($message))->all(),
        ]);
    }

    /** The signed-in person's own public keys and encrypted backup. */
    public function identity(): JsonResponse
    {
        abort_unless($this->secrets->ready(), 404);
        $owner = $this->secrets->ref($this->user());
        $row = $this->secrets->query('identities')->where('owner', $owner)->first();

        return $this->json(['identity' => $row === null ? null : [
            'signPublic' => $row->sign_public, 'recoveryPublic' => $row->recovery_public, 'recoverySignature' => $row->recovery_signature,
            'backup' => $row->backup, 'salt' => $row->backup_salt, 'iv' => $row->backup_iv,
        ]]);
    }

    public function storeIdentity(Request $request): JsonResponse
    {
        abort_unless($this->secrets->ready(), 404);
        $input = $request->validate([
            'signPublic' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{87}\z/'],
            'recoveryPublic' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{87}\z/'],
            'recoverySignature' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{86}\z/'],
            'backup' => ['required', 'string', 'max:4000', 'regex:/\A[A-Za-z0-9_-]+\z/'],
            'salt' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{22}\z/'],
            'iv' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{16}\z/'],
            'reset' => ['sometimes', 'boolean'],
        ]);
        $user = $this->user();
        $owner = $this->secrets->ref($user);

        DB::transaction(function () use ($input, $owner): void {
            $exists = $this->secrets->query('identities')->where('owner', $owner)->exists();
            abort_if($exists && ! ($input['reset'] ?? false), 409);

            // A new identity: nothing wrapped for the old one opens again.
            if ($exists) {
                $recipients = ['recovery:'.$owner];

                foreach ($this->secrets->query('devices')->where('owner', $owner)->pluck('uuid') as $uuid) {
                    $recipients[] = 'device:'.$uuid;
                }

                $this->secrets->query('keys')->whereIn('recipient', $recipients)->delete();
                $this->secrets->query('devices')->where('owner', $owner)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            }

            $this->secrets->query('identities')->updateOrInsert(['owner' => $owner], [
                'sign_public' => $input['signPublic'], 'recovery_public' => $input['recoveryPublic'],
                'recovery_signature' => $input['recoverySignature'], 'backup' => $input['backup'],
                'backup_salt' => $input['salt'], 'backup_iv' => $input['iv'], 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return $this->json(['stored' => true]);
    }

    public function storeDevice(Request $request): JsonResponse
    {
        abort_unless($this->secrets->ready(), 404);
        $input = $request->validate([
            'uuid' => ['required', 'string', 'uuid'],
            'ecdhPublic' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{87}\z/'],
            'signPublic' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{87}\z/'],
            'certificate' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{86}\z/'],
        ]);
        abort_unless(SecretChats::isUuid($input['uuid']), 422);
        $user = $this->user();
        $owner = $this->secrets->ref($user);
        abort_unless($this->secrets->query('identities')->where('owner', $owner)->exists(), 409);
        $this->secrets->sweep([$user]);
        abort_if($this->secrets->query('devices')->where('owner', $owner)->whereNull('revoked_at')->count() >= self::DEVICES, 422);

        try {
            $this->secrets->query('devices')->insert([
                'owner' => $owner, 'uuid' => $input['uuid'], 'ecdh_public' => $input['ecdhPublic'], 'sign_public' => $input['signPublic'],
                'certificate' => $input['certificate'], 'trusted_device_id' => $this->secrets->currentDevice($user),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            abort(409);
        }

        return $this->json(['stored' => true]);
    }

    /** Every key version kept for the person's recovery key, for a newly set up browser. */
    public function history(): JsonResponse
    {
        abort_unless($this->secrets->ready(), 404);
        $owner = $this->secrets->ref($this->user());
        $rows = $this->secrets->query('keys')->where('recipient', 'recovery:'.$owner)->orderBy('version')->limit(2000)->get();
        $owners = $rows->pluck('signer')->push($owner)->unique()->values()->all();

        return $this->json([
            'identities' => $this->identities($owners),
            'devices' => $this->devices($owners),
            'wraps' => $this->wraps($rows),
        ]);
    }

    public function storeKeys(Request $request, string $conversation): JsonResponse
    {
        [$chat, , $peer] = $this->chat($conversation);
        $user = $this->user();
        $group = $peer === null;
        $input = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'device' => ['required', 'string', 'uuid'],
            'wraps' => ['required', 'array', 'min:'.($group ? 2 : 3), 'max:'.(($group ? SecretChats::MAX_MEMBERS : 2) * (self::DEVICES + 1))],
            'wraps.*.recipient' => ['required', 'string', 'max:160', 'distinct'],
            'wraps.*.ephemeral' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{87}\z/'],
            'wraps.*.iv' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{16}\z/'],
            'wraps.*.wrapped' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{64}\z/'],
            'wraps.*.signature' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{86}\z/'],
            'members' => [$group ? 'required' : 'prohibited', 'array', 'max:'.SecretChats::MAX_MEMBERS],
            'members.*' => ['required', 'string', 'max:150', 'distinct'],
            'commitment' => [$group ? 'required' : 'prohibited', 'string', 'regex:/\A[A-Za-z0-9_-]{43}\z/'],
            'signature' => [$group ? 'required' : 'prohibited', 'string', 'regex:/\A[A-Za-z0-9_-]{86}\z/'],
        ]);

        try {
            // Members, browsers and the version are read under the write lock the insert holds.
            WriteTransaction::run($chat, function () use ($chat, $peer, $user, $input, $group): void {
                abort_unless($user->belongsToConversation($chat) && $this->canSend($chat, $peer), 403);
                $people = $this->people($chat, $peer);
                $this->secrets->sweep($people);
                $owners = $this->refs($people);
                $me = $this->secrets->ref($user);
                // In a group whoever has not set up yet is left out until they have.
                abort_unless($group || $this->secrets->query('identities')->whereIn('owner', $owners)->count() === 2, 409);
                abort_unless($this->secrets->query('devices')->where('owner', $me)->where('uuid', $input['device'])->whereNull('revoked_at')->exists(), 403);
                abort_unless((int) $input['version'] === $this->secrets->version($chat->getKey()) + 1, 409);
                $named = array_column($input['wraps'], 'recipient');
                sort($named, SORT_STRING);
                abort_unless($named === $this->secrets->recipients($owners), 409);

                $members = null;

                if ($group) {
                    $members = array_values($input['members']);
                    sort($members, SORT_STRING);
                    abort_unless($members === $owners, 409);
                }

                $this->secrets->query('epochs')->insert([
                    'conversation_id' => $chat->getKey(), 'version' => (int) $input['version'], 'recipients' => json_encode($named),
                    'signer' => $me, 'signer_device' => $input['device'], 'members' => $members === null ? null : json_encode($members),
                    'commitment' => $input['commitment'] ?? null, 'signature' => $input['signature'] ?? null, 'created_at' => now(),
                ]);
                $this->secrets->query('keys')->insert(array_map(static fn (array $wrap): array => [
                    'conversation_id' => $chat->getKey(), 'version' => (int) $input['version'], 'recipient' => $wrap['recipient'],
                    'signer' => $me, 'signer_device' => $input['device'], 'ephemeral' => $wrap['ephemeral'],
                    'iv' => $wrap['iv'], 'wrapped' => $wrap['wrapped'], 'signature' => $wrap['signature'], 'created_at' => now(),
                ], $input['wraps']));
            });
        } catch (UniqueConstraintViolationException) {
            abort(409);
        }

        return $this->json(['stored' => true]);
    }

    public function store(Request $request, string $conversation): JsonResponse
    {
        [$chat, $participant, $peer] = $this->chat($conversation);
        $user = $this->user();
        $input = $request->validate(['body' => ['required', 'string'], 'reply' => ['nullable', 'integer']]);
        $reply = $input['reply'] ?? null;

        try {
            $message = WriteTransaction::run($chat, function () use ($chat, $participant, $peer, $user, $input, $reply): Message {
                // Membership and the key are checked under the write lock the message is stored with.
                abort_unless($user->belongsToConversation($chat) && $this->canSend($chat, $peer), 403, __('wirechat::errors.cannot_message_user'));
                $envelope = $this->accept($chat, $peer, $input['body']);

                if ($reply !== null) {
                    $replied = $chat->messages()->whereKey($reply)
                        // As in state(): a group member is shown nothing from before they joined.
                        ->when($peer === null, static fn ($query) => $query->where($query->qualifyColumn('created_at'), '>=', $participant->getAttribute('created_at')))
                        ->first();
                    abort_if($replied === null, 422);
                    // The same rules as a reply written on the chat screen.
                    abort_unless($this->panel()->hasMessageReplyAction() && ! isset($replied->meta['service'])
                        && Access::message($user, 'reply', $replied, $chat, $participant), 403);
                }

                $message = Wirechat::messageModelClass()::create([
                    'conversation_id' => $chat->getKey(), 'participant_id' => $participant->getKey(),
                    'reply_id' => $reply, 'body' => $input['body'],
                ]);
                abort_unless($message->exists, 422);

                // The same message cannot be stored twice, whether retried or replayed.
                $this->secrets->query('messages')->insert(['conversation_id' => $chat->getKey(), 'uuid' => $envelope['u'], 'message_id' => $message->getKey()]);
                $participant->update(['last_active_at' => now()]);
                $chat->updated_at = now();
                $chat->save();

                return $message;
            });
        } catch (UniqueConstraintViolationException) {
            return $this->json(['stored' => true]);
        }

        $this->announce($chat, $message);
        $chat->markAsRead($user);

        return $this->json(['stored' => true]);
    }

    public function update(Request $request, string $conversation, string $message): JsonResponse
    {
        [$chat, $participant, $peer] = $this->chat($conversation);
        // Nothing orders the signed versions of a group message, so none replaces another.
        abort_unless($peer !== null && $this->canSend($chat, $peer) && $this->panel()->hasEditMessageAction(), 403);
        $input = $request->validate(['body' => ['required', 'string']]);
        $envelope = $this->accept($chat, $peer, $input['body']);
        $model = $this->own($chat, $participant, $message);

        // The same message under the same identity, with new text.
        abort_unless($envelope['u'] === $this->secrets->query('messages')->where('message_id', $model->getKey())->value('uuid'), 422);
        abort_unless($model->editBody($input['body']), 403);

        return $this->json(['stored' => true]);
    }

    public function destroy(string $conversation, string $message): JsonResponse
    {
        [$chat, $participant] = $this->chat($conversation);
        abort_unless($this->panel()->hasDeleteMessageActions(), 403);
        $model = $this->own($chat, $participant, $message);
        // "X pinned a message" and its like are not messages to act on.
        abort_if(isset($model->meta['service']), 403);
        abort_unless(Access::message($this->user(), 'deleteForEveryone', $model, $chat, $participant), 403);
        $model->deleteForEveryone($this->user());

        return $this->json(['deleted' => true]);
    }

    private function own(Conversation $chat, Model $participant, string $id): Message
    {
        $message = $chat->messages()->whereKey($id)->firstOrFail();
        abort_unless((string) $message->participant_id === (string) $participant->getKey(), 403);

        return $message;
    }

    /** @return array{v: int, u: string, i: string, c: string, d?: string, s?: string} */
    private function accept(Conversation $chat, ?Model $peer, string $body): array
    {
        $envelope = $this->secrets->envelope($body, $peer === null);
        abort_if($envelope === null, 422, __('wirechat::secret.only_encrypted'));

        $people = $this->people($chat, $peer);
        $this->secrets->sweep($people);
        // Under a key that a removed member or device no longer shares.
        abort_unless($envelope['v'] === $this->secrets->version($chat->getKey())
            && $this->secrets->isCurrent($chat->getKey(), $this->refs($people)), 409);
        // Signed by a browser of the sender. Readers check the signature itself.
        abort_unless($peer !== null || $this->secrets->query('devices')->where('owner', $this->secrets->ref($this->user()))
            ->where('uuid', $envelope['d'] ?? '')->whereNull('revoked_at')->exists(), 403);

        return $envelope;
    }

    /**
     * The other side of a secret chat, or null for a group.
     *
     * @return array{0: Conversation, 1: Participant, 2: ?Model}
     */
    private function chat(string $conversation, bool $closed = false): array
    {
        abort_unless($this->secrets->ready() && $this->secrets->keepsEpochs() && $this->secrets->isSecret($conversation), 404);
        $user = $this->user();
        $chat = Wirechat::conversationModelClass()::query()->findOrFail($conversation);
        abort_unless(Access::viewChat($user, $chat) && $user->belongsToConversation($chat), 403);
        $participant = $chat->participant($user);
        abort_unless($participant !== null, 403);
        // Only the page itself answers a closed chat, with the PIN screen.
        abort_if(! $closed && app(ChatLocks::class)->isClosed($chat->getKey(), $user), 423);

        if ($this->secrets->isGroup($chat->getKey())) {
            abort_unless($this->panel()->hasSecretGroups() && $chat->isGroup(), 404);

            return [$chat, $participant, null];
        }

        $peer = $chat->peerParticipant($user)?->participantable;
        abort_unless($peer instanceof Model, 403);

        return [$chat, $participant, $peer];
    }

    /** @return list<Model> */
    private function people(Conversation $chat, ?Model $peer): array
    {
        return $peer === null ? $this->secrets->members($chat) : [$this->user(), $peer];
    }

    /**
     * @param  list<Model>  $people
     * @return list<string>
     */
    private function refs(array $people): array
    {
        $refs = array_map($this->secrets->ref(...), $people);
        sort($refs, SORT_STRING);

        return $refs;
    }

    private function canSend(Conversation $chat, ?Model $peer): bool
    {
        $user = $this->user();
        $participant = $chat->participant($user);

        if ($participant === null) {
            return false;
        }

        if ($peer === null) {
            return $chat->acceptsPostsFrom($participant) && Access::conversation($user, 'sendMessage', $chat, $participant);
        }

        return $this->mayMessage($user, $peer) && Access::conversation($user, 'sendMessage', $chat, $participant, $peer);
    }

    /** @return array<string, mixed>|null */
    private function epoch(Conversation $chat, int $version): ?array
    {
        $row = $this->secrets->query('epochs')->where('conversation_id', $chat->getKey())->where('version', $version)->first();

        return $row === null || $row->signature === null ? null : [
            'version' => (int) $row->version, 'members' => json_decode((string) $row->members, true),
            'recipients' => json_decode((string) $row->recipients, true), 'commitment' => $row->commitment,
            'signer' => $row->signer, 'signerDevice' => $row->signer_device, 'signature' => $row->signature,
        ];
    }

    private function mayMessage(Model $user, Model $peer): bool
    {
        return ! method_exists($user, 'canSendMessageTo') || $user->canSendMessageTo($peer);
    }

    private function announce(Conversation $chat, Message $message): void
    {
        $panel = $this->panel()->getId();

        MessageDelivery::afterCommit($message, static function () use ($chat, $message, $panel): void {
            try {
                // Listeners read the body as "Encrypted message".
                broadcast(new MessageCreated($message, $panel))->toOthers();
                NotifyParticipants::dispatch($chat, $message, $panel);
            } catch (\Throwable $failure) {
                MessageDelivery::reportFailure(MessageCreated::class, $failure);
            }
        });
    }

    /**
     * @param  list<string>  $owners
     * @return array<string, array<string, string>>
     */
    private function identities(array $owners): array
    {
        $identities = [];

        foreach ($this->secrets->query('identities')->whereIn('owner', $owners)->get() as $row) {
            $identities[$row->owner] = [
                'signPublic' => $row->sign_public, 'recoveryPublic' => $row->recovery_public,
                'recoverySignature' => $row->recovery_signature,
            ];
        }

        return $identities;
    }

    /**
     * @param  list<string>  $owners
     * @return list<array<string, mixed>>
     */
    private function devices(array $owners): array
    {
        return $this->secrets->query('devices')->whereIn('owner', $owners)->get()->map(static fn (object $row): array => [
            'owner' => $row->owner, 'uuid' => $row->uuid, 'ecdhPublic' => $row->ecdh_public,
            'signPublic' => $row->sign_public, 'certificate' => $row->certificate, 'active' => $row->revoked_at === null,
        ])->values()->all();
    }

    /**
     * @param  Collection<int, \stdClass>  $rows
     * @return list<array<string, mixed>>
     */
    private function wraps($rows): array
    {
        return $rows->map(static fn (object $row): array => [
            'conversation' => (string) $row->conversation_id, 'version' => (int) $row->version, 'recipient' => $row->recipient,
            'signer' => $row->signer, 'signerDevice' => $row->signer_device, 'ephemeral' => $row->ephemeral,
            'iv' => $row->iv, 'wrapped' => $row->wrapped, 'signature' => $row->signature,
        ])->values()->all();
    }

    /** @return array<string, mixed> */
    private function message(Message $message): array
    {
        $body = $message->isTampered() ? null : (string) $message->getAttributes()['body'];

        if ($body !== null && WirechatEncryption::isEncrypted($body)) {
            $body = WirechatEncryption::decryptStringFromStorage($body, (array) $message->meta);
        }

        $sender = $message->participant;

        return [
            'id' => (int) $message->getKey(),
            'sender' => $sender === null ? '' : $sender->participantable_type.':'.$sender->participantable_id,
            // Only ciphertext leaves: anything else in such a row is not shown.
            'body' => $this->secrets->envelope($body, $this->secrets->isGroup($message->conversation_id)) === null ? null : $body,
            'reply' => $message->reply_id === null ? null : (int) $message->reply_id,
            'at' => $message->created_at?->toIso8601String(),
            'edited' => $message->isEdited(),
        ];
    }

    /** @param  array<string, mixed>  $data */
    private function json(array $data): JsonResponse
    {
        return response()->json($data)->header('Cache-Control', 'no-store, private');
    }

    private function panel(): Panel
    {
        $panel = Wirechat::currentPanel();
        abort_unless($panel !== null && $panel->hasSecretChats(), 404);

        return $panel;
    }

    private function user(): Model
    {
        $this->panel();
        // Panel access itself is the route's wirechat.panelAccess middleware.
        $user = auth()->user();
        abort_unless($user instanceof Model, 403);

        return $user;
    }
}
