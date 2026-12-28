<?php

namespace App\Livewire\Admin;

use App\Admin\Avatars;
use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Models\User;
use App\Moderation\AccountRequest;
use App\Moderation\Journal;
use App\Moderation\ViewerZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Support\Like;

/** What people asked for about their data. */
class Requests extends Component
{
    /** @use ListsRecords<AccountRequest> */
    use AuthorizesAdministrator, ListsRecords;

    private const array TYPES = ['export', 'deletion'];

    private const array STATUSES = ['new', 'done', 'rejected'];

    public function answer(mixed $id, mixed $status, Journal $journal): void
    {
        $administrator = $this->administrator('users.remove');
        abort_unless(in_array($status, ['done', 'rejected'], true), 422);
        $entry = AccountRequest::query()->scopes(['pending'])->findOrFail($this->recordId($id));
        $entry->update(['status' => $status, 'handled_by' => $administrator->getKey(), 'handled_at' => now()]);
        $journal->record($administrator, 'request_answered', User::query()->find($entry->user_id), null, ['request' => $entry->id, 'status' => $status]);
    }

    protected function ability(): string
    {
        return 'users.view';
    }

    protected function listKey(): string
    {
        return 'requests';
    }

    protected function filterFields(): array
    {
        $select = static fn (string $label, string $group, array $values): array => ['label' => $label, 'type' => 'select',
            'options' => collect($values)->mapWithKeys(static fn (string $value): array => [$value => __($group.'.'.$value)])->all()];

        return [
            'status' => $select(__('account::users.status'), 'account::removal.request_states', self::STATUSES),
            'type' => $select(__('account::lists.kind'), 'account::removal.request_types', self::TYPES),
            ...$this->dateFilters(),
        ];
    }

    protected function columns(): array
    {
        return ['type' => __('account::lists.kind'), 'status' => __('account::users.status'), 'sent' => __('account::moderation.columns.time'),
            'due' => __('account::reports.due'), 'by' => __('account::extras.decided_by')];
    }

    protected function bulkActions(): array
    {
        if (! $this->administrator()->canAdminister('users.remove')) {
            return [];
        }

        return [
            'done' => ['label' => __('account::removal.request_states.done'), 'icon' => 'check'],
            'rejected' => ['label' => __('account::removal.request_states.rejected'), 'icon' => 'x', 'danger' => true],
        ];
    }

    /** @param list<int|string> $ids */
    protected function bulkDone(array $ids): void
    {
        $this->answerAll($ids, 'done');
    }

    /** @param list<int|string> $ids */
    protected function bulkRejected(array $ids): void
    {
        $this->answerAll($ids, 'rejected');
    }

    /** @param list<int|string> $ids */
    private function answerAll(array $ids, string $status): void
    {
        foreach (AccountRequest::query()->scopes(['pending'])->whereKey($ids)->pluck('id') as $id) {
            $this->answer($id, $status, app(Journal::class));
        }
    }

    /** @return Builder<AccountRequest> */
    protected function listQuery(): Builder
    {
        $needle = $this->needle();
        $query = $this->betweenFilterDates(AccountRequest::query())
            ->when($this->filterValue('status') !== '', fn (Builder $all) => $all->where('status', $this->filterValue('status')))
            ->when($this->filterValue('type') !== '', fn (Builder $all) => $all->where('type', $this->filterValue('type')))
            ->when($needle !== '', static fn (Builder $all) => $all->whereIn('user_id', User::query()->where(static function (Builder $match) use ($needle): void {
                Like::orWhereContains($match, 'name', $needle);
                Like::orWhereContains($match, 'email', $needle);
            })->select('id')))
            ->orderByRaw("status = 'new' desc");

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, AccountRequest> $records */
    protected function listRows(Collection $records): array
    {
        $administrator = $this->administrator();
        $zone = ViewerZone::of($administrator);
        $date = static fn (?Carbon $at): ?string => $at?->copy()->setTimezone($zone)->isoFormat('LL');
        $users = Avatars::accounts($records->pluck('user_id')->merge($records->pluck('handled_by')));
        $refs = Refs::for($administrator);
        $refs->prime('user', $records->pluck('user_id')->merge($records->pluck('handled_by')));
        $canAnswer = $administrator->canAdminister('users.remove');

        return $records->map(function (AccountRequest $entry) use ($date, $users, $refs, $canAnswer): array {
            $waiting = $entry->status === 'new';
            $late = $waiting && $entry->due_at->isPast();
            $user = $users->get($entry->user_id);

            return [
                'id' => $entry->id,
                'title' => $user === null ? __('account::admin.groups.deleted_account') : $user->name,
                'subtitle' => __('account::removal.request_types.'.$entry->type),
                'url' => Refs::url('request', $entry->id),
                'links' => array_values(array_filter([$refs->one('user', $entry->user_id), $refs->one('user', $entry->getAttribute('handled_by'))])),
                'avatar' => Avatars::user($user),
                'badges' => [['label' => __('account::removal.request_states.'.$entry->status), 'icon' => $late ? 'warning' : ($waiting ? 'clock' : 'check'), 'tone' => $late ? 'danger' : ($waiting ? 'warning' : 'muted')]],
                'cells' => [
                    'type' => __('account::removal.request_types.'.$entry->type),
                    'status' => __('account::removal.request_states.'.$entry->status),
                    'sent' => $date($entry->created_at),
                    'due' => $waiting ? $date($entry->due_at) : null,
                    'by' => $users->get((int) $entry->getAttribute('handled_by'))?->name,
                ],
                'actions' => $waiting && $canAnswer ? [
                    ['label' => __('account::removal.request_states.done'), 'icon' => 'check', 'click' => "answer({$entry->id}, 'done')"],
                    ['label' => __('account::removal.request_states.rejected'), 'icon' => 'x', 'click' => "answer({$entry->id}, 'rejected')"],
                ] : [],
            ];
        })->all();
    }

    public function render(): View
    {
        $this->administrator();

        return $this->listView();
    }
}
