<?php

namespace App\Livewire\Admin\Concerns;

use App\Admin\SavedView;
use App\Moderation\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/**
 * What every list of the administration has: search, filters, sorting, columns,
 * page size, saved views, selection, bulk actions and CSV. Drawn by app::admin.list.
 *
 * A row is: id, title, avatar (see Avatars) or icon, subtitle, badges
 * [label, icon, tone], cells [column => text] and actions [label, icon, click,
 * href, danger].
 *
 * @template TRecord of Model
 */
trait ListsRecords
{
    use PagesResults;

    public const array PAGE_SIZES = [20, 50, 100];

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

    /** @var array<string, array<string, array{label: string, type: string, options?: array<int|string, string>}>> list => its filters, for this request */
    private array $builtFields = [];

    abstract protected function listKey(): string;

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
        $ids = $this->pageRecords($this->size())['rows']->modelKeys();
        $this->selected = array_values(array_unique(array_merge($this->selectedIds(), $ids)));
    }

    public function clearSelection(): void
    {
        $this->administrator();
        $this->selected = [];
    }

    public function saveView(): void
    {
        $administrator = $this->administrator();
        $this->validate(['viewName' => ['required', 'string', 'max:60']]);
        SavedView::query()->updateOrCreate(
            ['user_id' => $administrator->getKey(), 'list' => $this->listKey(), 'name' => trim($this->viewName)],
            ['state' => ['search' => $this->needle(), 'sort' => $this->sorting(), 'perPage' => $this->size(), 'filters' => $this->filters, 'hidden' => $this->hidden]],
        );
        $this->viewName = '';
    }

    public function applyView(mixed $id): void
    {
        $view = $this->views()->findOrFail($this->recordId($id));
        $state = $view->state;
        $this->search = (string) ($state['search'] ?? '');
        $this->sort = (string) ($state['sort'] ?? '');
        $this->perPage = (int) ($state['perPage'] ?? 20);
        $this->filters = (array) ($state['filters'] ?? []);
        $this->hidden = (array) ($state['hidden'] ?? []);
        $this->selected = [];
        $this->page = 1;
    }

    public function deleteView(mixed $id): void
    {
        $this->views()->whereKey($this->recordId($id))->delete();
    }

    public function bulk(mixed $action): void
    {
        $this->administrator();
        abort_unless(is_string($action) && isset($this->bulkActions()[$action]), 422);
        $ids = $this->selectedIds();

        if ($ids !== []) {
            $this->{'bulk'.Str::studly($action)}($ids);
            $this->selected = [];
        }
    }

    /** Everything the search and the filters show, or the chosen rows, not only this page. */
    public function export(): StreamedResponse
    {
        $this->administrator();
        $ids = $this->selectedIds();
        $columns = $this->shownColumns();
        $rows = (function () use ($ids, $columns) {
            foreach ($this->recordChunks($ids) as $chunk) {
                foreach ($this->listRows($chunk) as $row) {
                    yield array_merge(
                        [$row['id'], $row['title'], $row['subtitle'] ?? null],
                        [implode(', ', array_column($row['badges'] ?? [], 'label'))],
                        array_map(static fn (string $column) => $row['cells'][$column] ?? null, array_keys($columns)),
                    );
                }
            }
        })();

        return Csv::download(
            $this->listKey().'-'.now()->format('Y-m-d').'.csv',
            array_merge(['ID', __('account::lists.record'), __('account::lists.details'), __('account::lists.marks')], array_values($columns)),
            $rows,
        );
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

        return array_slice(array_values(array_unique(array_filter($ids, static fn (mixed $id): bool => $id !== null))), 0, self::BULK_LIMIT);
    }

    /** A chosen row as the browser sent it; null when it is not one. */
    protected function selectedId(mixed $id): int|string|null
    {
        return is_scalar($id) && (int) $id > 0 ? (int) $id : null;
    }

    /**
     * The records of the page shown. A list that is not a table says so here.
     *
     * @return array{rows: Collection<int, TRecord>, pager: array{page: int, pages: int}}
     */
    protected function pageRecords(int $size): array
    {
        return $this->pageOf($this->listQuery(), $size);
    }

    /**
     * Everything the list shows, or the chosen ones, a few at a time and in its order.
     *
     * @param  list<int|string>  $ids
     * @return iterable<Collection<int, TRecord>>
     */
    protected function recordChunks(array $ids): iterable
    {
        $query = $this->listQuery();

        if ($ids !== []) {
            $query->whereKey($ids);
        }

        $keys = (clone $query)->pluck($query->getModel()->getQualifiedKeyName())->all();

        foreach (array_chunk($keys, 200) as $chunk) {
            yield (clone $query)->whereKey($chunk)->get();
        }
    }

    /** @param array<string, mixed> $extra */
    protected function listView(array $extra = []): View
    {
        ['rows' => $records, 'pager' => $pager] = $this->pageRecords($this->size());
        $applied = count(array_filter(array_keys($this->fields()), fn (string $name): bool => $this->filterValue($name) !== ''));

        return view('app::admin.list', $extra + [
            'pager' => $pager,
            'rows' => $this->listRows($records),
            'peekKind' => self::KINDS_OF_LISTS[$this->listKey()] ?? null,
            'sorts' => $this->sorts(),
            'sizes' => self::PAGE_SIZES,
            'fields' => $this->fields(),
            'columns' => $this->columns(),
            'shown' => $this->shownColumns(),
            'bulkActions' => $this->bulkActions(),
            'views' => $this->views()->orderBy('name')->pluck('name', 'id')->all(),
            'applied' => $applied,
            'narrowed' => $applied > 0 || $this->needle() !== '',
            'searchLabel' => __('account::lists.search'),
        ]);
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
        return SavedView::query()->where('user_id', $this->administrator()->getKey())->where('list', $this->listKey());
    }
}
