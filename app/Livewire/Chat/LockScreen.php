<?php

namespace Wirechat\Wirechat\Livewire\Chat;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\ChecksChatPin;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\Access;

/** Stands where a chat with a PIN would be. It reads none of its messages. */
class LockScreen extends Component
{
    use ChecksChatPin;
    use HasPanel;
    use Widget;

    private const int PASSWORD_ATTEMPTS = 5;

    private const int PASSWORD_DECAY = 900;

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

    public function unlock(mixed $pin): void
    {
        $locks = app(ChatLocks::class);
        $lock = $locks->find($this->conversation->getKey(), $this->viewer());

        if ($lock !== null) {
            if (! $this->passesPin($lock, $pin, 'pin')) {
                return;
            }

            $locks->unlock($lock);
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
    public function forgot(mixed $password): void
    {
        $user = $this->viewer();
        $key = 'wirechat:chat-lock-password:'.$user->getMorphClass().':'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, self::PASSWORD_ATTEMPTS)) {
            $this->addError('password', __('wirechat::chat_lock.wait', ['seconds' => RateLimiter::availableIn($key)]));

            return;
        }

        RateLimiter::hit($key, self::PASSWORD_DECAY);
        $guard = Auth::guard();

        if (! is_string($password) || $password === ''
            || ! $guard->getProvider()->validateCredentials($guard->user(), ['password' => $password])) {
            $this->addError('password', __('wirechat::chat_lock.wrong_password'));

            return;
        }

        RateLimiter::clear($key);
        $locks = app(ChatLocks::class);
        $lock = $locks->find($this->conversation->getKey(), $user);

        if ($lock !== null) {
            $locks->remove($lock);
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
        $user = auth()->user();
        abort_unless($user instanceof Model, 401);
        abort_unless(Access::conversation($user, 'viewChat', $this->conversation)
            && $user->belongsToConversation($this->conversation), 403);

        return $user;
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
