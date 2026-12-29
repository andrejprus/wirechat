<?php

namespace App\Livewire\Admin;

use App\Admin\Abilities;
use App\Admin\Avatars;
use App\Admin\Person;
use App\Admin\Refs;
use App\Admin\Role;
use App\Admin\RoleAssignment;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ConfirmsPassword;
use App\Livewire\Admin\Concerns\HoldsPassword;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Livewire\Admin\Concerns\NotifiesAdmin;
use App\Models\User;
use App\Moderation\Journal;
use App\Moderation\ViewerZone;
use App\Services\Admin\RoleManagement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/** Who may do what in the administration. */
class Roles extends Component
{
    /** @use ListsRecords<Role> */
    use AuthorizesAdministrator, ConfirmsPassword, HoldsPassword, ListsRecords;

    use NotifiesAdmin;

    /** The role being edited; 0 is a new one. */
    #[Locked]
    public ?int $editingId = null;

    /** @var array<mixed> */
    #[FlatInput]
    public array $form = [];

    /** @var array<mixed> */
    #[FlatInput]
    public array $assign = [];

    /** @var array<mixed> the rights ticked for the edited role */
    #[FlatInput]
    public array $rights = [];

    /** The assignment whose end date is being changed. */
    #[Locked]
    public ?int $heldId = null;

    /** Its last day, "" without an end. */
    #[FlatInput]
    public string $heldUntil = '';

    public function edit(mixed $id): void
    {
        $this->administrator();
        $id = $id === 0 ? 0 : $this->recordId($id);
        $role = $id === 0 ? null : Role::query()->findOrFail($id);
        $this->editingId = $id;
        $this->form = [
            'name' => (string) $role?->label(),
            'description' => (string) $role?->description,
        ];
        $this->rights = $role->abilities ?? [];
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->administrator();
        $this->editingId = null;
        $this->resetValidation();
    }

    public function saveRole(Journal $journal, RoleManagement $roles): void
    {
        $administrator = $this->administrator();
        abort_if($this->editingId === null, 409);
        $this->validate([
            'form.name' => ['required', 'string', 'max:60'],
            'form.description' => ['nullable', 'string', 'max:500'],
            'rights' => ['array'],
            'rights.*' => [Rule::in(Abilities::ALL)],
        ]);
        $role = $this->editingId === 0 ? new Role : Role::query()->findOrFail($this->editingId);
        $name = trim((string) $this->form['name']);

        // An unchanged name stays, even where an older role shares it.
        if ($role->key === null && (! $role->exists || $name !== $role->name) && $roles->nameTaken($name, $role)) {
            throw ValidationException::withMessages(['form.name' => __('validation.unique', ['attribute' => __('account::roles.name')])]);
        }

        $this->confirmPassword($administrator, $this->password, 'password', 'role_saved');
        $abilities = array_values(array_unique($this->rights));

        // The full role stays full, and nobody hands out what they do not hold.
        abort_if($role->key === 'administrator', 403);
        abort_unless($roles->mayGrant($administrator, array_merge($abilities, $role->abilities ?? [])), 403);
        abort_if($role->exists && $this->holds($administrator, (int) $role->id), 403);

        DB::transaction(function () use ($journal, $administrator, $role, $name, $abilities): void {
            $before = $role->exists ? ['name' => $role->name, 'abilities' => $role->abilities] : null;
            $role->fill([
                // A built-in role keeps its translated name.
                'name' => $role->key === null ? $name : $role->name,
                'description' => trim((string) ($this->form['description'] ?? '')) ?: null,
                'abilities' => $abilities,
            ])->save();
            $journal->record($administrator, 'role_saved', $role, $before, ['name' => $role->name, 'abilities' => $abilities]);
        });

        $this->editingId = null;
        $this->notifyRecorded('role_saved');
    }

    public function removeRole(mixed $id, Journal $journal): void
    {
        $administrator = $this->administrator();
        $role = Role::query()->findOrFail($this->recordId($id));
        $this->confirmPassword($administrator, $this->password, 'password', 'role_removed');
        abort_if($role->key !== null || ! app(RoleManagement::class)->mayGrant($administrator, $role->abilities), 403);

        DB::transaction(function () use ($journal, $administrator, $role): void {
            $holders = RoleAssignment::query()->where('role_id', $role->id)->pluck('user_id');
            RoleAssignment::query()->where('role_id', $role->id)->delete();
            $journal->record($administrator, 'role_removed', $role, ['abilities' => $role->abilities]);
            $role->delete();
            $holders->each(fn (int $user) => $this->markStaff($user));
        });

        $this->editingId = null;
        $this->notifyRecorded('role_removed');
    }

