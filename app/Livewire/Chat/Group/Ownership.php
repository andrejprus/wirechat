<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\NormalizesSearch;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\ParticipantSearch;
use Wirechat\Wirechat\Services\GroupOwnership;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

/** The owner picks the member who takes the group over. */
class Ownership extends ModalComponent
{
    use HasPanel;
    use NormalizesSearch;
    use ReauthorizesDialog;
    use RefusesLockedChat;

    /** More than this are found by searching. */
    private const int SHOWN = 50;

    #[Locked]
    public Conversation $conversation;

    public $search;

    /** It takes the whole window, as the settings do. */
    #[\Override]
    public static function modalAttributes(): array
    {
        return ['settingsWindow' => true] + parent::modalAttributes();
    }

    public function mount(): void
    {
        abort_unless(auth()->check(), 401);
        $this->initializePanel($this->panel);
        $this->authorizeDialog();
    }

    public function makeOwner(mixed $member): void
    {
        $actor = auth()->user();
        abort_unless($actor instanceof Model, 401);
        abort_unless(is_int($member) || (is_string($member) && ctype_digit($member)), 404);

        app(GroupOwnership::class)->transfer($this->conversation, $actor, $member);

        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::ownership.done'));
        $this->dispatch('refreshGroupInfo')->to(Info::class);
        $this->closeChatDrawer();
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        abort_unless($this->conversation->isGroup(), 403, __('wirechat::errors.groups_only'));
        self::authorizeDialogAccess($this->panel(), ['conversation' => $this->conversation]);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless(Access::group(auth()->user(), 'transferOwnership', $arguments['conversation']->group), 403, __('wirechat::ownership.not_owner'));
        self::refuseLockedChat($arguments['conversation']);
    }

    public function render()
    {
        return view('wirechat::livewire.chat.group.ownership');
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        $ownership = app(GroupOwnership::class);
        $members = $this->conversation->participants()
            ->whereKeyNot((int) $this->conversation->participant(auth()->user())?->getKey())
            ->when(filled($this->search), function ($query): void {
                $search = new ParticipantSearch($this->panel()->getSearchableAttributes(), (string) $this->search);
                $query->whereHas('participantable', $search->apply(...));
            })
            ->with('participantable')
            ->orderBy('id')
            ->limit(self::SHOWN + 1)
            ->get();

        return [
            'hasMore' => $members->count() > self::SHOWN,
            'memberRows' => array_map(fn (Participant $member): array => [
                'id' => (int) $member->getKey(),
                'name' => $member->getRelationValue('participantable')?->getAttribute('wirechat_name') ?? __('wirechat::chat.labels.user'),
                'avatar' => $member->getRelationValue('participantable')?->getAttribute('wirechat_avatar_url'),
                'eligible' => $ownership->eligible($this->conversation, $member),
            ], $members->take(self::SHOWN)->values()->all()),
        ];
    }
}
