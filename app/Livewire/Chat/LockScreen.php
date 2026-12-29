<?php

namespace Wirechat\Wirechat\Livewire\Chat;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Wirechat\Wirechat\Actions\Chats\UnlockChat;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\SecretChats;

/** Stands where a chat with a PIN would be. It reads none of its messages. */
class LockScreen extends Component
{
    use HasPanel;
    use Widget;

    /** @var Conversation the pages pass its key, so it cannot be typed */
    #[Locked]
    public $conversation;

    public function mount(): void
    {
        $this->initializePanel($this->panel);

        $this->conversation = $this->resolve($this->conversation);
        $this->viewer();
    }

    private function resolve(mixed $given): Conversation
    {
        if ($given instanceof Conversation) {
            return $given;
        }

        abort_unless(is_int($given) || is_string($given), 404);

        return Wirechat::conversationModel()::query()->whereKey($given)->firstOrFail();
    }

    public function unlock(#[\SensitiveParameter] mixed $pin): void
    {
        $refusal = app(UnlockChat::class)->withPin(auth()->user(), $this->conversation, $pin);

        if ($refusal !== null) {
            $this->addError('pin', $refusal);

            return;
        }

        $this->open();
    }

    /** The PIN may be taken off in its dialog while this screen stands. */
    #[On('wc-chat-lock-changed')]
    public function openIfUnlocked(): void
    {
        if (! app(ChatLocks::class)->has($this->conversation->getKey(), $this->viewer())) {
            $this->open();
        }
    }

    /** Takes the PIN off once the account password is confirmed. */
    public function forgot(#[\SensitiveParameter] mixed $password): void
    {
        $refusal = app(UnlockChat::class)->withPassword(auth()->user(), $this->conversation, $password);

        if ($refusal !== null) {
            $this->addError('password', $refusal);

            return;
        }

        $this->open();
    }

    public function render()
    {
        $user = $this->viewer();
        $group = $this->conversation->isGroup() ? $this->conversation->group : null;
        $peer = $this->conversation->isGroup() ? null
            : ($this->conversation->peerParticipant($user)?->loadMissing('participantable')->participantable ?? $user);

        return view('wirechat::livewire.chat.lock-screen', [
            'name' => (string) ($group ? $group->name : $peer?->wirechat_name),
            'avatar' => $group ? $group->coverImageUrl('small', $this->panel()) : $peer?->wirechat_avatar_url,
            'chatsRoute' => $this->panel()->chatsRouteIfRegistered(),
        ]);
    }

    private function viewer(): Model
    {
        return app(UnlockChat::class)->member(auth()->user(), $this->conversation);
    }

    private function open(): void
    {
        if ($this->isWidget()) {
            $this->dispatch('wc-chat-unlocked');

            return;
        }

        $panel = $this->panel();
        $id = $this->conversation->getKey();
        $url = $panel->hasSecretChats() && app(SecretChats::class)->isSecret($id)
            ? route('wirechat.secret.'.$panel->getId().'.show', ['conversation' => $id], false)
            : $panel->chatRouteIfRegistered($id) ?? $panel->chatsUrl();

        $this->redirect($url);
    }
}
