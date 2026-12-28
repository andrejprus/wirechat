<?php

namespace App\Livewire\Admin\Concerns;

use App\Admin\Avatars;
use App\Admin\Refs;
use App\Models\User;
use App\Moderation\ViewerZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Enums\JoinRequestStatus;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\JoinRequest;
use Wirechat\Wirechat\Support\Like;

/** The invitations and the join requests of the open group, as lists. */
trait ListsGroupLinks
{
    private function listingLinks(): bool
    {
        return $this->groupId !== null && in_array($this->tab, ['invites', 'requests'], true);
    }

    /** @return array<string, array{label: string, type: string, options?: array<string, string>}> */
    private function linkFilters(): array
    {
        $options = $this->tab === 'invites'
            ? ['active' => __('account::groups.invites.active'), 'inactive' => __('account::groups.invites.inactive')]
            : collect(JoinRequestStatus::cases())->mapWithKeys(static fn (JoinRequestStatus $status): array => [$status->value => __('account::groups.requests.states.'.$status->value)])->all();

        return ['link_state' => ['label' => __('account::users.status'), 'type' => 'select', 'options' => $options], ...$this->dateFilters()];
    }

    /** @return array<string, string> */
    private function linkColumns(): array
    {
        return $this->tab === 'invites'
            ? ['creator' => __('account::moderation.columns.actor'), 'created' => __('account::groups.columns.created'),
                'expires' => __('account::groups.invites.expires'), 'used' => __('account::groups.invites.used')]
            : ['sent' => __('account::groups.columns.created'), 'status' => __('account::users.status'), 'reviewer' => __('account::extras.decided_by'),
                'at' => __('account::moderation.columns.time'), 'why' => __('account::groups.requests.reject_reason')];
    }

    /** @return array<string, array{label: string, icon: string, danger?: bool}> */
    private function linkActions(): array
    {
        if (! $this->administrator()->canAdminister('groups.manage')) {
            return [];
        }

        return $this->tab === 'invites'
            ? ['revoke' => ['label' => __('account::groups.invites.revoke'), 'icon' => 'x', 'danger' => true]]
            : ['approve' => ['label' => __('account::groups.requests.approve'), 'icon' => 'check'], 'reject' => ['label' => __('account::groups.requests.reject'), 'icon' => 'x', 'danger' => true]];
    }

    /** @param list<int|string> $ids */
    protected function bulkRevoke(array $ids): void
    {
        foreach ($this->openGroup()->inviteLinks()->whereNull('revoked_at')->whereKey($ids)->pluck('id') as $id) {
            $this->revokeInvite($id);
        }
    }

    /** @param list<int|string> $ids */
    protected function bulkApprove(array $ids): void
    {
        $this->decideAll($ids, 'approve');
    }

    /** @param list<int|string> $ids */
    protected function bulkReject(array $ids): void
    {
        $reason = $this->rejectReason;

        $this->decideAll($ids, 'reject', $reason);
    }

    /** @param list<int|string> $ids */
    private function decideAll(array $ids, string $decision, string $reason = ''): void
    {
        foreach ($this->openGroup()->pendingJoinRequests()->whereKey($ids)->pluck('id') as $id) {
            $this->rejectReason = $reason;
            $this->decideRequest($id, $decision);
        }
    }

