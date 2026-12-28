<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ManagesCases;
use App\Livewire\Admin\Concerns\PagesResults;
use App\Models\User;
use App\Moderation\Restriction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Support\Like;

class Users extends Component
{
    use AuthorizesAdministrator, ManagesCases, PagesResults;

    protected function caseSubject(int $id): User|Group|null
    {
        return User::query()->find($id);
    }

    protected function caseTypes(): array
    {
        return Restriction::TYPES;
    }

    public function render(): View
    {
        $this->administrator();

        if ($this->managingId !== null) {
            if ($managed = User::query()->find($this->managingId)) {
                return $this->caseView($managed);
            }

            $this->managingId = null;
        }

        $needle = $this->needle();

        $query = User::query()->when($needle !== '', fn (Builder $users) => $users->where(function (Builder $match) use ($needle): void {
            Like::orWhereContains($match, 'name', $needle);
            Like::orWhereContains($match, 'email', $needle);
            (new User)->applyWirechatUsernameSearch($match, $needle);
        }))->when(Restriction::available(), fn (Builder $users) => $users->with('liveRestrictions'))->latest('id');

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
            ])->all(),
        ]);
    }
}