    public function assignRole(Journal $journal, RoleManagement $roles): void
    {
        $administrator = $this->administrator();
        $this->validate([
            'assign.email' => ['required', 'email', 'max:255'],
            'assign.role' => ['required', 'integer', 'exists:admin_roles,id'],
            'assign.expires' => ['nullable', 'date_format:Y-m-d', 'after:'.today()->toDateString()],
        ]);
        $this->confirmPassword($administrator, $this->password, 'password', 'role_assigned');
        $user = User::query()->whereRaw('lower(email) = ?', [mb_strtolower(trim((string) $this->assign['email']))])->first()
            ?? throw ValidationException::withMessages(['assign.email' => __('account::roles.no_account')]);
        $role = Role::query()->findOrFail((int) $this->assign['role']);
        abort_if($user->is($administrator), 403);
        abort_unless($roles->mayGrant($administrator, $role->abilities), 403);
        $expires = trim((string) ($this->assign['expires'] ?? ''));

        // Its end is changed beside the name: assigning again would write over it unseen.
        if (RoleAssignment::query()->where('role_id', $role->id)->where('user_id', $user->getKey())->exists()) {
            throw ValidationException::withMessages(['assign.email' => __('account::roles.already_held')]);
        }

        if ($expires !== '' && $role->key === 'administrator' && $roles->lastFullAdministrator((int) $role->id, (int) $user->getKey())) {
            throw ValidationException::withMessages(['assign.expires' => __('account::roles.last_administrator')]);
        }

        DB::transaction(function () use ($journal, $administrator, $user, $role, $expires): void {
            RoleAssignment::query()->create([
                'role_id' => $role->id,
                'user_id' => $user->getKey(),
                'assigned_by' => $administrator->getKey(),
                'expires_at' => $expires === '' ? null : Carbon::parse($expires, ViewerZone::of($administrator))->endOfDay()->utc(),
            ]);
            $this->markStaff((int) $user->getKey());
            $journal->record($administrator, 'role_assigned', $user, null, ['role' => $role->name, 'until' => $expires ?: null]);
        });

        $this->assign = [];
        $this->notifyRecorded('role_assigned');
    }

    public function changeEnd(mixed $id, RoleManagement $roles): void
    {
        $administrator = $this->administrator();
        $held = RoleAssignment::query()->with('role')->findOrFail($this->recordId($id));
        abort_unless($roles->mayChangeEnd($administrator, $held), 403);
        $this->heldId = $held->id;
        $this->heldUntil = $roles->endDay($administrator, $held);
        $this->resetValidation();
    }

    public function cancelEnd(): void
    {
        $this->administrator();
        $this->reset('heldId', 'heldUntil');
        $this->resetValidation();
    }

