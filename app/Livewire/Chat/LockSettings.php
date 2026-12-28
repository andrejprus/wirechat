<?php

namespace Wirechat\Wirechat\Livewire\Chat;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Concerns\ChecksChatPin;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;

/** Sets, changes and removes the viewer's own PIN on one chat. */
class LockSettings extends ModalComponent
{
    use ChecksChatPin;
    use HasPanel;
    use ReauthorizesDialog;
    use Widget;

    #[Locked]
    public Conversation $conversation;

    #[\Override]
    public static function modalAttributes(): array
    {
        return ['settingsWindow' => true, 'destroyOnClose' => true] + parent::modalAttributes();
    }

    public function mount(): void
    {
        $this->initializePanel($this->panel);
        abort_if(empty($this->conversation), 404);
        $this->authorizeDialog();
    }

    public function setPin(mixed $pin, mixed $repeat): void
    {
        $locks = app(ChatLocks::class);
        abort_unless($this->panel()->hasChatLocks() && $locks->ready(), 404);
        $participant = $this->conversation->participant($this->viewer()) ?? abort(403);

        if ($locks->has($this->conversation->getKey(), $this->viewer()) || ! $this->validNewPin($pin, $repeat)) {
            return;
        }

        $locks->set($participant, $pin);
        $this->keepOpen($locks);
        $this->finish('saved');
    }

    public function changePin(mixed $current, mixed $pin, mixed $repeat): void
    {
        $locks = app(ChatLocks::class);
        $lock = $locks->find($this->conversation->getKey(), $this->viewer()) ?? abort(404);

        if (! $this->validNewPin($pin, $repeat) || ! $this->passesPin($lock, $current, 'current')) {
            return;
        }

        $locks->change($lock, $pin);
        $this->keepOpen($locks);
        $this->finish('saved');
    }

    public function removePin(mixed $current): void
    {
        $locks = app(ChatLocks::class);
        $lock = $locks->find($this->conversation->getKey(), $this->viewer()) ?? abort(404);

        if (! $this->passesPin($lock, $current, 'remove')) {
            return;
        }

        $locks->remove($lock);
        $this->finish('removed');
    }

    public function render()
    {
        return view('wirechat::livewire.chat.lock-settings', [
            'hasLock' => app(ChatLocks::class)->has($this->conversation->getKey(), $this->viewer()),
        ]);
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        $user = $this->viewer();
        abort_unless(Access::conversation($user, 'viewChat', $this->conversation) && $user->belongsToConversation($this->conversation),
            403, __('wirechat::errors.resource_forbidden'));
        abort_unless($this->panel()->hasChatLocks() || app(ChatLocks::class)->has($this->conversation->getKey(), $user), 404);
    }

    private function viewer(): Model
    {
        $user = auth()->user();
        abort_unless($user instanceof Model, 401);

        return $user;
    }

    private function validNewPin(mixed $pin, mixed $repeat): bool
    {
        if (! is_string($pin) || preg_match(ChatLocks::PIN_PATTERN, $pin) !== 1) {
            $this->addError('pin', __('wirechat::chat_lock.digits'));

            return false;
        }

        if ($pin !== $repeat) {
            $this->addError('pin', __('wirechat::chat_lock.mismatch'));

            return false;
        }

        return true;
    }

    /** Whoever has just chosen the PIN is not asked for it at once. */
    private function keepOpen(ChatLocks $locks): void
    {
        $lock = $locks->find($this->conversation->getKey(), $this->viewer());

        if ($lock !== null) {
            $locks->unlock($lock);
        }
    }

    private function finish(string $message): void
    {
        $this->dispatch('wc-chat-lock-changed');
        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::chat_lock.'.$message));
        $this->forceClose()->closeWirechatModal();
    }
}
