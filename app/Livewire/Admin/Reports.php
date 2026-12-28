<?php

namespace App\Livewire\Admin;

use App\Admin\Avatars;
use App\Admin\Editing;
use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Models\User;
use App\Moderation\Journal;
use App\Moderation\Reasons;
use App\Moderation\RecipientLocale;
use App\Moderation\Report;
use App\Moderation\ReportNotice;
use App\Moderation\Restriction;
use App\Moderation\Template;
use App\Moderation\ViewerZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Support\Like;

/** The queue of reports. Only what a reporter attached is shown of any message. */
class Reports extends Component
{
    /** @use ListsRecords<Model> */
    use AuthorizesAdministrator, ListsRecords;

    private const array SORTS = ['priority', 'due', 'newest', 'oldest'];

    /** The report whose card is open. */
    #[Locked]
    public ?int $openId = null;

    /** @var array<mixed> */
    #[FlatInput]
    public array $form = [];

    /** A link from the search opens a report at once. */
    public function mount(): void
    {
        $id = filter_var(request()->query('open'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id !== false && Report::query()->whereKey($id)->exists()) {
            $this->show($id);
        }
    }

    public function show(mixed $id): void
    {
        $this->administrator();
        $report = Report::query()->findOrFail($this->recordId($id));
        $this->openId = $report->id;
        $this->form = [
            'status' => $report->status, 'priority' => $report->priority, 'assignee' => (string) $report->assignee_id,
            'due' => (string) $report->due_at?->toDateString(), 'note' => (string) $report->note, 'decision' => (string) $report->decision,
            'answer_reporter' => '', 'answer_reported' => '', 'unfounded' => $report->unfounded,
        ];
        $this->resetValidation();
    }

    public function back(): void
    {
        $this->administrator();
        $this->openId = null;
    }

    public function take(mixed $id): void
    {
        $administrator = $this->administrator('reports.handle');
        $this->assign($administrator, Report::query()->findOrFail($this->recordId($id)));
    }

    /** @param array<int, string> $ids */
    public function bulkTake(array $ids): void
    {
        $administrator = $this->administrator('reports.handle');
        Report::query()->scopes(['waiting'])->whereKey($ids)->get()->each(fn (Report $report) => $this->assign($administrator, $report));
    }

    public function save(Journal $journal): void
    {
        $administrator = $this->administrator('reports.handle');
        $report = Report::query()->findOrFail((int) $this->openId);
        $this->validate([
            'form.status' => ['required', Rule::in(Report::STATUSES)],
            'form.priority' => ['required', 'integer', 'between:1,3'],
            'form.assignee' => ['nullable', Rule::in(array_map(strval(...), array_keys($this->moderators())))],
            'form.due' => ['nullable', 'date_format:Y-m-d'],
            'form.note' => ['nullable', 'string', 'max:5000'],
            'form.decision' => [Rule::requiredIf(in_array($this->form['status'] ?? '', ['resolved', 'rejected'], true)), 'nullable', 'string', 'max:2000'],
            'form.answer_reporter' => ['nullable', 'string', 'max:2000'],
            'form.answer_reported' => ['nullable', 'string', 'max:2000'],
            'form.unfounded' => ['boolean'],
        ]);
        $text = fn (string $field): ?string => trim((string) ($this->form[$field] ?? '')) ?: null;
        $status = (string) $this->form['status'];
        $closed = in_array($status, ['resolved', 'rejected'], true);
        $answers = ['reporter' => $text('answer_reporter'), 'reported' => $text('answer_reported')];

        DB::transaction(function () use ($journal, $administrator, $report, $status, $closed, $text, $answers): void {
            $before = $report->status;
            $report->update([
                'status' => $status, 'priority' => (int) $this->form['priority'], 'assignee_id' => $text('assignee'), 'due_at' => $text('due'),
                'note' => $text('note'), 'decision' => $text('decision'),
                'unfounded' => $status === 'rejected' && filter_var($this->form['unfounded'] ?? false, FILTER_VALIDATE_BOOL),
                'handled_by' => $closed ? $administrator->getKey() : null, 'handled_at' => $closed ? now() : null,
            ] + array_filter(['answer_reporter' => $answers['reporter'], 'answer_reported' => $answers['reported']]));
            $journal->record($administrator, 'report_'.($closed ? $status : 'updated'), $report, ['status' => $before], ['status' => $status]);
        });

        foreach (['reporter' => $report->reporter_id, 'reported' => $report->reported_user_id] as $side => $id) {
            $account = $answers[$side] === null || $id === null ? null : User::query()->find($id);

            if ($account !== null) {
                rescue(fn () => $account->notify((new ReportNotice($report->id, $status, (string) $answers[$side]))->locale(RecipientLocale::of($account))));
            }
        }

        $this->show($report->id);
        session()->flash('report-saved', true);
    }

    /** Fills the decision and the answers with a saved template. */
    public function useTemplate(mixed $id): void
    {
        $this->administrator('reports.handle');
        $report = Report::query()->findOrFail((int) $this->openId);
        $template = Template::query()->scopes(['ofKind' => ['report']])->findOrFail($this->recordId($id));
        $reporter = User::query()->find($report->reporter_id);
        $this->form['decision'] = $template->text((string) app()->getLocale());
        $this->form['answer_reporter'] = $template->text($reporter ? RecipientLocale::of($reporter) : app()->getLocale());
    }

    protected function ability(): string
    {
        return 'reports.view';
    }

    protected function listKey(): string
    {
        return 'reports';
    }

    protected function sorts(): array
    {
        return collect(self::SORTS)->mapWithKeys(static fn (string $sort): array => [$sort => __('account::reports.sorts.'.$sort)])->all();
    }

    protected function filterFields(): array
    {
        $select = static fn (string $label, array $options): array => ['label' => $label, 'type' => 'select', 'options' => $options];

        return [
            'status' => $select(__('account::users.status'), ['waiting' => __('account::reports.waiting')] + $this->translated('statuses', Report::STATUSES)),
            'type' => $select(__('account::lists.kind'), $this->translated('targets', Report::TARGETS)),
            'priority' => $select(__('account::reports.priority'), $this->translated('priorities', ['3', '2', '1'])),
            'assignee' => $select(__('account::reports.assignee'), ['mine' => __('account::reports.mine'), 'nobody' => __('account::reports.nobody')]),
            'due' => $select(__('account::reports.due'), ['overdue' => __('account::reports.overdue')]),
            ...$this->dateFilters(),
        ];
    }

    protected function columns(): array
    {
        return $this->translated('columns', ['reporter', 'reason', 'priority', 'status', 'assignee', 'created', 'due']);
    }

    protected function bulkActions(): array
    {
        return $this->administrator()->canAdminister('reports.handle') ? ['take' => ['label' => __('account::reports.take'), 'icon' => 'user']] : [];
    }

    /** @return Builder<covariant Model> */
    protected function listQuery(): Builder
    {
        $value = fn (string $name): string => $this->filterValue($name);
        $needle = $this->needle();
        $query = Report::query()
            ->when($value('status') === 'waiting', static fn (Builder $reports) => $reports->scopes(['waiting']))
            ->when(in_array($value('status'), Report::STATUSES, true), static fn (Builder $reports) => $reports->scopes(['withStatus' => [$value('status')]]))
            ->when($value('type') !== '', static fn (Builder $reports) => $reports->where('target_type', $value('type')))
            ->when($value('priority') !== '', static fn (Builder $reports) => $reports->where('priority', (int) $value('priority')))
            ->when($value('assignee') === 'mine', fn (Builder $reports) => $reports->where('assignee_id', auth()->id()))
            ->when($value('assignee') === 'nobody', static fn (Builder $reports) => $reports->whereNull('assignee_id'))
            ->when($value('due') === 'overdue', static fn (Builder $reports) => $reports->scopes(['waiting'])->where('due_at', '<', now()))
            ->when(ctype_digit($needle), static fn (Builder $reports) => $reports->whereKey((int) $needle))
            ->when($needle !== '' && ! ctype_digit($needle), static fn (Builder $reports) => $reports->whereIn('reported_user_id', User::query()->where(static fn (Builder $name) => Like::orWhereContains($name, 'name', $needle))->select('id')));
        $this->betweenFilterDates($query);

        match ($this->sorting()) {
            'due' => $query->orderByRaw('due_at is null')->orderBy('due_at')->orderBy('id'),
            'newest' => $query->latest('id'),
            'oldest' => $query->oldest('id'),
            default => $query->orderByRaw("status in ('resolved', 'rejected')")->orderByDesc('priority')->orderBy('id'),
        };

        return $query;
    }

    /** @param Collection<int, Model> $records */
    protected function listRows(Collection $records): array
    {
        $accounts = Avatars::accounts($records->pluck('reporter_id')->merge($records->pluck('reported_user_id'))->merge($records->pluck('assignee_id')));
        $groups = Wirechat::groupModelClass()::query()->with('cover')->whereKey($records->pluck('reported_group_id')->filter()->unique()->all())->get()->keyBy('id');
        $zone = ViewerZone::of($this->administrator());
        $date = static fn (?Carbon $at): ?string => $at?->copy()->setTimezone($zone)->isoFormat('LLL');
        $canHandle = $this->administrator()->canAdminister('reports.handle');

        $refs = Refs::for($this->administrator());

        $refs->prime('user', $records->pluck('reported_user_id')->merge($records->pluck('reporter_id'))->merge($records->pluck('assignee_id')));
        $refs->prime('group', $records->pluck('reported_group_id'));

        return $records->map(function (Model $record) use ($accounts, $groups, $date, $canHandle, $refs): array {
            abort_unless($record instanceof Report, 404);
            $reported = $accounts->get((int) $record->reported_user_id);
            $group = $groups->get((int) $record->reported_group_id);
            $overdue = in_array($record->status, ['new', 'working'], true) && $record->due_at?->isPast();
            $actions = [['label' => __('account::usercard.open'), 'icon' => 'open', 'click' => "show({$record->id})"]];

            if ($canHandle && $record->assignee_id === null) {
                $actions[] = ['label' => __('account::reports.take'), 'icon' => 'user', 'click' => "take({$record->id})"];
            }

            return [
                'id' => $record->id,
                'title' => __('account::reports.number', ['number' => $record->id]).' · '.__('account::reports.targets.'.$record->target_type).': '
                    .($record->target_type === 'group' ? ($group->name ?? '—') : ($reported->name ?? '—')),
                'subtitle' => Reasons::label($record->reason_code),
                'url' => Refs::url('report', $record->id),
                'links' => array_values(array_filter([
                    $refs->one('user', $record->reported_user_id),
                    $refs->one('group', $record->reported_group_id),
                    $refs->one('user', $record->reporter_id),
                    $refs->one('user', $record->assignee_id),
                    Reasons::has($record->reason_code) ? $refs->one('reason', $record->reason_code) : null,
                ])),
                'avatar' => $record->target_type === 'group' ? Avatars::group($group) : Avatars::user($reported),
                'badges' => array_values(array_filter([
                    $record->priority === 3 ? ['label' => __('account::reports.priorities.3'), 'icon' => 'warning', 'tone' => 'danger'] : null,
                    $overdue ? ['label' => __('account::reports.overdue'), 'icon' => 'clock', 'tone' => 'warning'] : null,
                ])),
                'cells' => [
                    'reporter' => $accounts->get($record->reporter_id)?->name,
                    'reason' => Reasons::label($record->reason_code),
                    'priority' => __('account::reports.priorities.'.$record->priority),
                    'status' => __('account::reports.statuses.'.$record->status),
                    'assignee' => $accounts->get((int) $record->assignee_id)?->name,
                    'created' => $date($record->created_at),
                    'due' => $date($record->due_at),
                ],
                'actions' => $actions,
            ];
        })->all();
    }

    public function render(): View
    {
        $report = $this->openId === null ? null : Report::query()->find($this->openId);

        if ($report === null) {
            $this->openId = null;

            return $this->listView();
        }

        $zone = ViewerZone::of($this->administrator());
        $date = static fn (mixed $at): ?string => $at === null ? null : Carbon::parse($at, 'UTC')->setTimezone($zone)->isoFormat('LLL');
        $similar = Report::query()->whereKeyNot($report->id)->where(static function (Builder $same) use ($report): void {
            $same->where(static fn (Builder $target) => $target->where('target_type', $report->target_type)->where('target_id', $report->target_id));

            if ($report->reported_user_id !== null) {
                $same->orWhere('reported_user_id', $report->reported_user_id);
            }
        })->latest('id')->limit(20)->get();
        $subjects = array_filter(['user' => $report->reported_user_id, 'group' => $report->reported_group_id]);
        $history = $subjects === [] ? collect() : Restriction::query()->where(static function (Builder $any) use ($subjects): void {
            foreach ($subjects as $type => $id) {
                $any->orWhere(static fn (Builder $one) => $one->where('subject_type', $type)->where('subject_id', $id));
            }
        })->latest('id')->limit(20)->get();

        $refs = Refs::for($this->administrator());
        $refs->prime('user', [$report->assignee_id, $report->handled_by, $report->reporter_id, $report->reported_user_id]);
        $refs->prime('case', $history->pluck('id'));

        return view('app::admin.report', [
            'people' => array_filter([
                __('account::reports.assignee') => $refs->one('user', $report->assignee_id),
                __('account::reports.handled') => $refs->one('user', $report->handled_by),
                __('account::restrictions.reason') => Reasons::has($report->reason_code) ? $refs->one('reason', $report->reason_code) : null,
            ]),
            'report' => $report,
            'canHandle' => $this->administrator()->canAdminister('reports.handle'),
            'busy' => Editing::open('report:'.$report->id, $this->administrator()),
            'templates' => Template::options('report'),
            'reason' => Reasons::label($report->reason_code),
            'created' => $date($report->created_at),
            'reporter' => ['ref' => $refs->one('user', $report->reporter_id)],
            'reported' => ['ref' => $refs->one('user', $report->reported_user_id)],
            'outcome' => array_filter([
                __('account::users.status') => __('account::reports.statuses.'.$report->status),
                __('account::reports.priority') => __('account::reports.priorities.'.$report->priority),
                __('account::reports.due') => $date($report->due_at),
                __('account::reports.decision') => $report->decision,
                __('account::reports.note') => $report->note,
                __('account::reports.answer_reporter') => $report->answer_reporter,
                __('account::reports.answer_reported') => $report->answer_reported,
                __('account::reports.handled').' ('.__('account::records.fields.time').')' => $date($report->handled_at),
            ], filled(...)),
            'unfoundedCount' => Report::query()->where('reporter_id', $report->reporter_id)->scopes(['unfounded'])->count(),
            'similar' => $similar->map(static fn (Report $other): array => ['id' => $other->id, 'reason' => Reasons::label($other->reason_code), 'status' => $other->status, 'at' => $date($other->created_at)])->all(),
            'history' => $history->map(static fn (Restriction $case): array => ['ref' => $refs->one('case', $case->id), 'type' => $case->type, 'reason' => Reasons::label($case->reason_code), 'at' => $date($case->created_at)])->all(),
            'moderators' => $this->moderators(),
            'statuses' => Report::STATUSES,
        ]);
    }

    /** @return array<int, string> the staff who may handle reports */
    private function moderators(): array
    {
        return User::query()->where('is_staff', true)->orWhereIn(DB::raw('lower(email)'), array_map(mb_strtolower(...), (array) config('admin.emails')))
            ->orderBy('name')->get()->filter(static fn (User $user): bool => $user->canAdminister('reports.handle'))->pluck('name', 'id')->all();
    }

    private function assign(User $administrator, Report $report): void
    {
        DB::transaction(static function () use ($administrator, $report): void {
            $report->update(['assignee_id' => $administrator->getKey(), 'status' => $report->status === 'new' ? 'working' : $report->status]);
            app(Journal::class)->record($administrator, 'report_taken', $report);
        });
    }

    /**
     * @param  list<string>  $values
     * @return array<string, string>
     */
    private function translated(string $group, array $values): array
    {
        return collect($values)->mapWithKeys(static fn (string $value): array => [$value => __('account::reports.'.$group.'.'.$value)])->all();
    }
}
