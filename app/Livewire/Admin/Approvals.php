<?php

namespace App\Livewire\Admin;

use App\Admin\Approval;
use App\Admin\Avatars;
use App\Admin\Icons;
use App\Admin\Person;
use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ConfirmsPassword;
use App\Livewire\Admin\Concerns\HoldsPassword;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Livewire\Admin\Concerns\NotifiesAdmin;
use App\Models\User;
use App\Moderation\ApprovalKind;
use App\Moderation\ViewerZone;
use App\Services\Admin\Approvals as Queue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Lang;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Support\Like;

/** Removals and permanent bans waiting for a second administrator. */
class Approvals extends Component
{
    /** @use ListsRecords<Approval> */
    use AuthorizesAdministrator, ConfirmsPassword, HoldsPassword, ListsRecords;

    use NotifiesAdmin;

    private const array KINDS = [ApprovalKind::AccountRemove->value, ApprovalKind::GroupRemove->value, ApprovalKind::GroupMerge->value, ApprovalKind::Restrict->value, ApprovalKind::Appeal->value];

    public function decide(mixed $id, mixed $approve, Queue $queue): void
    {
        $administrator = $this->administrator();
        abort_unless(is_bool($approve), 422);
        $this->confirmPassword($administrator, $this->password, 'password', 'approval_granted');
        $queue->decide($administrator, $this->recordId($id), $approve);
        $this->notifyRecorded($approve ? 'approval_granted' : 'approval_refused');
    }

    protected function ability(): string
    {
        return 'users.view';
    }

    protected function listKey(): string
    {
        return 'approvals';
    }

    protected function filterFields(): array
    {
        return [
            'status' => $this->selectFilter(__('account::users.status'), [
                'open' => __('account::extras.waiting'), 'approved' => __('account::approvals.approved'), 'refused' => __('account::approvals.refused'),
            ]),
            'kind' => $this->selectFilter(__('account::lists.kind'), $this->translated('account::approvals.kinds', self::KINDS)),
            ...$this->dateFilters(),
        ];
    }

    protected function columns(): array
    {
        return ['email' => __('account::records.fields.email'), 'kind' => __('account::lists.kind'), 'by' => __('account::moderation.columns.actor'), 'at' => __('account::moderation.columns.time'),
            'state' => __('account::users.status'), 'decider' => __('account::extras.decided_by')];
    }

    protected function bulkActions(): array
    {
        return [
            'approve' => ['label' => __('account::approvals.approve'), 'icon' => 'check'],
            'refuse' => ['label' => __('account::approvals.refuse'), 'icon' => 'x', 'danger' => true],
        ];
    }

    /** @param list<int|string> $ids */
    protected function bulkApprove(array $ids): void
    {
        $this->decideAll($ids, true);
    }

    /** @param list<int|string> $ids */
    protected function bulkRefuse(array $ids): void
    {
        $this->decideAll($ids, false);
    }

    /**
     * Each one as if decided alone. What the viewer may not decide, their own
     * requests for an approval included, is passed over.
     *
     * @param  list<int|string>  $ids
     */
    private function decideAll(array $ids, bool $approve): void
    {
        $administrator = $this->administrator();
        $this->confirmPassword($administrator, $this->password, 'password', 'approval_granted');

        foreach (Approval::query()->scopes(['pending'])->whereKey($ids)->get() as $request) {
            if ($administrator->canAdminister((string) $request->getAttribute('ability'))
                && ! ($approve && (int) $request->getAttribute('requested_by') === (int) $administrator->getKey())) {
                app(Queue::class)->decide($administrator, (int) $request->getKey(), $approve);
            }
        }
    }

    /** @return Builder<Approval> */
    protected function listQuery(): Builder
    {
        $needle = $this->needle();
        $status = $this->filterValue('status');
        $query = $this->betweenFilterDates(Approval::query())
            ->when($status === 'open', static fn (Builder $all) => $all->whereNull('decided_at'))
            ->when($status === 'approved' || $status === 'refused', static fn (Builder $all) => $all->whereNotNull('decided_at')->where('approved', $status === 'approved'))
            ->when($this->filterValue('kind') !== '', fn (Builder $all) => $all->where('kind', $this->filterValue('kind')))
            ->when($needle !== '', static fn (Builder $all) => $all->where(static fn (Builder $match) => Like::orWhereContains($match, 'label', $needle)))
            ->orderByRaw('decided_at is not null');

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, Approval> $records */
    protected function listRows(Collection $records): array
    {
        $administrator = $this->administrator();
        $zone = ViewerZone::of($administrator);
        $people = $records->pluck('requested_by')->merge($records->pluck('decided_by'));
        $accounts = Avatars::accounts($people);
        $refs = Refs::for($administrator);
        $refs->prime('user', $people);
        Person::primeApprovals($records);
        $subjects = $records->mapWithKeys(static fn (Approval $request): array => [(int) $request->getKey() => Person::approval($request)]);
        // Where no address was stored with the name, that of the account it is about, in one query.
        $addresses = User::query()->whereKey($subjects->pluck(2)->filter()->unique()->values()->all())->pluck('email', 'id');

        return $records->map(function (Approval $request) use ($administrator, $zone, $accounts, $refs, $subjects, $addresses): array {
            $id = (int) $request->getKey();
            $open = $request->getAttribute('decided_at') === null;
            $by = (int) $request->getAttribute('requested_by');
            $own = $by === (int) $administrator->getKey();
            $allowed = $administrator->canAdminister((string) $request->getAttribute('ability'));
            $kind = (string) $request->getAttribute('kind');
            [$about, $stored, $account] = $subjects->get($id);
            $email = $stored ?? $addresses->get((int) $account);
            $state = $open ? __('account::extras.waiting') : __($request->getAttribute('approved') ? 'account::approvals.approved' : 'account::approvals.refused');
            $actions = [];

            if ($open && $allowed && ! $own) {
                $actions[] = ['label' => __('account::approvals.approve'), 'icon' => 'check', 'click' => "decide({$id}, true)"];
            }

            if ($open && $allowed) {
                $actions[] = ['label' => __($own ? 'account::approvals.withdraw' : 'account::approvals.refuse'), 'icon' => 'x', 'click' => "decide({$id}, false)"];
            }

            return [
                'id' => $id,
                'title' => $about,
                'url' => Refs::url('approval', $id),
                'links' => array_values(array_filter([
                    $this->shows('by') ? $refs->one('user', $by) : null,
                    $this->shows('decider') ? $refs->one('user', $request->getAttribute('decided_by')) : null,
                ])),
                // The picture is that of whoever asked.
                'icon' => 'check',
                'avatar' => $this->shows('by') ? Avatars::user($accounts->get($by)) : null,
                'badges' => $this->shows('state') ? [['label' => $state, 'icon' => Icons::value($open ? 'open' : ($request->getAttribute('approved') ? 'approved' : 'refused')), 'tone' => $open ? 'warning' : 'muted']] : [],
                'cells' => [
                    'email' => $email,
                    'kind' => Lang::has('account::approvals.kinds.'.$kind) ? __('account::approvals.kinds.'.$kind) : $kind,
                    'by' => Person::name($accounts->get($by)),
                    'at' => ViewerZone::dates($zone)($request->getAttribute('created_at')),
                    'state' => $state,
                    'decider' => Person::name($accounts->get((int) $request->getAttribute('decided_by'))),
                ],
                'actions' => $actions,
            ];
        })->all();
    }

    public function render(): View
    {
        $this->administrator();

        return $this->listView(['before' => 'app::admin.approvals']);
    }
}
