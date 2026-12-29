<?php

namespace App\Livewire\Admin;

use App\Admin\Avatars;
use App\Admin\Icons;
use App\Admin\Person;
use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Livewire\Admin\Concerns\NotifiesAdmin;
use App\Models\User;
use App\Moderation\AccountRequest;
use App\Moderation\AccountRequestStatus;
use App\Moderation\Journal;
use App\Moderation\ViewerZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

/** Account deletion requests awaiting review and their outcomes. */
class Requests extends Component
{
    /** @use ListsRecords<AccountRequest> */
    use AuthorizesAdministrator, ListsRecords;

    use NotifiesAdmin;

    private const array STATUSES = [AccountRequestStatus::New->value, AccountRequestStatus::Done->value, AccountRequestStatus::Rejected->value];

    public function answer(mixed $id, mixed $status, Journal $journal): void
    {
        $administrator = $this->administrator('users.remove');
        abort_unless(in_array($status, [AccountRequestStatus::Done->value, AccountRequestStatus::Rejected->value], true), 422);
        $answered = AccountRequest::answerPending($administrator, [$this->recordId($id)], $status, $journal);
        abort_if($answered === 0, 404);
        $this->notifyRecorded('request_answered');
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
        return [
            'status' => $this->selectFilter(__('account::users.status'), $this->translated('account::removal.request_states', self::STATUSES)),
            ...$this->dateFilters(),
        ];
    }

    protected function columns(): array
    {
        return ['status' => __('account::users.status'), 'sent' => __('account::moderation.columns.time'),
            'due' => __('account::reports.due'), 'by' => __('account::extras.decided_by')];
    }

    protected function bulkActions(): array
    {
        if (! $this->administrator()->canAdminister('users.remove')) {
            return [];
        }

        return [
            'done' => ['label' => __('account::removal.request_states.done'), 'icon' => 'check'],
            AccountRequestStatus::Rejected->value => ['label' => __('account::removal.request_states.rejected'), 'icon' => 'x', 'danger' => true],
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
        $this->answerAll($ids, AccountRequestStatus::Rejected->value);
    }

    /**
     * @param  list<int|string>  $ids
     * @param  'done'|'rejected'  $status
     */
    private function answerAll(array $ids, string $status): void
    {
        AccountRequest::answerPending($this->administrator('users.remove'), $ids, $status, app(Journal::class));
    }

    /** @return Builder<AccountRequest> */
    protected function listQuery(): Builder
    {
        $needle = $this->needle();
        $query = $this->betweenFilterDates(AccountRequest::query())
            ->when($this->filterValue('status') !== '', fn (Builder $all) => $all->where('status', $this->filterValue('status')))
            ->when($needle !== '', static fn (Builder $all) => $all->whereIn('user_id', User::query()->where(static function (Builder $match) use ($needle): void {
                $match->scopes(['nameOrEmailContains' => [$needle]]);
            })->select('id')))
            ->scopes(['pendingFirst']);

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, AccountRequest> $records */
    protected function listRows(Collection $records): array
    {
        $administrator = $this->administrator();
        $zone = ViewerZone::of($administrator);
        $date = ViewerZone::dates($zone, 'LL');
        $users = Avatars::accounts($records->pluck('user_id')->merge($records->pluck('handled_by')));
        $refs = Refs::for($administrator);
        $refs->prime('user', $records->pluck('user_id')->merge($records->pluck('handled_by')));
        $canAnswer = $administrator->canAdminister('users.remove');

        return $records->map(function (AccountRequest $entry) use ($date, $users, $refs, $canAnswer): array {
            $waiting = $entry->status === AccountRequestStatus::New->value;
            $late = $waiting && $entry->due_at->isPast();
            $user = $users->get($entry->user_id);

            return [
                'id' => $entry->id,
                'title' => Person::name($user) ?? __('account::admin.groups.deleted_account'),
                'url' => Refs::url('request', $entry->id),
                'links' => array_values(array_filter([$refs->one('user', $entry->user_id), $this->shows('by') ? $refs->one('user', $entry->getAttribute('handled_by')) : null])),
                'avatar' => Avatars::user($user),
                'badges' => $this->shows('status') ? [['label' => __('account::removal.request_states.'.$entry->status), 'icon' => Icons::value($late ? 'overdue' : $entry->status), 'tone' => $late ? 'danger' : ($waiting ? 'warning' : 'muted')]] : [],
                'cells' => [
                    'status' => __('account::removal.request_states.'.$entry->status),
                    'sent' => $date($entry->created_at),
                    'due' => $waiting ? $date($entry->due_at) : null,
                    'by' => Person::name($users->get((int) $entry->getAttribute('handled_by'))),
                ],
                'actions' => $waiting && $canAnswer ? [
                    ['label' => __('account::removal.request_states.done'), 'icon' => 'check', 'click' => "answer({$entry->id}, 'done')"],
                    ['label' => __('account::removal.request_states.rejected'), 'icon' => 'x', 'click' => "answer({$entry->id}, 'rejected')"],
                ] : [],
            ];
        })->all();
    }
}
