<?php

namespace Wirechat\Wirechat\Livewire\Chat;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Wirechat\Wirechat\Actions\Chats\OpenPrivateChat;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Concerns\DecryptsClientValues;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\OpensAsStickyDialog;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesPanelSearchResults;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Queries\ConversationPair;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\MessageForwarder;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\SendTokens;
use Wirechat\Wirechat\Support\WriteTransaction;

/** Chooses where to forward messages of one chat. */
class Forward extends ModalComponent
{
    use DecryptsClientValues;
    use HasPanel;
    use OpensAsStickyDialog;
    use ReauthorizesDialog;
    use ResolvesPanelSearchResults;
    use SendsToasts;

    /** Chats offered at once, and how far back a search looks. */
    private const int OFFERED = 30;

    private const int SEARCHED = 200;

    #[Locked]
    public Conversation $conversation;

    /** @var array<mixed> Encrypted ids of the chosen messages, as the browser sent them. */
    #[Locked]
    public array $messages = [];

    /** @var array<string, array{type: string, id: mixed, name: string}> */
    #[Locked]
    public array $selected = [];

    public $search = '';

    public $comment = '';

    public bool $hideName = false;

    public bool $hideCaptions = false;

    /** Names this forward, so that repeating it after a lost answer stores nothing twice. */
    #[Locked]
    public string $sendToken = '';

    public function mount(): void
    {
        $this->initializePanel($this->panel);
        $this->authorizeDialog();
        $this->sendToken = (string) Str::uuid();
    }

