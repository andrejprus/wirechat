<?php

namespace Wirechat\Wirechat\Livewire\Chat;

use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Support\Access;

class Info extends ModalComponent
{
    use HasPanel;
    use ReauthorizesDialog;
    use Widget;

    #[Locked]
    public Conversation $conversation;

    public static function closeModalOnEscapeIsForceful(): bool
    {
        return false;
    }

    /**
     * -----------------------------
     * Delete Chat
     * */
    public function deleteChat()
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasDeleteChatAction(), 403);

        $this->authorizeDialog();

        // delete conversation
        $this->conversation->deleteFor(auth()->user());

        // redirect to chats page pr
        // Dispatach event instead if isWidget
        // handle widget termination
        $this->handleComponentTermination(
            redirectRoute: $this->panel()->chatsUrl(),
            events: [
                'close-chat',
                Chats::class => ['chat-deleted',  [$this->conversation->id]],
            ]
        );

    }

    public function placeholder()
    {
        return <<<'HTML'
        <div>
            <x-wirechat::loading-spin class="m-auto" :announce="true" />
        </div>
        HTML;
    }

    public function mount()
    {
        $this->initializePanel($this->panel);

        abort_if(empty($this->conversation), 404);

        abort_unless(auth()->check(), 401);
        $this->authorizeDialog();

        // load participants
        $this->conversation->load('participants.participantable');

    }

    public function render()
    {

        // Later requests restore the conversation without relations: load explicitly,
        // so that an application which prevents lazy loading does not stop here.
        $receiver = $this->conversation->peerParticipant(auth()->user())?->loadMissing('participantable')->participantable;

        // Pass data to the view
        return view('wirechat::livewire.chat.info', [
            'receiver' => $receiver,
            'wirechat_avatar_url' => $receiver?->wirechat_avatar_url,
            // Saved messages has no composer where people may not write to themselves.
            'canWrite' => ! $this->conversation->isSelfConversation() || $this->panel()->hasSelfMessaging(),
            'canSearch' => $this->panel()->hasMessageSearch(),
            'dangerActions' => $this->dangerActions(),
        ]);
    }

    /** @return list<array{action: string, label: string, confirm: string, helper: ?string, icon: mixed, iconAttributes: mixed}> */
    protected function dangerActions(): array
    {
        if (! $this->panel()->hasDeleteChatAction()) {
            return [];
        }

        return [[
            'action' => 'deleteChat',
            'label' => __('wirechat::chat.info.actions.delete_chat.label'),
            'confirm' => __('wirechat::chat.info.actions.delete_chat.confirmation_message'),
            'helper' => null,
            'icon' => $this->panel()->deleteChatActionIcon(),
            'iconAttributes' => $this->panel()->deleteChatActionIconAttributes(),
        ]];
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        abort_unless(Access::conversation(auth()->user(), 'viewChat', $this->conversation), 403, __('wirechat::errors.resource_forbidden'));
        abort_if($this->conversation->isGroup(), 403, __('wirechat::chat.info.messages.invalid_conversation_type_error'));
    }
}
