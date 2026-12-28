<?php

namespace Wirechat\Wirechat\Livewire\Pages;

use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\Access;

class Chat extends Component
{
    #[Locked]
    public $conversation;

    use HasPanel;

    public function mount()
    {
        // /make sure user is authenticated
        abort_unless(auth()->check(), 401);

        // We remove deleted conversation incase the user decides to visit the delted conversation
        $this->conversation = Wirechat::conversationModelClass()::where('id', $this->conversation)->firstOrFail();

        // Check if the user belongs to the conversation
        abort_unless(Access::viewChat(auth()->user(), $this->conversation), 403);

        if ($this->panel()->hasSecretChats() && app(SecretChats::class)->isSecret($this->conversation->getKey())) {
            $this->redirectRoute('wirechat.secret.'.$this->panel()->getId().'.show', ['conversation' => $this->conversation->getKey()]);
        }

    }

    public function render()
    {
        return view('wirechat::livewire.pages.chat', [
            'chatLocked' => app(ChatLocks::class)->isClosed($this->conversation->getKey(), auth()->user()),
        ])
            ->title(__('wirechat::chats.labels.heading'))
            ->layout($this->panel()->getLayout());
    }
}
