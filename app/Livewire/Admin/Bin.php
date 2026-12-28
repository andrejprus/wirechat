<?php

namespace App\Livewire\Admin;

use App\Admin\Avatars;
use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ConfirmsAction;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Models\User;
use App\Moderation\AccountRequest;
use App\Moderation\Journal;
use App\Moderation\Reasons;
use App\Moderation\Removal;
use App\Moderation\ViewerZone;
use App\Services\Admin\AccountRemoval;
use App\Services\Admin\GroupRemoval;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\Like;

/** What waits in the bin, and what people asked for about their data. */
class Bin extends Component
{
    /** @use ListsRecords<Removal> */
    use AuthorizesAdministrator, ConfirmsAction, ListsRecords;

    /** The entry about to be purged, waiting for its confirmation. */
    #[Locked]
    public ?int $purgingId = null;

    public function restore(mixed $id, AccountRemoval $accounts, GroupRemoval $groups): void
    {
        $removal = Removal::query()->scopes(['open'])->findOrFail($this->recordId($id));
        $administrator = $this->administrator($this->rightFor($removal));
        $removal->kind === 'group' ? $groups->restore($administrator, $removal) : $accounts->restore($administrator, $removal);
    }

    public function askPurge(mixed $id): void
    {
        $removal = Removal::query()->scopes(['open'])->findOrFail($this->recordId($id));
        $this->administrator($this->rightFor($removal));
        $this->purgingId = (int) $removal->getKey();
        $this->resetConfirmation();
    }

    public function cancelPurge(): void
    {
        $this->administrator();
        $this->purgingId = null;
        $this->resetConfirmation();
    }

    public function purge(AccountRemoval $accounts, GroupRemoval $groups): void
    {
        $removal = Removal::query()->scopes(['open'])->findOrFail($this->purgingId);
        abort_if($removal->variant === 'deactivate', 422);
        $administrator = $this->administrator($this->rightFor($removal));
        ['reason' => $reason, 'comment' => $comment] = $this->confirmed($administrator, $removal->kind === 'group' ? 'group_deleted' : 'account_purged');

        $removal->kind === 'group'
            ? $groups->purge($removal, $administrator, $reason, $comment)
            : $accounts->purge($removal, $administrator, $reason, $comment);

        $this->purgingId = null;
        $this->resetConfirmation();
    }

