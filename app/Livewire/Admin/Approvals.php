<?php

namespace App\Livewire\Admin;

use App\Admin\Avatars;
use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ConfirmsPassword;
use App\Moderation\ViewerZone;
use App\Services\Admin\Approvals as Queue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/** Removals and permanent bans waiting for a second administrator. */
class Approvals extends Component
{
    use AuthorizesAdministrator, ConfirmsPassword;

    #[FlatInput]
    public string $password = '';

    public function dehydrate(): void
    {
        $this->password = '';
    }

    public function decide(mixed $id, mixed $approve, Queue $queue): void
    {
        $administrator = $this->administrator();
        abort_unless(is_bool($approve), 422);
        $this->confirmPassword($administrator, $this->password, 'password', 'approval_granted');
        $queue->decide($administrator, $this->recordId($id), $approve);
    }

    protected function ability(): string
    {
        return 'users.view';
    }

    public function render(): View
    {
        $administrator = $this->administrator();
        $zone = ViewerZone::of($administrator);
        $rows = DB::table('admin_approvals')->orderByRaw('decided_at is not null')->orderByDesc('id')->limit(50)->get();
        $accounts = Avatars::accounts($rows->pluck('requested_by')->merge($rows->pluck('decided_by')));

        $refs = Refs::for($this->administrator());
        $refs->prime('approval', $rows->pluck('id'));
        $refs->prime('user', $rows->pluck('requested_by')->merge($rows->pluck('decided_by')));

        return view('app::admin.approvals', ['requests' => $rows->map(fn (object $row): array => [
            'ref' => Refs::for($this->administrator())->one('approval', $row->id),
            'requester' => Refs::for($this->administrator())->one('user', $row->requested_by),
            'reviewer' => Refs::for($this->administrator())->one('user', $row->decided_by),
            'id' => $row->id,
            'kind' => __('account::approvals.kinds.'.$row->kind),
            'label' => $row->label,
            'by' => $accounts->get((int) $row->requested_by)?->name,
            'avatar' => Avatars::user($accounts->get((int) $row->requested_by)),
            'at' => Carbon::parse($row->created_at, 'UTC')->setTimezone($zone)->isoFormat('LLL'),
            'open' => $row->decided_at === null,
            'approved' => (bool) $row->approved,
            'decider' => $accounts->get((int) $row->decided_by)?->name,
            'own' => (int) $row->requested_by === (int) $administrator->getKey(),
            'allowed' => $administrator->canAdminister($row->ability),
        ])->all()]);
    }
}
