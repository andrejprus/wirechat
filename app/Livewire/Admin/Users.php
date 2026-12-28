<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ManagesCases;
use App\Livewire\Admin\Concerns\PagesResults;
use App\Livewire\Admin\Concerns\RemovesAccount;
use App\Livewire\Admin\Concerns\ShowsUserCard;
use App\Models\User;
use App\Moderation\Csv;
use App\Moderation\Restriction;
use App\Services\Admin\AccountRemoval;
use App\Services\Admin\UserDirectory;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Models\Group;

class Users extends Component
{
    use AuthorizesAdministrator, ManagesCases, PagesResults, RemovesAccount, ShowsUserCard {
        RemovesAccount::confirmPassword insteadof ManagesCases;
    }

    #[FlatInput]
    public string $sort = 'newest';

    #[FlatInput]
    public string $filter = 'all';

    #[FlatInput]
    public int $perPage = 20;

    /** A link from another administration page opens a card at once. */
    public function mount(): void
    {
        $id = filter_var(request()->query('open'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id !== false && User::query()->whereKey($id)->exists()) {
            $this->open($id);
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['sort', 'filter', 'perPage'], true)) {
            $this->page = 1;
        }
    }

    /** Everything the search and the filter show, not only this page. */
    public function export(UserDirectory $directory): StreamedResponse
    {
        $this->administrator();
        $query = $directory->query($this->needle(), $this->filter, $this->sort);

        $rows = (static function () use ($query, $directory) {
            foreach ($query->get()->chunk(200) as $chunk) {
                $numbers = $directory->numbers($chunk->modelKeys());

                foreach ($chunk as $user) {
                    $profile = $numbers['profiles']->get($user->getKey());

                    yield [$user->getKey(), $user->name, $profile?->username, $user->email, $profile?->country_code, $profile?->locale,
                        (int) $numbers['groups']->get($user->getKey(), 0), (int) $numbers['chats']->get($user->getKey(), 0), (int) $numbers['messages']->get($user->getKey(), 0),
                        $user->created_at?->toIso8601String(), $numbers['seen']->get($user->getKey())];
                }
            }
        })();

        return Csv::download('users.csv', ['ID', __('app::auth.fields.name'), __('account::profile.username'), __('app::auth.fields.email'),
            __('account::profile.country_code'), __('account::profile.locale'), __('account::admin.nav.groups'), __('account::admin.statistics.conversations'),
            __('account::admin.statistics.messages'), __('account::usercard.registered'), __('account::usercard.last_sign_in')], $rows);
    }

    protected function caseSubject(int $id): User|Group|null
    {
        return User::query()->find($id);
    }

    protected function caseTypes(): array
    {
        return Restriction::TYPES;
    }

    protected function ability(): string
    {
        return 'users.view';
    }

    public function render(UserDirectory $directory): View
    {
        $this->administrator();

        if ($this->managingId !== null) {
            if ($managed = User::query()->find($this->managingId)) {
                return $this->caseView($managed);
            }

            $this->managingId = null;
        }

        if ($this->removingId !== null) {
            if ($removed = User::query()->find($this->removingId)) {
                return $this->removalView($removed, app(AccountRemoval::class));
            }

            $this->removingId = null;
        }

        if ($this->cardId !== null) {
            if ($carded = User::query()->find($this->cardId)) {
                return $this->cardView($carded, $directory);
            }

            $this->cardId = null;
        }

        $sort = in_array($this->sort, UserDirectory::SORTS, true) ? $this->sort : 'newest';
        $filter = in_array($this->filter, UserDirectory::FILTERS, true) ? $this->filter : 'all';
        $query = $directory->query($this->needle(), $filter, $sort)
            ->when(Restriction::available(), fn ($users) => $users->with('liveRestrictions'));

        ['rows' => $users, 'pager' => $pager] = $this->pageOf($query, in_array($this->perPage, UserDirectory::PAGE_SIZES, true) ? $this->perPage : 20);
        $numbers = $directory->numbers($users->modelKeys());

        return view('app::admin.users', [
            'pager' => $pager,
            'sorts' => UserDirectory::SORTS,
            'filters' => UserDirectory::FILTERS,
            'sizes' => UserDirectory::PAGE_SIZES,
            'users' => $users->map(function (User $user) use ($numbers): array {
                $profile = $numbers['profiles']->get($user->getKey());
                $seen = $numbers['seen']->get($user->getKey());

                return [
                    'id' => $user->getKey(),
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $profile?->username,
                    'place' => implode(' · ', array_filter([$profile?->country_code, $profile?->locale])),
                    'groups' => (int) $numbers['groups']->get($user->getKey(), 0),
                    'chats' => (int) $numbers['chats']->get($user->getKey(), 0),
                    'messages' => (int) $numbers['messages']->get($user->getKey(), 0),
                    'registered' => $user->created_at?->isoFormat('LL'),
                    'seen' => $seen === null ? null : Carbon::parse($seen, 'UTC')->isoFormat('LL'),
                    'administrator' => $user->isAdministrator(),
                    'blocked' => $user->isBlocked(),
                    'unverified' => ! $user->hasVerifiedEmail(),
                ];
            })->all(),
        ]);
    }
}