    private function rightFor(Removal $removal): string
    {
        return $removal->kind === 'group' ? 'groups.remove' : 'users.remove';
    }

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
        return 'bin';
    }

    protected function filterFields(): array
    {
        return [
            'kind' => ['label' => __('account::lists.kind'), 'type' => 'select', 'options' => ['user' => __('account::admin.nav.users'), 'group' => __('account::admin.nav.groups')]],
            'variant' => ['label' => __('account::removal.variant'), 'type' => 'select', 'options' => collect(AccountRemoval::VARIANTS)->mapWithKeys(fn (string $variant): array => [$variant => __('account::removal.variants.'.$variant)])->all()],
            ...$this->dateFilters(),
        ];
    }

    protected function columns(): array
    {
        return ['variant' => __('account::removal.variant'), 'reason' => __('account::restrictions.reason'), 'comment' => __('account::restrictions.comment'),
            'by' => __('account::moderation.columns.actor'), 'at' => __('account::moderation.columns.time'), 'purge' => __('account::lists.purge_on')];
    }

    protected function bulkActions(): array
    {
        return ['restore' => ['label' => __('account::removal.restore'), 'icon' => 'reset']];
    }

    protected function bulkRestore(array $ids): void
    {
        foreach (Removal::query()->scopes(['open'])->whereKey($ids)->pluck('id') as $id) {
            $this->restore($id, app(AccountRemoval::class), app(GroupRemoval::class));
        }
    }

    /** @return Builder<Removal> */
    protected function listQuery(): Builder
    {
        $needle = $this->needle();
        $query = Removal::query();
        $query->scopes(['open']);
        $this->betweenFilterDates($query)
            ->when($this->filterValue('kind') !== '', fn (Builder $removals) => $removals->scopes(['ofKind' => [$this->filterValue('kind')]]))
            ->when($this->filterValue('variant') !== '', fn (Builder $removals) => $removals->where('variant', $this->filterValue('variant')))
            ->when($needle !== '', static fn (Builder $removals) => $removals->where(static fn (Builder $match) => Like::orWhereContains($match, 'label', $needle)));

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, Removal> $records */
    protected function listRows(Collection $records): array
    {
        $zone = ViewerZone::of($this->administrator());
        $date = static fn (?Carbon $at): ?string => $at?->copy()->setTimezone($zone)->isoFormat('LL');
        $users = Avatars::accounts($records->pluck('created_by')->merge($records->where('kind', 'user')->pluck('subject_id')));
        $groups = Wirechat::groupModelClass()::query()->with('cover')->whereKey($records->where('kind', 'group')->pluck('subject_id')->all())->get()->keyBy('id');

        $refs = Refs::for($this->administrator());

        $refs->prime('user', $records->pluck('created_by')->merge($records->where('kind', 'user')->pluck('subject_id')));
        $refs->prime('group', $records->where('kind', 'group')->pluck('subject_id'));

        return $records->map(function (Removal $removal) use ($date, $users, $groups, $refs): array {
            $group = $removal->kind === 'group';
            $variant = $group ? __('account::admin.nav.groups') : __('account::removal.variants.'.$removal->variant);
            $actions = [['label' => __('account::removal.restore'), 'icon' => 'reset', 'click' => "restore({$removal->id})"]];

            if ($removal->variant !== 'deactivate') {
                $actions[] = ['label' => __('account::removal.purge_now'), 'icon' => 'trash', 'click' => "askPurge({$removal->id})", 'danger' => true];
            }

            return [
                'id' => $removal->id,
                'title' => $removal->label,
                'url' => Refs::url('removal', $removal->id),
                'links' => array_values(array_filter([
                    $refs->one($removal->kind, $removal->subject_id),
                    $refs->one('user', $removal->created_by),
                    Reasons::has($removal->reason_code) ? $refs->one('reason', $removal->reason_code) : null,
                ])),
                'subtitle' => $variant,
                'avatar' => $group ? Avatars::group($groups->get($removal->subject_id)) : Avatars::user($users->get($removal->subject_id)),
                'badges' => [],
                'cells' => [
                    'variant' => $variant,
                    'reason' => Reasons::has($removal->reason_code) ? Reasons::label($removal->reason_code) : $removal->reason_code,
                    'comment' => $removal->comment,
                    'by' => $users->get($removal->created_by)?->name,
                    'at' => $date($removal->created_at),
                    'purge' => $date($removal->purge_at),
                ],
                'actions' => $actions,
                'detail' => $this->purgingId === $removal->id ? 'app::admin.purge' : null,
                'kind' => $removal->kind,
                'variant' => $removal->variant,
            ];
        })->all();
    }

    public function render(): View
    {
        $zone = ViewerZone::of($this->administrator());
        $requests = AccountRequest::query()->orderByRaw("status = 'new' desc")->latest('id')->limit(50)->get();
        $users = Avatars::accounts($requests->pluck('user_id'));

        return $this->listView([
            'before' => 'app::admin.bin-help',
            'after' => 'app::admin.requests',
            'reasons' => $this->purgingId === null ? [] : Reasons::grouped(''),
            'requests' => $requests->map(fn (AccountRequest $entry): array => [
                'ref' => Refs::for($this->administrator())->one('request', $entry->id),
                'account' => Refs::for($this->administrator())->one('user', $entry->user_id),
                'handler' => Refs::for($this->administrator())->one('user', $entry->handled_by),
                'id' => $entry->id,
                'user' => $users->get($entry->user_id)?->name,
                'avatar' => Avatars::user($users->get($entry->user_id)),
                'type' => $entry->type,
                'status' => $entry->status,
                'sent' => $entry->created_at->copy()->setTimezone($zone)->isoFormat('LL'),
                'due' => $entry->status === 'new' ? $entry->due_at->copy()->setTimezone($zone)->isoFormat('LL') : null,
                'late' => $entry->status === 'new' && $entry->due_at->isPast(),
            ])->all(),
        ]);
    }
}
