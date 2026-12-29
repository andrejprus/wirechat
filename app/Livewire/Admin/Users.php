<?php

namespace App\Livewire\Admin;

use App\Admin\Avatars;
use App\Admin\Person;
use App\Admin\Refs;
use App\Admin\Role;
use App\Admin\RoleAssignment;
use App\Http\Middleware\SetLocale;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\EndsAccountSessions;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Livewire\Admin\Concerns\ManagesCases;
use App\Livewire\Admin\Concerns\RemovesAccount;
use App\Livewire\Admin\Concerns\ShowsUserCard;
use App\Models\User;
use App\Moderation\Journal;
use App\Moderation\Removal;
use App\Moderation\Restriction;
use App\Moderation\ViewerZone;
use App\Services\Account\ProfileDetails;
use App\Services\Account\ProfileOptions;
use App\Services\Admin\AccountRemoval;
use App\Services\Admin\UserDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Number;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Models\Group;

use function Illuminate\Support\defer;

class Users extends Component
{
    /** @use ListsRecords<User> */
    use AuthorizesAdministrator, EndsAccountSessions, ListsRecords, ManagesCases, RemovesAccount, ShowsUserCard {
        RemovesAccount::confirmPassword insteadof ManagesCases, ShowsUserCard;
    }

    /** A link from another administration page opens a card at once. */
    public function mount(): void
    {
        $id = $this->requestedId();

        if ($id !== null && User::query()->whereKey($id)->exists()) {
            $this->open($id);
        }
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

    protected function listKey(): string
    {
        return 'users';
    }

    protected function sorts(): array
    {
        return $this->translated('account::users.sorts', UserDirectory::SORTS);
    }

    protected function bulkActions(): array
    {
        if (! $this->administrator()->canAdminister('users.edit')) {
            return [];
        }

        return [
            'end_sessions' => ['label' => __('account::users.end_all'), 'icon' => 'logout', 'danger' => true],
            'resend_verification' => ['label' => __('account::usercard.resend_verification'), 'icon' => 'send'],
        ];
    }

    /** @param list<int|string> $ids */
    protected function bulkEndSessions(array $ids): void
    {
        $this->endSessionsOfAccounts($ids);
    }

    /**
     * Only to addresses still waiting, to whom a card would send, and no more often than it does.
     * The letters leave after the answer: hundreds of them would outlast the request.
     *
     * @param  list<int|string>  $ids
     */
    protected function bulkResendVerification(array $ids): void
    {
        $administrator = $this->administrator('users.edit');

        defer(static function () use ($administrator, $ids): void {
            if (function_exists('set_time_limit')) {
                set_time_limit(0);
            }

            foreach (User::query()->whereKey($ids)->scopes(['unverified'])->get() as $user) {
                if (Gate::forUser($administrator)->allows('edit', $user)
                    && RateLimiter::attempt('admin-mail:'.$user->getKey(), 3, static fn (): bool => true)
                    && rescue(static function () use ($user): bool {
                        $user->sendEmailVerificationNotification();

                        return true;
                    }, false)) {
                    app(Journal::class)->record($administrator, 'verification_sent', $user);
                }
            }
        });
    }

    protected function filterFields(): array
    {
        $yes = ['yes' => __('account::users.yes')];
        $profiles = ProfileDetails::available()
            ? (new User)->profile()->getRelated()->newQuery()->toBase()->distinct()->get(['country_code', 'locale'])
            : collect();

        return [
            'status' => $this->selectFilter(__('account::users.status'), $this->translated('account::users.statuses', UserDirectory::STATUSES)),
            'role' => $this->selectFilter(__('account::users.role'), ['owner' => __('account::users.owner')] + Role::query()->oldest('id')->get()->mapWithKeys(fn (Role $role): array => [$role->id => $role->label()])->all()),
            'verified' => $this->selectFilter(__('account::users.email_confirmed'), $yes + ['no' => __('account::users.no')]),
            'country' => $this->selectFilter(__('account::profile.country_code'), $profiles->pluck('country_code')->filter()->unique()->mapWithKeys(fn (string $code): array => [$code => ProfileOptions::country($code)])->sort()
                ->map(fn (string $name, string $code): string => ProfileOptions::flag($code).' '.$name)->all()),
            'language' => $this->selectFilter(__('account::profile.locale'), $profiles->pluck('locale')->filter()->unique()->mapWithKeys(fn (string $code): array => [$code => SetLocale::LOCALES[$code] ?? $code])->all()),
            ...$this->dateFilters(),
            'complaints' => $this->selectFilter(__('account::users.complaints'), ['yes' => __('account::users.has_some')]),
            'restrictions' => $this->selectFilter(__('account::users.restrictions'), ['yes' => __('account::users.has_some')]),
            'inactive' => ['label' => __('account::users.inactive_days'), 'type' => 'number'],
        ];
    }

    protected function columns(): array
    {
        return $this->translated('account::users.columns', ['id', 'status', 'email', 'username', 'role', 'country', 'language', 'groups', 'chats', 'messages', 'files', 'complaints', 'violations', 'registered', 'seen']);
    }

    /** @return Builder<User> */
    protected function listQuery(): Builder
    {
        $filters = [];

        foreach (array_keys($this->fields()) as $name) {
            $filters[$name] = $this->filterValue($name);
        }

        return app(UserDirectory::class)->query($this->needle(), $filters, $this->sorting())
            ->when(Restriction::available(), fn (Builder $users) => $users->with('liveRestrictions'));
    }

    /** @param Collection<int, User> $records */
    protected function listRows(Collection $records): array
    {
        $numbers = app(UserDirectory::class)->numbers($records->modelKeys());
        Person::prime($records->modelKeys());
        $held = Removal::held('user');
        $roles = RoleAssignment::query()->scopes(['current'])->with('role')->whereIn('user_id', $records->modelKeys())->get()->groupBy('user_id');

        $date = ViewerZone::dates(ViewerZone::of($this->administrator()), 'LL');

        return $records->map(function (User $user) use ($numbers, $held, $roles, $date): array {
            $id = (int) $user->getKey();
            $profile = $numbers['profiles']->get($id);
            $seen = $numbers['seen']->get($id);
            $count = static fn (string $name): int => (int) $numbers[$name]->get($id, 0);
            $role = $user->isAdministrator() ? __('account::users.owner')
                : ($roles->get($id)?->map(fn (RoleAssignment $held): ?string => $held->role?->label())->implode(', '));
            $status = __('account::users.statuses.'.match (true) {
                in_array($id, $held, true) => 'binned',
                $user->isBlocked() => 'blocked',
                $user->cases()->isNotEmpty() => 'limited',
                ! $user->hasVerifiedEmail() => 'unverified',
                default => 'active',
            });
            $states = [
                $user->isBlocked() ? ['label' => __('account::admin.users.blocked'), 'icon' => 'ban', 'tone' => 'danger'] : null,
                ! $user->isBlocked() && $user->cases()->isNotEmpty() ? ['label' => __('account::users.statuses.limited'), 'icon' => 'warning', 'tone' => 'warning'] : null,
                in_array($id, $held, true) ? ['label' => __('account::users.statuses.binned'), 'icon' => 'trash', 'tone' => 'danger'] : null,
                $user->hasVerifiedEmail() ? null : ['label' => __('account::admin.users.unverified'), 'icon' => 'clock', 'tone' => 'muted'],
            ];
            $badges = array_values(array_filter([
                ...($this->shows('status') ? $states : []),
                filled($role) && $this->shows('role') ? ['label' => $role, 'icon' => 'shield', 'tone' => 'accent'] : null,
            ]));

            return [
                'id' => $id,
                'title' => Person::name($user),
                'avatar' => Avatars::user($user),
                'url' => Refs::url('user', $id),
                'badges' => $badges,
                'cells' => [
                    'id' => $id,
                    'status' => $status,
                    'email' => $user->email,
                    'username' => $profile?->username ? '@'.$profile->username : null,
                    'role' => $role,
                    'country' => $profile?->country_code ? ProfileOptions::country($profile->country_code) : null,
                    'language' => $profile?->locale ? (SetLocale::LOCALES[$profile->locale] ?? $profile->locale) : null,
                    'groups' => $count('groups'),
                    'chats' => $count('chats'),
                    'messages' => $count('messages'),
                    'files' => Number::fileSize($count('bytes'), 1),
                    'complaints' => $count('complaints'),
                    'violations' => $count('violations'),
                    'registered' => $date($user->created_at),
                    'seen' => $date($seen),
                ],
                'actions' => [
                    ['label' => __('account::usercard.open'), 'icon' => 'user', 'click' => "open({$id})"],
                    ['label' => __('account::restrictions.manage'), 'icon' => 'shield', 'click' => "manage({$id})"],
                ],
            ];
        })->all();
    }

    public function render(UserDirectory $directory): View
    {
        $this->administrator();

        if ($this->managingId !== null) {
            if ($managed = User::query()->find($this->managingId)) {
                return $this->caseView($managed)->with('under', $this->cardId === null ? null : ['admin-card-step', 'closeCard']);
            }

            $this->managingId = null;
        }

        if ($this->removingId !== null) {
            if ($removed = User::query()->find($this->removingId)) {
                return $this->removalView($removed, app(AccountRemoval::class))->with('under', $this->cardId === null ? null : ['admin-card-step', 'closeCard']);
            }

            $this->removingId = null;
        }

        if ($this->cardId !== null) {
            if ($carded = User::query()->find($this->cardId)) {
                return $this->cardView($carded, $directory);
            }

            $this->cardId = null;
        }

        return $this->listView();
    }
}
