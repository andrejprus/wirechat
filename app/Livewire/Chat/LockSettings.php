<?php

namespace Wirechat\Wirechat\Livewire\Chat;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Actions\Chats\SetChatPin;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\ChatLocks;

/** Sets, changes and removes the viewer's own PIN on one chat. */
class LockSettings extends ModalComponent
{
    use HasPanel;
    use ReauthorizesDialog;
    use SendsToasts;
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

    public function setPin(#[\SensitiveParameter] mixed $pin, #[\SensitiveParameter] mixed $repeat): void
    {
        if (app(SetChatPin::class)->set($this->panel(), auth()->user(), $this->conversation, $pin, $repeat, $this->addError(...))) {
            $this->finish('saved');
        }
    }

    public function changePin(
        #[\SensitiveParameter] mixed $current,
        #[\SensitiveParameter] mixed $pin,
        #[\SensitiveParameter] mixed $repeat,
    ): void {
        if (app(SetChatPin::class)->change($this->panel(), auth()->user(), $this->conversation, $current, $pin, $repeat, $this->addError(...))) {
            $this->finish('saved');
        }
    }

    public function removePin(#[\SensitiveParameter] mixed $current): void
    {
        if (app(SetChatPin::class)->remove($this->panel(), auth()->user(), $this->conversation, $current, $this->addError(...))) {
            $this->finish('removed');
        }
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
        app(SetChatPin::class)->authorize($this->panel(), auth()->user(), $this->conversation);
    }

    private function viewer(): Model
    {
        $user = auth()->user();
        abort_unless($user instanceof Model, 401);

        return $user;
    }

    private function finish(string $message): void
    {
        $this->dispatch('wc-chat-lock-changed');
        $this->notifyDone(__('wirechat::chat_lock.'.$message));
        $this->forceClose()->closeWirechatModal();
    }
}
