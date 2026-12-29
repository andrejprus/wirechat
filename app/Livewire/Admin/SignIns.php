<?php

namespace App\Livewire\Admin;

use App\Admin\Avatars;
use App\Admin\Device;
use App\Admin\Icons;
use App\Admin\Person;
use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\EndsAccountSessions;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Moderation\SignIn;
use App\Moderation\ViewerZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Support\Like;

class SignIns extends Component
{
    /** @use ListsRecords<SignIn> */
    use AuthorizesAdministrator, EndsAccountSessions, ListsRecords;

    public function render(): View
    {
        $this->administrator();

        return $this->listView(['before' => 'app::admin.sign-in-locks-slot']);
    }

    protected function ability(): string
    {
        return 'users.view';
    }

    protected function listKey(): string
    {
        return 'sign-ins';
    }

    protected function filterFields(): array
    {
        return [
            'outcome' => $this->selectFilter(__('account::moderation.columns.result'), [
                'success' => __('account::moderation.signins.success'), 'failed' => __('account::moderation.signins.failed'),
            ]),
            ...$this->dateFilters(),
        ];
    }

    protected function bulkActions(): array
    {
        return $this->administrator()->canAdminister('users.edit')
            ? ['end_sessions' => ['label' => __('account::users.end_all'), 'icon' => 'logout', 'danger' => true]] : [];
    }

    /** The sessions of the accounts behind the chosen attempts. @param list<int|string> $ids */
    protected function bulkEndSessions(array $ids): void
    {
        $this->endSessionsOfAccounts(SignIn::query()->whereKey($ids)->pluck('user_id'));
    }

    protected function columns(): array
    {
        return ['email' => __('account::records.fields.email'), 'time' => __('account::moderation.columns.time'), 'ip' => __('account::moderation.columns.ip'), 'device' => __('account::moderation.columns.device')];
    }

    /** @return Builder<SignIn> */
    protected function listQuery(): Builder
    {
        $needle = $this->needle();
        $outcome = $this->filterValue('outcome');
        $query = $this->betweenFilterDates(SignIn::query())
            ->when($outcome !== '', static fn (Builder $attempts) => $attempts->where('succeeded', $outcome === 'success'))
            ->when($needle !== '', static fn (Builder $attempts) => $attempts->where(static function (Builder $match) use ($needle): void {
                Like::orWhereContains($match, 'email', $needle);
                Like::orWhereContains($match, 'ip', $needle);
            }));

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, SignIn> $records */
    protected function listRows(Collection $records): array
    {
        $zone = ViewerZone::of($this->administrator());
        $accounts = Avatars::accounts($records->pluck('user_id'));

        $refs = Refs::for($this->administrator());

        $refs->prime('user', $records->pluck('user_id'));

        return $records->map(static function (SignIn $attempt) use ($zone, $accounts, $refs): array {
            $account = $accounts->get((int) $attempt->user_id);

            return [
                'id' => $attempt->id,
                // The address has its own column; an attempt on no account is named by its number.
                'title' => match (true) {
                    $account !== null => Person::name($account),
                    $attempt->user_id !== null => Person::unnamed((int) $attempt->user_id),
                    default => __('account::records.kinds.signin').' #'.$attempt->id,
                },
                'url' => Refs::url('signin', $attempt->id),
                'links' => array_filter([$refs->one('user', $attempt->user_id)]),
                'avatar' => Avatars::user($account),
                'badges' => [$attempt->succeeded
                    ? ['label' => __('account::moderation.signins.success'), 'icon' => Icons::value('success'), 'tone' => 'muted']
                    : ['label' => __('account::moderation.signins.failed'), 'icon' => Icons::value('failed'), 'tone' => 'danger']],
                'cells' => [
                    'email' => $attempt->email,
                    'time' => $attempt->created_at->copy()->setTimezone($zone)->isoFormat('LL LTS'),
                    'ip' => $attempt->ip,
                    'device' => Device::describe($attempt->device),
                ],
                'actions' => $account === null ? [] : [['label' => __('account::usercard.open'), 'icon' => 'open', 'href' => route('admin.users', ['open' => $account->getKey()])]],
            ];
        })->all();
    }
}
