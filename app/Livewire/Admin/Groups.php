<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ManagesCases;
use App\Livewire\Admin\Concerns\PagesResults;
use App\Models\User;
use App\Moderation\Restriction;
use App\Services\Admin\GroupRemoval;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Participant;

class Groups extends Component
{
    use AuthorizesAdministrator, ManagesCases, PagesResults;

    /** The group whose members are shown. */
    #[Locked]
    public ?int $groupId = null;

    #[Locked]
    public bool $deleted = false;

    public function show(mixed $id): void
    {
        $this->administrator();

        $this->groupId = (int) $this->group($this->recordId($id))->getKey();
        $this->deleted = false;
        $this->page = 1;
    }

    public function back(): void
    {
        $this->administrator();

        $this->groupId = null;
        $this->page = 1;
    }

    public function delete(mixed $id, GroupRemoval $removal): void
    {
        $removal->delete($this->administrator('groups.remove'), $this->group($this->recordId($id)));

        $this->groupId = null;
        $this->deleted = true;
    }

    protected function caseSubject(int $id): User|Group|null
    {
        return $this->groups()->find($id);
    }

    protected function caseTypes(): array
    {
        return Restriction::GROUP_TYPES;
    }

    protected function ability(): string
    {
        return 'groups.view';
    }

    public function render(): View
    {
        $this->administrator();

        if ($this->managingId !== null) {
            if ($managed = $this->groups()->find($this->managingId)) {
                return $this->caseView($managed);
            }

            $this->managingId = null;
        }

        $group = $this->groupId === null ? null : $this->groups()->find($this->groupId);

        if ($group === null && $this->groupId !== null) {
            $this->groupId = null;
            $this->page = 1;
        }

        return $group ? $this->members($group) : $this->listing();
    }

    private function listing(): View
    {
        $needle = $this->needle();

        ['rows' => $groups, 'pager' => $pager] = $this->pageOf($this->groups()
            ->when($needle !== '', function (Builder $query) use ($needle): void {
                $query->scopes(['matchingText' => [$needle]]);
            })
            ->latest('id'));

        // Current members only: those who left or were removed are scoped out.
        $counts = Wirechat::participantModelClass()::query()
            ->whereIn('conversation_id', $groups->pluck('conversation_id'))
            ->toBase()
            ->groupBy('conversation_id')
            ->selectRaw('conversation_id, count(*) as members')
            ->pluck('members', 'conversation_id');

        return view('app::admin.groups', [
            'pager' => $pager,
            'groups' => $groups->map(fn (Group $group): array => $this->row($group, (int) ($counts[$group->conversation_id] ?? 0)))->all(),
        ]);
    }

    private function members(Group $group): View
    {
        $query = Wirechat::participantModelClass()::query()
            ->where('conversation_id', $group->conversation_id)
            ->with('participantable')
            ->oldest('id');

        ['rows' => $members, 'pager' => $pager] = $this->pageOf($query);
        $total = Wirechat::participantModelClass()::query()->where('conversation_id', $group->conversation_id)->count();

        return view('app::admin.members', [
            'pager' => $pager,
            'group' => $this->row($group, $total),
            'members' => $members->map(function (Participant $participant): array {
                // Null once the account is gone.
                $account = $participant->getRelationValue('participantable');

                return [
                    'id' => $participant->getKey(),
                    'name' => $account instanceof Model ? $account->getAttribute('wirechat_name') : __('account::admin.groups.deleted_account'),
                    'email' => $account instanceof Model ? $account->getAttribute('email') : null,
                    'role' => __('account::admin.roles.'.$participant->role->value),
                ];
            })->all(),
        ]);
    }

    /** @return array{id: int|string, name: string, members: int, created: ?string} */
    private function row(Group $group, int $members): array
    {
        return [
            'id' => $group->getKey(),
            'name' => filled($group->name) ? (string) $group->name : __('account::admin.groups.unnamed'),
            'members' => $members,
            'created' => $group->created_at?->isoFormat('LL'),
        ];
    }

    /** @return Builder<Group> */
    private function groups(): Builder
    {
        return Wirechat::groupModelClass()::query()->whereHas('conversation');
    }

    private function group(int $id): Group
    {
        return $this->groups()->findOrFail($id);
    }
}
