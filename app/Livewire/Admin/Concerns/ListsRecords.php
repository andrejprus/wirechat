<?php

namespace App\Livewire\Admin\Concerns;

use App\Admin\Icons;
use App\Admin\SavedView;
use App\Moderation\RecipientLocale;
use App\Services\Admin\SavedViews;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/**
 * What every list of the administration has: search, filters, sorting, columns,
 * page size, saved views and optional bulk actions. Drawn by app::admin.list.
 *
 * A row is: id, title, avatar (see Avatars) or icon, subtitle, badges
 * [label, icon, tone], cells [column => text] and actions [label, icon, click,
 * href, danger].
 *
 * @template TRecord of Model
 */
trait ListsRecords
{
    use NotifiesAdmin;
    use PagesResults;

    public const array PAGE_SIZES = [20, 50, 100, 150, 200, 250, 300, 350, 400, 450, 500];

    /** How many chosen records one bulk action takes; the others stay chosen. */
    private const int BULK_LIMIT = 500;

    /** list => the kind of record its rows are, for the side card */
    private const array KINDS_OF_LISTS = ['users' => 'user', 'groups' => 'group', 'reports' => 'report', 'cases' => 'case', 'appeals' => 'appeal',
        'journal' => 'entry', 'sign-ins' => 'signin', 'bin' => 'removal', 'requests' => 'request', 'approvals' => 'approval', 'announcements' => 'announcement',
        'roles' => 'role', 'reasons' => 'reason', 'conversations' => 'conversation', 'files' => 'file', 'group-invites' => 'invite', 'group-requests' => 'join'];

    #[FlatInput]
    public string $sort = '';

    #[FlatInput]
    public int $perPage = 20;

    /** @var array<mixed> filter name => chosen value */
    #[FlatInput]
    public array $filters = [];

    /** @var array<mixed> the columns not to show */
    #[FlatInput]
    public array $hidden = [];

    /** @var array<mixed> */
    #[FlatInput]
    public array $selected = [];

    #[FlatInput]
    public string $viewName = '';

    /** The saved filter being edited; its name is in viewName. */
    #[Locked]
    public ?int $editingViewId = null;

    /** @var array<string, array<string, array{label: string, type: string, options?: array<int|string, string>}>> list => its filters, for this request */
    private array $builtFields = [];

    abstract protected function listKey(): string;

