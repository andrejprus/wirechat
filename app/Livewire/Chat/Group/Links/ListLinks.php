<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Links;

use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Support\Access;

#[On('refreshGroupInvites')]
class ListLinks extends Component
{
    use HasPanel;
    use RefusesLockedChat;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public int $perPage = 3;

    protected int $perPageStep = 10;

    public function mount(): void
    {
        $this->initializePanel($this->panel);

        $this->authorizeAccess(__('wirechat::errors.cannot_manage_links'));

        $this->conversation = $this->conversation->load('group');
    }

    public function loadMore(): void
    {
        $this->authorizeAccess(__('wirechat::errors.cannot_load_more_links'));

        $this->perPage += $this->perPageStep;
    }

    public function render()
    {
        $this->authorizeAccess(__('wirechat::errors.cannot_view_links'));

        $group = $this->conversation->loadMissing('group')->group;

        $invites = $group->inviteLinks()
            ->active()
            ->forPanel($this->panel()->getId())
            ->additional()
            ->with('createdBy')
            ->latest('id')
            ->take($this->perPage + 1)
            ->get();

        $canLoadMore = $invites->count() > $this->perPage;

        return view('wirechat::livewire.chat.group.links.list', [
            'additionalInvites' => $invites->take($this->perPage),
            'canLoadMore' => $canLoadMore,
        ]);
    }

    protected function authorizeAccess(string $message): void
    {
        abort_unless($this->panel()->hasGroupInvitations(), 404);

        abort_unless(auth()->check(), 401);
        abort_unless(auth()->user()->belongsToConversation($this->conversation), 403, $message);
        abort_if($this->conversation->isPrivate(), 403, __('wirechat::errors.groups_only'));

        abort_unless(Access::group(auth()->user(), 'manageInvites', $this->conversation->loadMissing('group')->group), 403, $message);
        self::refuseLockedChat($this->conversation);
    }
}