    public function saveEnd(RoleManagement $roles): void
    {
        $administrator = $this->administrator();
        abort_if($this->heldId === null, 409);
        $held = RoleAssignment::query()->with('role')->findOrFail($this->heldId);
        $this->validate(['heldUntil' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.today(ViewerZone::of($administrator))->toDateString()]]);
        $this->confirmPassword($administrator, $this->password, 'password', 'role_assigned');
        $roles->changeEnd($administrator, $held, $this->heldUntil, 'heldUntil');
        $this->reset('heldId', 'heldUntil');
        $this->notifyRecorded('role_assigned');
    }

    public function revoke(mixed $id, Journal $journal, RoleManagement $roles): void
    {
        $administrator = $this->administrator();
        $held = RoleAssignment::query()->with('role')->findOrFail($this->recordId($id));
        $this->confirmPassword($administrator, $this->password, 'password', 'role_revoked');
        $role = $held->role;
        abort_if($held->user_id === (int) $administrator->getKey() || ! $roles->mayGrant($administrator, $role->abilities ?? []), 403);

        // Without an administrator in the environment file, the last full one stays.
        if ($role?->key === 'administrator' && $roles->lastFullAdministrator($held->role_id, $held->user_id)) {
            throw ValidationException::withMessages(['password' => __('account::roles.last_administrator')]);
        }

        DB::transaction(function () use ($journal, $administrator, $held, $role): void {
            $user = User::query()->find($held->user_id);
            $held->delete();
            $this->markStaff($held->user_id);
            $journal->record($administrator, 'role_revoked', $user, ['role' => $role?->name]);
        });
        $this->notifyRecorded('role_revoked');
    }

    protected function ability(): string
    {
        return 'roles.manage';
    }

    protected function listKey(): string
    {
        return 'roles';
    }

    protected function filterFields(): array
    {
        return ['kind' => $this->selectFilter(__('account::lists.kind'), ['built_in' => __('account::reasons_admin.built_in'), 'custom' => __('account::extras.custom')])];
    }

    protected function columns(): array
    {
        return ['description' => __('account::roles.description'), 'rights' => __('account::roles.rights'), 'members' => __('account::groups.columns.members')];
    }

    protected function bulkActions(): array
    {
        return ['remove' => ['label' => __('account::roles.remove'), 'icon' => 'trash', 'danger' => true]];
    }

    /**
     * Built-in roles, and those with rights the viewer does not hold, stay.
     *
     * @param  list<int|string>  $ids
     */
    protected function bulkRemove(array $ids): void
    {
        $administrator = $this->administrator();
        $this->confirmPassword($administrator, $this->password, 'password', 'role_removed');

        foreach (Role::query()->whereNull('key')->whereKey($ids)->get() as $role) {
            if (app(RoleManagement::class)->mayGrant($administrator, $role->abilities)) {
                $this->removeRole($role->id, app(Journal::class));
            }
        }
    }

    /** @return Builder<Role> */
    protected function listQuery(): Builder
    {
        $needle = mb_strtolower($this->needle());
        $kind = $this->filterValue('kind');
        $query = Role::query()
            ->when($kind === 'built_in', static fn (Builder $all) => $all->whereNotNull('key'))
            ->when($kind === 'custom', static fn (Builder $all) => $all->whereNull('key'))
            // A built-in role is searched by its translated name.
            ->when($needle !== '', static fn (Builder $all) => $all->whereKey(Role::query()->get()
                ->filter(static fn (Role $role): bool => str_contains(mb_strtolower($role->label().' '.$role->description), $needle))->modelKeys()));

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    protected function sorts(): array
    {
        return ['oldest' => __('account::lists.sorts.oldest'), 'newest' => __('account::lists.sorts.newest')];
    }

    /** @param Collection<int, Role> $records */
    protected function listRows(Collection $records): array
    {
        $administrator = $this->administrator();
        $zone = ViewerZone::of($administrator);
        $date = ViewerZone::dates($zone, 'LL');
        $held = RoleAssignment::query()->whereIn('role_id', $records->modelKeys())->latest('id')->get();
        $people = $held->pluck('user_id')->merge($held->pluck('assigned_by'));
        $accounts = Avatars::accounts($people);
        $refs = Refs::for($administrator);
        $refs->prime('role', $records->modelKeys());
        $refs->prime('user', $people);
        $roles = app(RoleManagement::class);

        return $records->map(function (Role $role) use ($administrator, $held, $accounts, $refs, $date, $roles): array {
            $mayGrant = $roles->mayGrant($administrator, $role->abilities);
            $members = $held->where('role_id', $role->id)->map(static fn (RoleAssignment $one): array => [
                'ref' => $refs->one('user', $one->user_id),
                'assigner' => $refs->one('user', $one->assigned_by),
                'id' => $one->id,
                'name' => Person::name($accounts->get($one->user_id)),
                'by' => Person::name($accounts->get((int) $one->assigned_by)),
                'at' => $date($one->created_at),
                'until' => $date($one->expires_at),
                'expired' => $one->expires_at?->isPast() ?? false,
                'changeable' => $mayGrant && $one->user_id !== (int) $administrator->getKey(),
            ])->values()->all();
            $actions = [];

            if ($role->key !== 'administrator') {
                $actions[] = ['label' => __('account::roles.edit'), 'icon' => 'edit', 'click' => "edit({$role->id})"];
            }

            if ($role->key === null) {
                $actions[] = ['label' => __('account::roles.remove'), 'icon' => 'trash', 'click' => "removeRole({$role->id})", 'danger' => true, 'confirm' => __('account::roles.remove').'?'];
            }

            return [
                'id' => $role->id,
                'title' => $role->label(),
                'url' => Refs::url('role', $role->id),
                'icon' => 'shield',
                'badges' => [],
                'cells' => [
                    'description' => $role->description,
                    'rights' => implode(' · ', array_map(static fn (string $ability): string => __('account::roles.abilities.'.$ability), $role->abilities)),
                    'members' => count($members),
                ],
                'actions' => $actions,
                'detail' => $members === [] ? null : 'app::admin.role-members',
                'members' => $members,
            ];
        })->all();
    }

    public function render(): View
    {
        $this->administrator();
        $held = $this->heldId === null ? null : RoleAssignment::query()->with('role')->find($this->heldId);

        return $this->listView([
            'before' => 'app::admin.roles',
            'editingCustom' => $this->editingId === 0 || Role::query()->whereKey($this->editingId)->value('key') === null,
            'choices' => Role::query()->orderBy('id')->get()->mapWithKeys(static fn (Role $role): array => [$role->id => $role->label()])->all(),
            'abilities' => collect(Abilities::ALL)->mapWithKeys(static fn (string $ability): array => [$ability => __('account::roles.abilities.'.$ability)])->all(),
            // Revoked meanwhile: there is no end left to change.
            'ending' => $held === null ? null : ['id' => $held->id, 'title' => implode(' · ', array_filter([
                __('account::lists.change_end'), $held->role?->label(), Person::name(User::query()->find($held->user_id)),
            ]))],
        ]);
    }

    private function holds(User $administrator, int $role): bool
    {
        return ! $administrator->isAdministrator() && RoleAssignment::query()->where('role_id', $role)->where('user_id', $administrator->getKey())->exists();
    }

    /** The flag spares accounts without a role any look at the roles. */
    private function markStaff(int $user): void
    {
        User::query()->whereKey($user)->toBase()->update(['is_staff' => RoleAssignment::query()->where('user_id', $user)->exists()]);
    }
}
