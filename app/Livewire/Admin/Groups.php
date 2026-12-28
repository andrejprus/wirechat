<?php

namespace App\Livewire\Admin;

use App\Admin\Avatars;
use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ConfirmsAction;
use App\Livewire\Admin\Concerns\ListsGroupLinks;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Livewire\Admin\Concerns\ManagesCases;
use App\Livewire\Admin\Concerns\ManagesGroup;
use App\Models\User;
use App\Moderation\Removal;
use App\Moderation\Restriction;
use App\Moderation\ViewerZone;
use App\Services\Admin\GroupDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Group;

class Groups extends Component
{
    /** @use ListsRecords<Model> */
    use AuthorizesAdministrator, ConfirmsAction, ListsGroupLinks, ListsRecords, ManagesCases, ManagesGroup {
        ConfirmsAction::confirmPassword insteadof ManagesCases;
    }

    /** A link from another administration page opens a group at once. */
    public function mount(): void
    {
        $id = filter_var(request()->query('open'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id !== false && $this->groups()->whereKey($id)->exists()) {
            $this->show($id);
        }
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

    protected function listKey(): string
    {
        if ($this->listingLinks()) {
            return 'group-'.$this->tab;
        }

        return $this->listingMembers() ? 'group-members' : 'groups';
    }

    protected function sorts(): array
    {
        if ($this->listingMembers() || $this->listingLinks()) {
            return ['oldest' => __('account::lists.sorts.oldest'), 'newest' => __('account::lists.sorts.newest')];
        }

        return $this->translated('account::groups.sorts', GroupDirectory::SORTS);
    }

    protected function bulkActions(): array
    {
        if ($this->listingLinks()) {
            return $this->linkActions();
        }

        if ($this->listingMembers() || ! $this->administrator()->canAdminister('groups.manage')) {
            return [];
        }

        return [
            'archive' => ['label' => __('account::groups.manage.archive'), 'icon' => 'inbox'],
            'unarchive' => ['label' => __('account::groups.manage.unarchive'), 'icon' => 'open'],
        ];
    }

    protected function filterFields(): array
    {
        if ($this->listingLinks()) {
            return $this->linkFilters();
        }

        if ($this->listingMembers()) {
            return [
                'member_state' => $this->selectFilter(__('account::users.status'), $this->translated('account::groups.member_states', ['current', 'left', 'removed', 'banned', 'limited'])),
                'member_role' => $this->selectFilter(__('account::users.role'), $this->translated('account::admin.roles', ['owner', 'admin', 'participant'])),
                ...$this->dateFilters(),
            ];
        }

        return [
            'state' => $this->selectFilter(__('account::lists.kind'), $this->translated('account::groups.states', GroupDirectory::STATES)),
            ...$this->dateFilters(),
            'min_members' => ['label' => __('account::groups.min_members'), 'type' => 'number'],
            'min_messages' => ['label' => __('account::groups.min_messages'), 'type' => 'number'],
        ];
    }

    protected function columns(): array
    {
        if ($this->listingLinks()) {
            return $this->linkColumns();
        }

        $columns = $this->listingMembers()
            ? ['email', 'role', 'member_status', 'joined', 'added_by', 'invited_by', 'left', 'removed_by', 'limit']
            : ['id', 'type', 'owner', 'members', 'admins', 'messages', 'files', 'complaints', 'created', 'activity', 'status'];

        return collect($columns)->mapWithKeys(fn (string $column): array => [$column => __($column === 'invited_by' ? 'account::extras.invited_by' : 'account::groups.columns.'.$column)])->all();
    }

    /** @return Builder<covariant Model> */
    protected function listQuery(): Builder
    {
        if ($this->listingLinks()) {
            return $this->linkQuery();
        }

        if ($this->listingMembers()) {
            return $this->memberQuery();
        }

        $filters = [];

        foreach (array_keys($this->fields()) as $name) {
            $filters[$name] = $this->filterValue($name);
        }

        return app(GroupDirectory::class)->query($this->needle(), $filters, $this->sorting())->with('cover', 'conversation');
    }

    /** @param Collection<int, Model> $records */
    protected function listRows(Collection $records): array
    {
        if ($this->listingLinks()) {
            return $this->linkRows($records);
        }

        if ($this->listingMembers()) {
            return $this->memberRows($records);
        }

        $numbers = app(GroupDirectory::class)->numbers($records);
        $date = ViewerZone::dates(ViewerZone::of($this->administrator()), 'LL');

        $refs = Refs::for($this->administrator());

        $refs->prime('user', $numbers['owners']->map(static fn (User $owner): mixed => $owner->getKey())->values());

        return $records->map(function (Model $record) use ($numbers, $date, $refs): array {
            /** @var Group $group */
            $group = $record;
            $id = (int) $group->getKey();
            $conversation = $group->conversation_id;
            $settings = $numbers['settings']->get($id);
            $restriction = $numbers['restrictions']->get($id);
            $members = (int) $numbers['members']->get($conversation, 0);
            $owner = $numbers['owners']->get($conversation);
            $badges = array_values(array_filter([
                $restriction === null ? null : ['label' => __('account::restrictions.types.'.$restriction), 'icon' => $restriction === 'closed' ? 'ban' : 'lock', 'tone' => 'danger'],
                $settings?->archived ? ['label' => __('account::groups.fields.archived'), 'icon' => 'inbox', 'tone' => 'warning'] : null,
                $settings?->hidden ? ['label' => __('account::groups.fields.hidden'), 'icon' => 'shield-off', 'tone' => 'muted'] : null,
                $settings?->verified ? ['label' => __('account::groups.fields.verified'), 'icon' => 'shield', 'tone' => 'accent'] : null,
                $owner === null ? ['label' => __('account::groups.states.ownerless'), 'icon' => 'warning', 'tone' => 'warning'] : null,
            ]));

            return [
                'id' => $id,
                'title' => $this->title($group),
                'subtitle' => __('account::groups.states.'.$group->type->value).' · '.__('account::admin.groups.members_count', ['count' => $members]),
                'avatar' => Avatars::group($group),
                'url' => Refs::url('group', $id),
                'links' => array_filter([$refs->one('user', $owner?->getKey())]),
                'badges' => $badges,
                'cells' => [
                    'id' => $id,
                    'type' => __('account::groups.states.'.$group->type->value),
                    'owner' => $owner?->name,
                    'members' => $members,
                    'admins' => (int) $numbers['admins']->get($conversation, 0),
                    'messages' => (int) $numbers['messages']->get($conversation, 0),
                    'files' => Number::fileSize((int) $numbers['bytes']->get($conversation, 0), 1),
                    'complaints' => (int) $numbers['complaints']->get($id, 0),
                    'created' => $date($group->created_at),
                    'activity' => $date($numbers['activity']->get($conversation)),
                    'status' => $restriction === null ? __('account::users.statuses.active') : __('account::restrictions.types.'.$restriction),
                ],
                'actions' => [
                    ['label' => __('account::usercard.open'), 'icon' => 'open', 'click' => "show({$id})"],
                    ['label' => __('account::restrictions.manage'), 'icon' => 'shield', 'click' => "manage({$id})"],
                ],
            ];
        })->all();
    }

    public function render(): View
    {
        $this->administrator();

        if ($this->managingId !== null) {
            if ($managed = $this->groups()->find($this->managingId)) {
                return $this->caseView($managed)->with('under', $this->groupId === null ? null : ['admin-group-step', 'back']);
            }

            $this->managingId = null;
        }

        $group = $this->groupId === null ? null : $this->groups()->with('cover')->find($this->groupId);

        if ($group === null) {
            $this->groupId = null;

            return $this->listView(['before' => 'app::admin.groups-head', 'canCreate' => $this->administrator()->canAdminister('groups.manage')]);
        }

        return $this->groupView($group);
    }

    /** @return Builder<Group> */
    private function groups(): Builder
    {
        // What waits in the bin is managed there only.
        return Wirechat::groupModelClass()::query()->whereHas('conversation')->whereKeyNot(Removal::held('group'));
    }

    private function group(int $id): Group
    {
        return $this->groups()->findOrFail($id);
    }

    private function title(Group $group): string
    {
        return trim((string) $group->name) !== '' ? trim((string) $group->name) : __('account::admin.groups.unnamed');
    }
}
