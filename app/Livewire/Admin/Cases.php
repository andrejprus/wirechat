<?php

namespace App\Livewire\Admin;

use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ConfirmsPassword;
use App\Livewire\Admin\Concerns\HoldsPassword;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Models\User;
use App\Moderation\Restriction;
use App\Moderation\Restrictions;
use App\Moderation\SubjectType;
use App\Moderation\ViewerZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/** Every restriction case, of accounts and of groups. */
class Cases extends Component
{
    use AuthorizesAdministrator, ConfirmsPassword, HoldsPassword;

    /** @use ListsRecords<Model> */
    use ListsRecords;

    #[FlatInput]
    public string $liftReason = '';

    protected function bulkActions(): array
    {
        $administrator = $this->administrator();

        return $administrator->canAdminister('users.restrict') || $administrator->canAdminister('groups.manage')
            ? ['lift' => ['label' => __('account::restrictions.lift'), 'icon' => 'unlock']] : [];
    }

    /**
     * Each case is lifted as from its card, with the right its subject needs.
     *
     * @param  list<int|string>  $ids
     */
    protected function bulkLift(array $ids): void
    {
        $administrator = $this->administrator();
        $this->validate(['liftReason' => ['required', 'string', 'max:500'], 'password' => ['required', 'string']]);
        $this->confirmPassword($administrator, $this->password, 'password', 'user_unblocked');

        foreach (Restriction::query()->scopes(['unfinished'])->whereKey($ids)->get() as $case) {
            $group = $case->isOf(SubjectType::Group);
            $subject = $group ? Wirechat::groupModelClass()::query()->find($case->subject_id) : User::query()->find($case->subject_id);

            if ($subject !== null && $administrator->canAdminister($group ? 'groups.manage' : 'users.restrict')
                && ($group || Gate::forUser($administrator)->allows('restrict', $subject))) {
                app(Restrictions::class)->lift($administrator, $subject, $case->id, trim($this->liftReason));
            }
        }

        $this->reset('liftReason');
    }

    protected function ability(): string
    {
        return 'users.view';
    }

    protected function listKey(): string
    {
        return 'cases';
    }

    protected function filterFields(): array
    {
        return [
            'type' => $this->selectFilter(__('account::lists.kind'), $this->translated('account::restrictions.types', collect(Restriction::TYPES)->merge(Restriction::GROUP_TYPES)->unique())),
            'state' => $this->selectFilter(__('account::users.status'), ['active' => __('account::restrictions.states.active')]),
            ...$this->dateFilters(),
        ];
    }

    protected function columns(): array
    {
        return ['type' => __('account::records.fields.type'), 'state' => __('account::records.fields.state'), 'starts' => __('account::records.fields.starts'), 'ends' => __('account::records.fields.ends')];
    }

    protected function listQuery(): Builder
    {
        $query = $this->betweenFilterDates(Restriction::query())
            ->when($this->filterValue('type') !== '', fn (Builder $cases) => $cases->scopes(['ofType' => [$this->filterValue('type')]]))
            ->when($this->filterValue('state') === 'active', static fn (Builder $cases) => $cases->scopes(['active']))
            // Cases are found by number only: anything else typed finds none, not all of them.
            ->when($this->needle() !== '', fn (Builder $cases) => $cases->whereKey(ctype_digit($this->needle()) ? (int) $this->needle() : 0));

        // A group's case is only for whoever may see groups.
        if (! $this->administrator()->canAdminister('groups.view')) {
            $query->scopes(['ofSubjectType' => [SubjectType::User]]);
        }

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, Model> $records */
    protected function listRows(Collection $records): array
    {
        $refs = Refs::for($this->administrator());
        $zone = ViewerZone::of($this->administrator());
        $users = $refs->many('user', $records->where('subject_type', SubjectType::User->value)->pluck('subject_id')->merge($records->pluck('created_by')));
        $groups = $refs->many('group', $records->where('subject_type', SubjectType::Group->value)->pluck('subject_id'));
        $refs->prime('report', $records->pluck('report_id'));
        $time = ViewerZone::dates($zone);

        return $records->map(function (Model $record) use ($refs, $users, $groups, $time): array {
            abort_unless($record instanceof Restriction, 404);
            $subject = ($record->isOf(SubjectType::User) ? $users : $groups)[$record->subject_id];

            return [
                'id' => $record->id,
                'title' => __('account::restrictions.case', ['number' => $record->id]),
                'url' => Refs::url('case', $record->id),
                'subtitle' => $record->reason(),
                'icon' => 'ban',
                'links' => array_values(array_filter([$subject, $users[$record->created_by] ?? null, $record->report_id ? $refs->one('report', $record->report_id) : null])),
                'cells' => [
                    'type' => __('account::restrictions.types.'.$record->type),
                    'state' => __('account::restrictions.states.'.$record->state()),
                    'starts' => $time($record->starts_at),
                    'ends' => $time($record->ends_at),
                ],
            ];
        })->all();
    }

    public function render(): View
    {
        $this->administrator();

        return $this->listView(['before' => $this->selected === [] ? null : 'app::admin.case-bulk']);
    }
}
