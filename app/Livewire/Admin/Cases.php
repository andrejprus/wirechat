<?php

namespace App\Livewire\Admin;

use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Moderation\Restriction;
use App\Moderation\ViewerZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Livewire\Component;

/** Every restriction case, of accounts and of groups. */
class Cases extends Component
{
    use AuthorizesAdministrator;

    /** @use ListsRecords<Model> */
    use ListsRecords;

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
            'type' => ['label' => __('account::lists.kind'), 'type' => 'select', 'options' => collect(Restriction::TYPES)->merge(Restriction::GROUP_TYPES)->unique()
                ->mapWithKeys(static fn (string $type): array => [$type => __('account::restrictions.types.'.$type)])->all()],
            'state' => ['label' => __('account::users.status'), 'type' => 'select', 'options' => ['active' => __('account::restrictions.states.active')]],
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
            ->when(ctype_digit($this->needle()), fn (Builder $cases) => $cases->whereKey((int) $this->needle()));

        // A group's case is only for whoever may see groups.
        if (! $this->administrator()->canAdminister('groups.view')) {
            $query->where('subject_type', 'user');
        }

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, Model> $records */
    protected function listRows(Collection $records): array
    {
        $refs = Refs::for($this->administrator());
        $zone = ViewerZone::of($this->administrator());
        $users = $refs->many('user', $records->where('subject_type', 'user')->pluck('subject_id')->merge($records->pluck('created_by')));
        $groups = $refs->many('group', $records->where('subject_type', 'group')->pluck('subject_id'));
        $time = static fn (mixed $at): ?string => $at === null ? null : Carbon::parse($at)->setTimezone($zone)->isoFormat('LLL');

        return $records->map(function (Model $record) use ($refs, $users, $groups, $time): array {
            abort_unless($record instanceof Restriction, 404);
            $subject = ($record->subject_type === 'user' ? $users : $groups)[$record->subject_id];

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

        return $this->listView();
    }
}
