<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\NormalizesSearch;
use Wirechat\Wirechat\Livewire\Concerns\OpensGroupSettingsDialog;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\ParticipantSearch;
use Wirechat\Wirechat\Services\GroupOwnership;
use Wirechat\Wirechat\Support\BrowserId;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

/** The owner picks the member who takes the group over. */
class Ownership extends ModalComponent
{
    use HasPanel;
    use NormalizesSearch;
    use OpensGroupSettingsDialog;
    use ReauthorizesDialog;
    use RefusesLockedChat;
    use SendsToasts;

    /** More than this are found by searching. */
    private const int SHOWN = 50;

    #[Locked]
    public Conversation $conversation;

    public $search;

    public function mount(): void
    {
        $this->openSettingsDialog();
    }

    public function makeOwner(mixed $member): void
    {
        $actor = auth()->user();
        abort_unless($actor instanceof Model, 401);
        abort_unless(BrowserId::parse($member) !== null, 404);

        app(GroupOwnership::class)->transfer($this->conversation, $actor, $member);

        $this->announceSettingChange(__('wirechat::ownership.done'));
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        self::requireGroupAbility($arguments['conversation'], 'transferOwnership', __('wirechat::ownership.not_owner'));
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