    /** @return Builder<covariant Model> */
    private function linkQuery(): Builder
    {
        $group = $this->openGroup();
        $state = $this->filterValue('link_state');
        $needle = $this->needle();

        if ($this->tab === 'invites') {
            $query = $this->betweenFilterDates($group->inviteLinks()->getQuery())
                ->when($state === 'active', static fn (Builder $invites) => $invites->scopes(['active']))
                ->when($state === 'inactive', static fn (Builder $invites) => $invites->whereNotIn('id', Wirechat::inviteModelClass()::query()->scopes(['active'])->select('id')))
                ->when($needle !== '', static fn (Builder $invites) => $invites->where(static fn (Builder $match) => Like::orWhereContains($match, 'name', $needle)));
        } else {
            $query = $this->betweenFilterDates($group->joinRequests()->getQuery())
                ->when($state !== '', static fn (Builder $requests) => $requests->where('status', $state))
                ->when($needle !== '', static fn (Builder $requests) => $requests->whereIn('requester_id', User::query()->where(static function (Builder $match) use ($needle): void {
                    Like::orWhereContains($match, 'name', $needle);
                    Like::orWhereContains($match, 'email', $needle);
                })->select('id'))->where('requester_type', (new User)->getMorphClass()));
        }

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /**
     * @param  Collection<int, Model>  $records
     * @return list<array<string, mixed>>
     */
    private function linkRows(Collection $records): array
    {
        $administrator = $this->administrator();
        $zone = ViewerZone::of($administrator);
        $date = static fn (mixed $at): ?string => $at === null ? null : Carbon::parse($at, 'UTC')->setTimezone($zone)->isoFormat('LLL');
        $person = static fn (mixed $type, mixed $id): mixed => $type === (new User)->getMorphClass() ? $id : null;
        $people = $records->pluck('created_by_id')->merge($records->pluck('requester_id'))->merge($records->pluck('reviewed_by_id'));
        $accounts = Avatars::accounts($people);
        $refs = Refs::for($administrator);
        $refs->prime('user', $people);
        $manage = $administrator->canAdminister('groups.manage');
        $panel = Wirechat::getDefaultPanel();

        return $records->map(function (Model $record) use ($date, $person, $accounts, $refs, $manage, $panel): array {
            $id = (int) $record->getKey();

            if ($record instanceof Invite) {
                $creator = $person($record->created_by_type, $record->created_by_id);
                $active = $record->isActive();

                return [
                    'id' => $id,
                    'title' => $record->name ?: __('account::records.kinds.invite').' #'.$id,
                    'subtitle' => route($panel->generateRouteName('invite.show'), ['token' => $record->token]),
                    'url' => Refs::url('invite', $id),
                    'icon' => 'link',
                    'links' => array_filter([$refs->one('user', $creator)]),
                    'badges' => [['label' => __($active ? 'account::groups.invites.active' : 'account::groups.invites.inactive'), 'icon' => $active ? 'check' : 'ban', 'tone' => $active ? 'accent' : 'muted']],
                    'cells' => [
                        'creator' => $accounts->get((int) $creator)?->name,
                        'created' => $date($record->created_at),
                        'expires' => $date($record->expires_at) ?? __('account::restrictions.forever'),
                        'used' => $record->usages.' / '.($record->limit ?? '∞'),
                    ],
                    'actions' => $manage && $record->revoked_at === null
                        ? [['label' => __('account::groups.invites.revoke'), 'icon' => 'x', 'click' => "revokeInvite({$id})", 'confirm' => __('account::groups.invites.revoke').'?', 'danger' => true]] : [],
                ];
            }

            abort_unless($record instanceof JoinRequest, 404);
            $requester = $person($record->requester_type, $record->requester_id);
            $reviewer = $person($record->reviewed_by_type, $record->reviewed_by_id);
            $user = $accounts->get((int) $requester);
            $pending = $record->reviewed_at === null && $record->status === JoinRequestStatus::PENDING;
            $status = __('account::groups.requests.states.'.$record->status->value);

            return [
                'id' => $id,
                'title' => $user === null ? __('account::admin.groups.deleted_account') : $user->name,
                'url' => Refs::url('join', $id),
                'avatar' => Avatars::user($user),
                'links' => array_values(array_filter([$refs->one('user', $requester), $refs->one('user', $reviewer)])),
                'badges' => [['label' => $status, 'icon' => $pending ? 'clock' : 'check', 'tone' => $pending ? 'warning' : 'muted']],
                'cells' => [
                    'sent' => $date($record->created_at),
                    'status' => $status,
                    'reviewer' => $accounts->get((int) $reviewer)?->name,
                    'at' => $date($record->reviewed_at),
                    'why' => $record->data['rejected_reason'] ?? null,
                ],
                'actions' => $manage && $pending ? [
                    ['label' => __('account::groups.requests.approve'), 'icon' => 'check', 'click' => "decideRequest({$id}, 'approve')"],
                    ['label' => __('account::groups.requests.reject'), 'icon' => 'x', 'click' => "decideRequest({$id}, 'reject')"],
                ] : [],
            ];
        })->all();
    }
}