    /** The record a link from another administration page asks to open. */
    private function requestedId(): ?int
    {
        $id = filter_var(request()->query('open'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : $id;
    }

    /**
     * The records the search and the filters show, in the chosen order.
     *
     * @return Builder<covariant TRecord>
     */
    abstract protected function listQuery(): Builder;

    /**
     * @param  Collection<int, TRecord>  $records
     * @return list<array<string, mixed>>
     */
    abstract protected function listRows(Collection $records): array;

    /** @return array<string, string> value => label; the first is the default */
    protected function sorts(): array
    {
        return ['newest' => __('account::lists.sorts.newest'), 'oldest' => __('account::lists.sorts.oldest')];
    }

    /** @return array<string, array{label: string, type: string, options?: array<int|string, string>}> */
    protected function filterFields(): array
    {
        return [];
    }

    /**
     * The filters, built once a request: their options are read from the database.
     *
     * @return array<string, array{label: string, type: string, options?: array<int|string, string>}>
     */
    protected function fields(): array
    {
        return $this->builtFields[$this->listKey()] ??= $this->filterFields();
    }

    /**
     * @param  array<int|string, string>  $options
     * @return array{label: string, type: string, options: array<int|string, string>}
     */
    protected function selectFilter(string $label, array $options): array
    {
        return ['label' => $label, 'type' => 'select', 'options' => $options];
    }

    /**
     * Values with their names, each found under the group of translations.
     *
     * @param  iterable<int|string>  $values
     * @return array<int|string, string>
     */
    protected function translated(string $group, iterable $values): array
    {
        $names = [];

        foreach ($values as $value) {
            $names[$value] = __($group.'.'.$value);
        }

        return $names;
    }

    /** @return array<string, string> column => label */
    protected function columns(): array
    {
        return [];
    }

    /** @return array<string, array{label: string, icon: string, danger?: bool}> action => button; runs "bulk{Action}" */
    protected function bulkActions(): array
    {
        return [];
    }

    /** A page that is only its list needs no render() of its own. */
    public function render(): View
    {
        $this->administrator();

        return $this->listView();
    }

    /** A link from another page arrives already narrowed: ?q=…&f[name]=value. */
    public function mountListsRecords(): void
    {
        $filters = request()->query('f');
        $search = request()->query('q');
        $this->filters = is_array($filters) ? array_filter($filters, is_string(...)) : $this->filters;
        $this->search = is_string($search) ? mb_substr($search, 0, 100) : $this->search;
    }

    public function updatedSort(): void
    {
        $this->page = 1;
    }

    public function updatedPerPage(): void
    {
        $this->page = 1;
    }

    public function updatedFilters(): void
    {
        $this->page = 1;
        $this->selected = [];
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
        $this->selected = [];
    }

    public function clearFilters(): void
    {
        $this->administrator();
        $this->reset('search', 'filters', 'selected');
        $this->page = 1;
    }

    public function selectPage(): void
    {
        $this->administrator();
        abort_if($this->bulkActions() === [], 403);
        $ids = $this->pageRecords($this->size())['rows']->modelKeys();
        $this->selected = array_values(array_unique(array_merge($this->selectedIds(), $ids)));
    }

    public function clearSelection(): void
    {
        $this->administrator();
        $this->selected = [];
    }

    /** Keeps what is chosen now: a new saved filter, or the one being edited. */
    public function saveView(): void
    {
        $this->keepView($this->editingViewId);
    }

    /** The edited filter stays as it was; what is chosen now is kept under another name. */
    public function saveViewAsNew(): void
    {
        $this->keepView(null);
    }

    public function applyView(mixed $id): void
    {
        $view = $this->views()->findOrFail($this->recordId($id));

        // Another filter is shown now: saving must not write it into the one that was edited.
        if ($view->id !== $this->editingViewId && $this->editingViewId !== null) {
            $this->forgetEditedView();
        }

        $this->showView($view);
    }

    /** Shows the saved filter and puts its name in the form, to be changed. */
    public function editView(mixed $id): void
    {
        $view = $this->views()->findOrFail($this->recordId($id));
        $this->showView($view);
        $this->viewName = $view->name;
        $this->editingViewId = $view->id;
        $this->resetValidation('viewName');
    }

    public function cancelView(): void
    {
        $this->administrator();
        $this->forgetEditedView();
    }

    public function deleteView(mixed $id): void
    {
        $id = $this->recordId($id);
        $this->views()->whereKey($id)->delete();

        if ($id === $this->editingViewId) {
            $this->forgetEditedView();
        }

        $this->notifyDone(__('account::usercard.done'), key: 'admin');
    }

    private function keepView(?int $id): void
    {
        $administrator = $this->administrator();
        $this->validate(['viewName' => ['required', 'string', 'max:60']]);
        $state = ['search' => $this->needle(), 'sort' => $this->sorting(), 'perPage' => $this->size(), 'filters' => $this->filters, 'hidden' => $this->hidden];
        $views = app(SavedViews::class);
        $id === null
            ? $views->create($administrator, $this->listKey(), $this->viewName, $state, 'viewName')
            : $views->update($administrator, $this->listKey(), $id, $this->viewName, $state, 'viewName');
        $this->forgetEditedView();
        $this->notifyDone(__('account::usercard.done'), key: 'admin');
    }

    private function showView(SavedView $view): void
    {
        $state = $view->state;
        $this->search = (string) ($state['search'] ?? '');
        $this->sort = (string) ($state['sort'] ?? '');
        $this->perPage = (int) ($state['perPage'] ?? 20);
        $this->filters = (array) ($state['filters'] ?? []);
        $this->hidden = (array) ($state['hidden'] ?? []);
        $this->selected = [];
        $this->page = 1;
    }

    private function forgetEditedView(): void
    {
        $this->reset('editingViewId', 'viewName');
        $this->resetValidation('viewName');
    }

    public function bulk(mixed $action): void
    {
        $this->administrator();
        abort_unless(is_string($action) && isset($this->bulkActions()[$action]), 422);
        $ids = $this->selectedIds();

        if ($ids !== []) {
            // Hundreds of records take longer than a request may by default; the web server waits this long.
            if (function_exists('set_time_limit')) {
                set_time_limit(300);
            }

            $label = $this->bulkActions()[$action]['label'];
            $rest = array_slice($ids, self::BULK_LIMIT);
            RecipientLocale::sendingLater(fn () => $this->{'bulk'.Str::studly($action)}(array_slice($ids, 0, self::BULK_LIMIT)));
            $this->selected = $rest;
            $this->notifyDone($label.': '.__('account::usercard.done').($rest === [] ? '' : ' · '.__('account::lists.selected', ['count' => count($rest)])), key: 'admin');
        }
    }

    /** A chosen filter value, or "" when none or not offered. */
    protected function filterValue(string $name): string
    {
        $field = $this->fields()[$name] ?? null;
        $value = $this->filters[$name] ?? '';

        if ($field === null || ! is_scalar($value)) {
            return '';
        }

        $value = trim((string) $value);

        return match ($field['type']) {
            'select' => array_key_exists($value, $field['options'] ?? []) ? $value : '',
            'date' => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $part) && checkdate((int) $part[2], (int) $part[3], (int) $part[1]) ? $value : '',
            'number' => ctype_digit($value) && strlen($value) <= 9 ? $value : '',
            default => mb_substr($value, 0, 100),
        };
    }

    /**
     * The "from" and "to" date filters on one column.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    protected function betweenFilterDates(Builder $query, string $column = 'created_at'): Builder
    {
        if (($from = $this->filterValue('from')) !== '') {
            $query->where($column, '>=', Carbon::parse($from)->startOfDay());
        }

        if (($to = $this->filterValue('to')) !== '') {
            $query->where($column, '<=', Carbon::parse($to)->endOfDay());
        }

        return $query;
    }

    /** @return array<string, array{label: string, type: string}> */
    protected function dateFilters(): array
    {
        return [
            'from' => ['label' => __('account::moderation.filters.from'), 'type' => 'date'],
            'to' => ['label' => __('account::moderation.filters.to'), 'type' => 'date'],
        ];
    }

    protected function sorting(): string
    {
        $sorts = $this->sorts();

        return array_key_exists($this->sort, $sorts) ? $this->sort : (string) array_key_first($sorts);
    }

    /** @return list<int|string> */
    protected function selectedIds(): array
    {
        $ids = array_map($this->selectedId(...), $this->selected);

        return array_values(array_unique(array_filter($ids, static fn (mixed $id): bool => $id !== null)));
    }

    /** A chosen row as the browser sent it; null when it is not one. */
    protected function selectedId(mixed $id): int|string|null
    {
        return is_scalar($id) && (int) $id > 0 ? (int) $id : null;
    }

    /**
     * The records of the page shown. A list that is not a table says so here.
     *
     * @return array{rows: Collection<int, TRecord>, pager: array{page: int, pages: int, found: int}}
     */
    protected function pageRecords(int $size): array
    {
        return $this->pageOf($this->listQuery(), $size);
    }

    /**
     * How many records the list holds with its search and filters taken away: the
     * same tab and the same rights. A list that is not a table counts its own.
     */
    protected function unfilteredCount(): int
    {
        [$search, $filters] = [$this->search, $this->filters];
        [$this->search, $this->filters] = ['', []];

        try {
            return $this->listQuery()->toBase()->getCountForPagination();
        } finally {
            [$this->search, $this->filters] = [$search, $filters];
        }
    }

    /** @param array<string, mixed> $extra */
    protected function listView(array $extra = []): View
    {
        ['rows' => $records, 'pager' => $pager] = $this->pageRecords($this->size());
        $applied = count(array_filter(array_keys($this->fields()), fn (string $name): bool => $this->filterValue($name) !== ''));
        $narrowed = $applied > 0 || $this->needle() !== '';
        $views = $this->views()->orderBy('name')->pluck('name', 'id')->all();

        // Deleted elsewhere, or of the list of another tab: nothing is being edited.
        if ($this->editingViewId !== null && ! isset($views[$this->editingViewId])) {
            $this->editingViewId = null;
        }

        $data = $extra + [
            'pager' => $pager + ['total' => $narrowed ? $this->unfilteredCount() : $pager['found']],
            'rows' => $this->listRows($records),
            'peekKind' => self::KINDS_OF_LISTS[$this->listKey()] ?? null,
            'sorts' => $this->sorts(),
            'sizes' => self::PAGE_SIZES,
            'fields' => $this->fields(),
            'columns' => $this->columns(),
            'shown' => $this->shownColumns(),
            'bulkActions' => $this->bulkActions(),
            'views' => $views,
            'editingView' => $this->editingViewId !== null,
            'applied' => $applied,
            'narrowed' => $narrowed,
            'searchLabel' => __('account::lists.search'),
            // What makes the records give way to a skeleton while it runs.
            'loadingTargets' => 'search, sort, perPage, filters, hidden, applyView, editView, clearFilters, previousPage, nextPage, open, show, manage, startRemoval, edit, editTemplate',
        ];
        // A subtitle a column says is that column's to show or hide.
        $data['rows'] = array_map(static fn (array $row): array => $row + [
            'showSubtitle' => ($row['subtitle'] ?? null) && ! in_array($row['subtitle'], $row['cells'] ?? [], true),
        ], $data['rows']);

        return view('app::admin.list', $data + $this->listGlyphs($data['sorts'], $data['fields'], $data['columns'], $data['shown']));
    }

    /**
     * The pictures of a list: its sorts, filters and columns.
     *
     * @param  array<string, string>  $sorts
     * @param  array<string, array{label: string, type: string, options?: array<int|string, string>}>  $fields
     * @param  array<string, string>  $columns
     * @param  array<string, string>  $shown
     * @return array<string, mixed>
     */
    private function listGlyphs(array $sorts, array $fields, array $columns, array $shown): array
    {
        $list = $this->listKey();
        $of = static fn (string $name): string => Icons::field($name, $list);
        $filters = [];
        $cards = '';

        foreach ($fields as $name => $field) {
            $filters[$name] = ['glyph' => $of($name), 'choices' => Icons::choices($name, array_keys($field['options'] ?? []))];
        }

        // A card on a phone writes a column's name in front of each fact, and the style sheet draws its picture there.
        foreach (array_keys($shown) as $at => $column) {
            $cards .= '--wc-column-'.($at + 2).':'.Icons::url($of($column)).';';
        }

        return [
            'sortGlyphs' => Icons::choices('sort', array_keys($sorts)),
            'filterIcons' => $filters,
            'columnGlyphs' => array_combine(array_keys($columns), array_map($of, array_keys($columns))),
            'recordGlyph' => Icons::list($list),
            'columnPictures' => $cards,
            'actionsGlyph' => $of('row_actions'),
        ];
    }

    /**
     * Whether a row may say what this column says. A hidden column is shown nowhere
     * in the list, so a badge, a link, a picture or a title that repeats one asks first.
     */
    protected function shows(string $column): bool
    {
        return ! in_array($column, $this->hidden, true);
    }

    private function size(): int
    {
        return in_array($this->perPage, self::PAGE_SIZES, true) ? $this->perPage : 20;
    }

    /** @return array<string, string> */
    private function shownColumns(): array
    {
        return array_diff_key($this->columns(), array_flip(array_filter($this->hidden, is_string(...))));
    }

    /** @return Builder<SavedView> */
    private function views(): Builder
    {
        return app(SavedViews::class)->of($this->administrator(), $this->listKey());
    }
}
