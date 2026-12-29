<?php

namespace Wirechat\Wirechat\Livewire\Chat;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\ContactList;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\ContactLists;
use Wirechat\Wirechat\Services\Statuses;
use Wirechat\Wirechat\Support\Access;

class Info extends ModalComponent
{
    use HasPanel;
    use ReauthorizesDialog;
    use ReceivesLiveUpdates;
    use SendsToasts;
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
        abort_unless(Access::removableChat($this->conversation), 403);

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

        $this->notifyDone(__('wirechat::toasts.chat_deleted'));
    }

    /** Puts the person of this private chat into one of the user's lists, or takes them out. */
    public function toggleContactList(mixed $list): void
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasContactLists(), 403);
        $this->authorizeDialog();

        $owner = auth()->user();
        $peer = $this->conversation->peerParticipant($owner)?->loadMissing('participantable')->participantable;
        abort_unless($peer !== null, 404);

        $lists = app(ContactLists::class);
        $own = $lists->find($owner, $list);
        $member = $own->members()->where('peer_type', $peer->getMorphClass())->where('peer_id', $peer->getKey())->first();

        if ($member) {
            $lists->remove($own, $member->getKey());
        } else {
            $lists->add($owner, $own, $peer);
        }

        $this->dispatch('wirechat-lists-changed');
        $this->notifyDone(__('wirechat::toasts.chat_listed'), key: 'contact-list');
    }

    protected function liveScopes(): array
    {
        return $this->panel()->hasStatuses() && ! $this->conversation->isSelfConversation()
            ? ['participant' => ['details']] : [];
    }

    public function placeholder()
    {
        return <<<'HTML'
        <div>
            <x-wirechat::skeleton shape="info" :count="3" />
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
            'peerStatus' => $receiver !== null && $this->panel()->hasStatuses()
                ? app(Statuses::class)->forPeople(auth()->user(), [$receiver])[PresenceAudience::key($receiver)] ?? null : null,
            'dangerActions' => $this->dangerActions(),
            ...$this->contactListData($receiver),
        ]);
    }

    /** @return array{contactLists: ?Collection<int, ContactList>, listedIn: list<mixed>} */
    private function contactListData(?Model $receiver): array
    {
        $owner = auth()->user();

        // Null shows no card: no lists on this panel, or nobody to put into one.
        if (! $this->panel()->hasContactLists() || $receiver === null || $receiver->is($owner)) {
            return ['contactLists' => null, 'listedIn' => []];
        }

        $lists = app(ContactLists::class);

        return ['contactLists' => $lists->of($owner), 'listedIn' => array_values($lists->containing($owner, $receiver)->modelKeys())];
    }

    /** @return list<array{action: string, label: string, confirm: string, helper: ?string, icon: mixed, iconAttributes: mixed}> */
    protected function dangerActions(): array
    {
        // A request can be waiting on a panel that shows none: no button that only refuses.
        if (! $this->panel()->hasDeleteChatAction() || ! Access::removableChat($this->conversation)) {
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
        abort_if(app(ChatLocks::class)->isClosed($this->conversation->getKey(), auth()->user()), 403, __('wirechat::chat_lock.is_locked'));
        abort_if($this->conversation->isGroup(), 403, __('wirechat::chat.info.messages.invalid_conversation_type_error'));
    }
}
