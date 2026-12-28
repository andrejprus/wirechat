<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ConfirmsAction;
use App\Livewire\Admin\Concerns\PagesResults;
use App\Models\User;
use App\Moderation\AccountRequest;
use App\Moderation\Journal;
use App\Moderation\Reasons;
use App\Moderation\Removal;
use App\Moderation\ViewerZone;
use App\Services\Admin\AccountRemoval;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** What waits in the bin, and what people asked for about their data. */
class Bin extends Component
{
    use AuthorizesAdministrator, ConfirmsAction, PagesResults;

    /** The entry about to be purged, waiting for its confirmation. */
    #[Locked]
    public ?int $purgingId = null;

    public function restore(mixed $id, AccountRemoval $accounts): void
    {
        $administrator = $this->administrator('users.remove');
        $accounts->restore($administrator, Removal::query()->findOrFail($this->recordId($id)));
    }

    public function askPurge(mixed $id): void
    {
        $this->administrator('users.remove');
        $this->purgingId = (int) $this->recordId($id);
        $this->resetConfirmation();
    }

    public function cancelPurge(): void
    {
        $this->administrator();
        $this->purgingId = null;
        $this->resetConfirmation();
    }

    public function purge(AccountRemoval $accounts): void
    {
        $administrator = $this->administrator('users.remove');
        $removal = Removal::query()->scopes(['open'])->findOrFail($this->purgingId);
        abort_if($removal->variant === 'deactivate', 422);
        $this->confirmed($administrator, 'account_purged');
        $accounts->purge($removal, $administrator);
        $this->purgingId = null;
        $this->resetConfirmation();
    }

    public function answer(mixed $id, mixed $status, Journal $journal): void
    {
        $administrator = $this->administrator('users.remove');
        abort_unless(in_array($status, ['done', 'rejected'], true), 422);
        $entry = AccountRequest::query()->where('status', 'new')->findOrFail($this->recordId($id));
        $entry->update(['status' => $status, 'handled_by' => $administrator->getKey(), 'handled_at' => now()]);
        $journal->record($administrator, 'request_answered', User::query()->find($entry->user_id), null, ['request' => $entry->id, 'status' => $status]);
    }

    protected function ability(): string
    {
        return 'users.view';
    }

    public function render(): View
    {
        $zone = ViewerZone::of($this->administrator());
        $date = static fn (?Carbon $at): ?string => $at?->copy()->setTimezone($zone)->isoFormat('LL');

        $open = Removal::query()->latest('id');
        $open->scopes(['open']);
        ['rows' => $removals, 'pager' => $pager] = $this->pageOf($open);
        $requests = AccountRequest::query()->orderByRaw("status = 'new' desc")->latest('id')->limit(50)->get();
        $users = User::query()->whereKey($requests->pluck('user_id')->merge($removals->pluck('created_by')))->get()->keyBy('id');

        return view('app::admin.bin', [
            'pager' => $pager,
            'reasons' => $this->purgingId === null ? [] : Reasons::grouped(''),
            'removals' => $removals->map(fn (Removal $removal): array => [
                'id' => $removal->id,
                'label' => $removal->label,
                'kind' => $removal->kind,
                'variant' => $removal->variant,
                'reason' => Reasons::has($removal->reason_code) ? Reasons::label($removal->reason_code) : $removal->reason_code,
                'comment' => $removal->comment,
                'by' => $users->get($removal->created_by)?->name,
                'at' => $date($removal->created_at),
                'purgeAt' => $date($removal->purge_at),
            ])->all(),
            'requests' => $requests->map(fn (AccountRequest $entry): array => [
                'id' => $entry->id,
                'user' => $users->get($entry->user_id)?->name,
                'link' => $users->has($entry->user_id) ? route('admin.users', ['open' => $entry->user_id]) : null,
                'type' => $entry->type,
                'status' => $entry->status,
                'sent' => $date($entry->created_at),
                'due' => $entry->status === 'new' ? $date($entry->due_at) : null,
                'late' => $entry->status === 'new' && $entry->due_at->isPast(),
            ])->all(),
        ]);
    }
}