    protected function authorizeDialog(): void
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasMessageForwarding(), 404);
        $this->sources(false);
    }

    /** @return array{0: EloquentCollection<int, Message>, 1: array<int|string, list<int|string>>} */
    private function sources(bool $hideCaptions): array
    {
        abort_if($this->messages === [] || count($this->messages) > MessageForwarder::LIMIT, 422);
        $model = Wirechat::messageModel();
        $ids = array_map(fn (mixed $token) => is_string($token) ? $this->decryptRecordKey($token, $model) : abort(404), $this->messages);

        return app(MessageForwarder::class)->sources(auth()->user(), $this->conversation, $ids, $hideCaptions, $this->panel());
    }

    /**
     * Saved messages, then recent chats, then people the search finds.
     *
     * @return Collection<string, array{type: string, id: mixed, name: string, avatar: mixed, group: bool}>
     */
    protected function targets(): Collection
    {
        $user = auth()->user();
        $needle = mb_strtolower(trim((string) $this->search));
        $matches = fn (string $name): bool => $needle === '' || str_contains(mb_strtolower($name), $needle);
        $saved = (string) __('wirechat::chat.actions.forward.saved');
        $targets = Access::selfMessaging() && $matches($saved) ? ['self' => $this->target('self', 0, $saved, $user->wirechat_avatar_url)] : [];
        $known = [$user->getMorphClass().':'.$user->getKey() => true];

        $chats = $user->conversations()->with('group.cover')
            ->latest('updated_at')->limit($needle === '' ? self::OFFERED : self::SEARCHED)->get();
        [$groups, $direct] = $chats->partition(fn (Conversation $chat): bool => $chat->isGroup());
        // A private chat is named after the peer. A group only has to know that
        // the viewer is in it, not every member.
        $direct->load('participants.participantable');
        $groups->load(['participants' => fn ($query) => $query->whereParticipantable($user)]);

        $locks = app(ChatLocks::class);

        foreach ($chats as $chat) {
            // A chat behind its PIN takes nothing, and its person is not offered anew.
            if ($locks->isClosed($chat->getKey(), $user)) {
                if ($chat->isSelf()) {
                    unset($targets['self']);
                } elseif ($chat->isPrivate() && ($locked = $chat->peerParticipant($user)?->participantable)) {
                    $known[$locked->getMorphClass().':'.$locked->getKey()] = true;
                }

                continue;
            }

            if ($chat->isSelf() || app(SecretChats::class)->isSecret($chat->getKey()) || count($targets) >= self::OFFERED || ($chat->isGroup() && ! Access::viewChat($user, $chat))) {
                continue;
            }

            $peer = $chat->isPrivate() ? $chat->peerParticipant($user)?->participantable : null;
            $name = (string) ($chat->isGroup() ? $chat->group?->name : $peer?->wirechat_name);
            if ($peer) {
                $known[$peer->getMorphClass().':'.$peer->getKey()] = true;
            }

            if ($name !== '' && $matches($name)) {
                $targets['chat:'.$chat->getKey()] = $this->target('chat', $chat->getKey(), $name, $chat->isGroup() ? $chat->group?->cover_url : $peer?->wirechat_avatar_url, $chat->isGroup());
            }
        }

        if ($needle !== '') {
            foreach ($this->panelSearchModels() as $model) {
                $key = $model->getMorphClass().':'.$model->getKey();
                if (! isset($known[$key])) {
                    $targets['user:'.$key] = $this->target($model->getMorphClass(), $model->getKey(), (string) $model->wirechat_name, $model->wirechat_avatar_url);
                }
            }
        }

        return new Collection($targets);
    }

    /** @return array{type: string, id: mixed, name: string, avatar: mixed, group: bool} */
    private function target(string $type, mixed $id, string $name, mixed $avatar, bool $group = false): array
    {
        return ['type' => $type, 'id' => $id, 'name' => $name, 'avatar' => $avatar, 'group' => $group];
    }

    public function toggle(string $key): void
    {
        if (isset($this->selected[$key])) {
            unset($this->selected[$key]);

            return;
        }

        $target = $this->targets()->get($key);
        if ($target && count($this->selected) < MessageForwarder::TARGETS) {
            $this->selected[$key] = ['type' => $target['type'], 'id' => $target['id'], 'name' => $target['name']];
        }
    }

    public function send(): void
    {
        $this->authorizeDialog();
        if ($this->selected === []) {
            return;
        }

        abort_unless(is_string($this->comment) && mb_strlen($this->comment) <= $this->panel()->getMaxMessageLength(), 422);

        $forwarder = app(MessageForwarder::class);
        [$sources, $captions] = $this->sources($this->hideCaptions);
        $delivered = [];
        $copies = [];
        // Why the files cannot be sent on, once one chat has found out.
        $failure = null;
        // The same comment and choices make the same send; changing one makes another.
        $token = $this->sendToken === '' ? null
            : hash('sha256', serialize([$this->sendToken, trim($this->comment), $this->hideName, $this->hideCaptions]));

        foreach ($this->selected as $key => $target) {
            // Stored by a request whose answer was lost: nothing may refuse it now.
            $done = $token === null ? null : $this->existingChat($target);
            if ($done !== null && SendTokens::storedIn($done, auth()->user(), $token)) {
                $delivered[$key] = true;
                if ($done->is($this->conversation)) {
                    $copies = $this->latestOwnKeys($done, $sources->count() + (trim($this->comment) === '' ? 0 : 1));
                }

                continue;
            }

            // It is the files that were refused, not the chat: no further chat would get them.
            if ($failure !== null) {
                continue;
            }

            try {
                $conversation = $this->conversationFor($target, $sources);
                $messages = $conversation ? ($token === null ? $forwarder : $forwarder->once($token))
                    ->send(auth()->user(), $conversation, $this->panel(), $sources, $captions, $this->hideName, $this->comment) : null;
                if ($messages !== null) {
                    $delivered[$key] = true;
                    if ($conversation->is($this->conversation)) {
                        $copies = array_map(fn (Message $message) => $message->getKey(), $messages);
                    }
                }
            } catch (HttpException $refusal) {
                throw_unless(in_array($refusal->getStatusCode(), [403, 404], true), $refusal);
            } catch (ValidationException $refusal) {
                throw_unless(isset($refusal->errors()['forward']), $refusal);
                $failure = $refusal->errors()['forward'][0];
            }
        }

        $sent = count($delivered);

        if ($failure !== null) {
            // The window stays with what was not sent. A chat that has the messages leaves the choice.
            $this->selected = array_diff_key($this->selected, $delivered);
            if ($sent > 0) {
                $this->dispatch('refresh-chats')->to(Chats::class);
            }
            // Announced without copies, it would still drop what is picked in the open chat.
            if ($copies !== []) {
                $this->dispatch('wc-forwarded', messages: $copies);
            }
            $this->notifyDone(implode(' ', array_filter([
                $sent > 0 ? __('wirechat::chat.actions.forward.sent', ['count' => $sent]) : null,
                $failure,
            ])), type: ToastType::Warning);

            return;
        }

        $skipped = count($this->selected) - $sent;
        // Nothing stays chosen: a dialog that is still in the page starts over.
        $this->selected = [];
        $this->sendToken = (string) Str::uuid();
        $report = array_filter([
            $sent > 0 ? __('wirechat::chat.actions.forward.sent', ['count' => $sent]) : null,
            $skipped > 0 ? __('wirechat::chat.message_request.messages.some_not_sent', ['count' => $skipped]) : null,
        ]);

        $this->dispatch('refresh-chats')->to(Chats::class);
        // The open chat shows its own copies: a broadcast does not come back to its sender.
        $this->dispatch('wc-forwarded', messages: $copies);
        $this->notifyDone(implode(' ', $report), type: $skipped > 0 ? ToastType::Warning : ToastType::Success);
        $this->closeWirechatModal();
    }

    /**
     * @param  array{type: string, id: mixed, name: string}  $target
     * @param  EloquentCollection<int, Message>  $sources
     */
    private function conversationFor(array $target, EloquentCollection $sources): ?Conversation
    {
        $user = auth()->user();

        if ($target['type'] === 'self') {
            return Access::selfMessaging() ? $user->createConversationWith($user) : null;
        }

        if ($target['type'] === 'chat') {
            return Wirechat::conversationModelClass()::query()->find($target['id']);
        }

        $person = $this->person($target);

        // Refused before a chat is created for nothing.
        if (! $person || ! $user->canSendMessageTo($person) || ! app(MessageForwarder::class)->accepts($user, $person, $this->panel(), $sources)) {
            return null;
        }

        // A chat opened for a person the copies may not go to is taken back again.
        return WriteTransaction::run(Wirechat::conversationModel(), function () use ($user, $person, $sources): ?Conversation {
            $conversation = app(OpenPrivateChat::class)->handle($user, $person, $this->panel());

            abort_unless($conversation === null || app(MessageForwarder::class)->allows($user, $conversation, $this->panel(), $sources), 403);

            return $conversation;
        });
    }

    /** @param  array{type: string, id: mixed, name: string}  $target */
    private function person(array $target): ?Model
    {
        $class = Model::getActualClassNameForMorph($target['type']);

        return $class::query()->find($target['id']);
    }

    /**
     * The chat a target means, without creating one.
     *
     * @param  array{type: string, id: mixed, name: string}  $target
     */
    private function existingChat(array $target): ?Conversation
    {
        if ($target['type'] === 'chat') {
            return Wirechat::conversationModelClass()::query()->find($target['id']);
        }

        $user = auth()->user();
        $person = $target['type'] === 'self' ? $user : $this->person($target);
        if ($person === null) {
            return null;
        }

        return $person->is($user)
            ? ConversationPair::existingSelf($user->getMorphClass(), (string) $user->getKey())
            : ConversationPair::existingPrivate($user->getMorphClass(), (string) $user->getKey(), $person->getMorphClass(), (string) $person->getKey());
    }

    /** @return list<mixed> the keys of the user's newest messages in the chat, oldest first */
    private function latestOwnKeys(Conversation $conversation, int $count): array
    {
        $participant = $conversation->participant(auth()->user());

        return $participant === null ? [] : $conversation->messages()->where('participant_id', $participant->getKey())
            ->latest('id')->limit($count)->pluck('id')->reverse()->values()->all();
    }

    public function render()
    {
        $targets = $this->targets();

        return view('wirechat::livewire.chat.forward', [
            'targets' => $targets,
            'count' => count($this->messages),
            'ownAccountSearched' => $this->searchedOwnAccount($targets),
        ]);
    }
}
