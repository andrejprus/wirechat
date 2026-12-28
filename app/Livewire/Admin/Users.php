<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\PagesResults;
use App\Models\User;
use App\Services\Admin\UserBlocking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Support\Like;

class Users extends Component
{
    use AuthorizesAdministrator, PagesResults;

    public function block(mixed $id, UserBlocking $blocking): void
    {
        $administrator = $this->administrator();

        $blocking->block($administrator, User::query()->findOrFail($this->recordId($id)));
    }

    public function unblock(mixed $id, UserBlocking $blocking): void
    {
        $this->administrator();

        $blocking->unblock(User::query()->findOrFail($this->recordId($id)));
    }

    public function render(): View
    {
        $viewer = $this->administrator();
        $needle = $this->needle();

        $query = User::query()->when($needle !== '', fn (Builder $users) => $users->where(function (Builder $match) use ($needle): void {
            Like::orWhereContains($match, 'name', $needle);
            Like::orWhereContains($match, 'email', $needle);
            (new User)->applyWirechatUsernameSearch($match, $needle);
        }))->latest('id');

        ['rows' => $users, 'pager' => $pager] = $this->pageOf($query);

        return view('app::admin.users', [
            'pager' => $pager,
            'users' => $users->map(fn (User $user): array => [
                'id' => $user->getKey(),
                'name' => $user->name,
                'email' => $user->email,
                'administrator' => $user->isAdministrator(),
                'blocked' => $user->isBlocked(),
                'unverified' => ! $user->hasVerifiedEmail(),
                'blockable' => ! $user->is($viewer) && ! $user->isAdministrator(),
            ])->all(),
        ]);
    }
}
