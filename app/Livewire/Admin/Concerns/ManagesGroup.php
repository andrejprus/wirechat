<?php

namespace App\Livewire\Admin\Concerns;

use App\Admin\Avatars;
use App\Admin\Chart;
use App\Admin\Refs;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Moderation\Csv;
use App\Moderation\GroupMemberLimit;
use App\Moderation\GroupSettings;
use App\Moderation\InviteJoins;
use App\Moderation\Journal;
use App\Moderation\JournalEntry;
use App\Moderation\Reasons;
use App\Moderation\Removal;
use App\Moderation\Report;
use App\Moderation\Restriction;
use App\Moderation\ViewerZone;
use App\Services\Admin\Approvals;
use App\Services\Admin\GroupDirectory;
use App\Services\Admin\GroupManagement;
use App\Services\Admin\GroupRemoval;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Services\CountryRestrictions;
use Wirechat\Wirechat\Support\Countries;
use Wirechat\Wirechat\Support\Like;

/** The card of one group: its fields, members, invitations, requests, statistics and actions. */
trait ManagesGroup
{
    private const array TABS = ['overview', 'members', 'invites', 'requests', 'statistics'];

    /** The group whose card is open. */
    #[Locked]
    public ?int $groupId = null;

    #[FlatInput]
    public string $tab = 'overview';

    #[Locked]
    public bool $deleted = false;

    /** The group about to be removed, waiting for its confirmation. */
    #[Locked]
    public ?int $removingId = null;

    #[FlatInput]
    public string $confirmName = '';

    #[FlatInput]
    public bool $notifyMembers = false;

    /** @var array<mixed> the fields, rights and settings of the open group */
    #[FlatInput]
    public array $form = [];

    /** @var mixed an uploaded file */
    public $cover = null;

    /** @var array<mixed> the fields of the group to create */
    #[FlatInput]
    public array $create = [];

    #[FlatInput]
    public string $memberEmail = '';

    #[FlatInput]
    public string $limitUntil = '';

    #[FlatInput]
    public string $message = '';

    #[FlatInput]
    public string $mergeInto = '';

    #[FlatInput]
    public string $clearFrom = '';

    #[FlatInput]
    public string $clearTo = '';

    #[FlatInput]
    public string $rejectReason = '';

    #[Locked]
    public bool $saved = false;

    public function show(mixed $id): void
    {
        $this->administrator();

        $group = $this->group($this->recordId($id));
        $this->groupId = (int) $group->getKey();
        $this->tab = 'overview';
        $this->deleted = false;
        $this->resetListState();
        $this->fillForm($group);
    }

    public function back(): void
    {
        $this->administrator();

        $this->groupId = null;
        $this->removingId = null;
        $this->resetListState();
    }

    public function showTab(mixed $tab): void
    {
        $this->administrator();
        abort_unless(in_array($tab, self::TABS, true), 422);

        $this->tab = $tab;
        $this->saved = false;
        $this->resetListState();
        $this->resetValidation();
    }

    public function createGroup(GroupManagement $groups): void
    {
        $administrator = $this->administrator('groups.manage');
        $this->validate([
            'create.name' => ['required', 'string', 'max:120'],
            'create.owner' => ['required', 'email', 'max:255'],
            'create.type' => ['required', Rule::in(['private', 'public'])],
        ]);
        $owner = $this->account((string) $this->create['owner'], 'create.owner');

        if (! $owner->canCreateGroups()) {
            throw ValidationException::withMessages(['create.owner' => __('account::groups.manage.cannot_own')]);
        }

        $group = $groups->create($administrator, $owner, trim((string) $this->create['name']), (string) $this->create['type']);
        $this->create = [];
        $this->show($group->getKey());
    }

    public function save(GroupManagement $groups): void
    {
        $administrator = $this->administrator('groups.manage');
        $group = $this->openGroup();
        $this->validate([
            'form.name' => ['required', 'string', 'max:120'],
            'form.description' => ['nullable', 'string', 'max:500'],
            'form.type' => ['required', Rule::in(['private', 'public'])],
            'form.member_limit' => ['nullable', 'integer', 'min:2', 'max:'.Wirechat::getDefaultPanel()->getMaxGroupMembers()],
            'form.slow_mode' => ['required', Rule::in(GroupSettings::SLOW_MODES)],
            'form.lifetime' => ['required', Rule::in(GroupManagement::LIFETIMES)],
            'form.announcement' => ['nullable', 'string', 'max:500'],
            'form.tags' => ['nullable', 'string', 'max:300'],
            'form.notes' => ['nullable', 'string', 'max:5000'],
            'cover' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
        ]);
        $text = fn (string $field): ?string => trim((string) ($this->form[$field] ?? '')) ?: null;
        $flag = fn (string $field): bool => filter_var($this->form[$field] ?? false, FILTER_VALIDATE_BOOL);

        $groups->update(
            $administrator,
            $group,
            ['name' => (string) $text('name'), 'description' => $text('description'), 'type' => (string) $this->form['type']],
            array_combine(GroupManagement::RIGHTS, array_map($flag, GroupManagement::RIGHTS)),
            [
                'member_limit' => $text('member_limit') === null ? null : (int) $this->form['member_limit'],
                'slow_mode' => (int) $this->form['slow_mode'],
                'announcement' => $text('announcement'), 'tags' => $text('tags'), 'notes' => $text('notes'),
                'allow_links' => $flag('allow_links'), 'allow_files' => $flag('allow_files'), 'allow_voice' => $flag('allow_voice'),
                'archived' => $flag('archived'), 'hidden' => $flag('hidden'), 'verified' => $flag('verified'),
            ],
            (int) $this->form['lifetime'],
            $this->cover,
        );
        $this->cover = null;
        $this->saved = true;
        $this->fillForm($group->refresh());
    }

    public function addMember(GroupManagement $groups): void
    {
        $administrator = $this->administrator('groups.manage');
        $group = $this->openGroup();
        $account = $this->account($this->memberEmail, 'memberEmail');
        $this->ensureGroupLimitsAllow($group, $account, 'memberEmail');
        $groups->add($administrator, $group, $account);
        $this->memberEmail = '';
    }

    public function changeMember(mixed $id, mixed $change, GroupManagement $groups): void
    {
        $administrator = $this->administrator('groups.manage');
        abort_unless(is_string($change), 422);
        $group = $this->openGroup();
        $member = $this->member($group, $this->recordId($id));

        if (in_array($change, ['read_only', 'write'], true)) {
            $account = $member->getRelationValue('participantable');
            abort_unless($account instanceof User && ! $account->isStaff(), 422);
            abort_unless($change === 'write' || $groups->isCurrent($member), 409);

            if ($change === 'write') {
                $groups->writeAgain($administrator, $group, $account);

                return;
            }

            $this->validate(['limitUntil' => ['nullable', 'date_format:Y-m-d', 'after:today']]);
            $groups->readOnly($administrator, $group, $account,
                $this->limitUntil === '' ? null : Carbon::parse($this->limitUntil, ViewerZone::of($administrator))->endOfDay()->utc());

            return;
        }

        $reason = in_array($change, ['remove', 'ban', 'owner'], true) ? $this->confirmed($administrator, 'member_'.$change)['reason'] : null;
        $groups->member($administrator, $group, $member, $change, $reason);
        $this->resetConfirmation();
    }

    public function sendMessage(mixed $event, GroupManagement $groups): void
    {
        $administrator = $this->administrator('groups.manage');
        abort_unless(in_array($event, ['warning', 'announcement'], true), 422);
        $this->validate(['message' => ['required', 'string', 'max:2000']]);
        $groups->tell($administrator, $this->openGroup(), $event, trim($this->message));
        $this->message = '';
        $this->saved = true;
    }

    public function merge(GroupManagement $groups, GroupRemoval $removal): void
    {
        $administrator = $this->administrator('groups.remove');
        $source = $this->openGroup();
        ['reason' => $reason, 'comment' => $comment] = $this->confirmed($administrator, 'group_merged', ['mergeInto' => ['required', 'integer']]);
        $target = $this->groups()->find((int) $this->mergeInto);

        if ($target === null || $target->is($source)) {
            throw ValidationException::withMessages(['mergeInto' => __('account::groups.manage.no_target')]);
        }

        // The source goes to the bin, so nobody may be left behind for their country.
        $refused = $groups->refusedByCountry($source, $target);
        if ($refused > 0) {
            throw ValidationException::withMessages(['mergeInto' => __('wirechat::countries.merge_refused', ['count' => $refused])]);
        }

        $refused = $groups->refusedByAge($source, $target);
        if ($refused > 0) {
            throw ValidationException::withMessages(['mergeInto' => __('wirechat::age.merge_refused', ['count' => $refused])]);
        }

        // The source is removed like any other group, so its name is asked for too.
        $this->checkName($source);
        app(Approvals::class)->hold($administrator, 'group_merge', 'groups.remove', $this->title($source).' -> '.$this->title($target),
            ['group' => $source->getKey(), 'into' => $target->getKey(), 'reason' => $reason, 'comment' => $comment]);
        DB::transaction(function () use ($groups, $removal, $administrator, $source, $target, $reason, $comment): void {
            $groups->moveMembers($administrator, $source, $target);
            $removal->start($administrator, $source, $reason, $comment, false);
        });
        $this->confirmName = '';
        $this->resetConfirmation();
        $this->mergeInto = '';
        $this->show($target->getKey());
    }

    public function clearMessages(GroupManagement $groups): void
    {
        $administrator = $this->administrator('groups.remove');
        $group = $this->openGroup();
        ['reason' => $reason, 'comment' => $comment] = $this->confirmed($administrator, 'group_cleared', [
            'clearFrom' => ['required', 'date_format:Y-m-d'],
            'clearTo' => ['required', 'date_format:Y-m-d', 'after_or_equal:clearFrom'],
        ]);
        $zone = ViewerZone::of($administrator);
        $groups->clear($administrator, $group, Carbon::parse($this->clearFrom, $zone)->startOfDay()->utc(), Carbon::parse($this->clearTo, $zone)->endOfDay()->utc(), $reason, $comment);
        $this->reset('clearFrom', 'clearTo');
        $this->resetConfirmation();
        $this->saved = true;
    }

    public function revokeInvite(mixed $id): void
    {
        $administrator = $this->administrator('groups.manage');
        $group = $this->openGroup();
        $invite = $group->inviteLinks()->findOrFail($this->recordId($id));
        $invite->forceFill(['revoked_at' => now()])->save();
        app(Journal::class)->record($administrator, 'invite_revoked', $group, null, ['invite' => $invite->getKey()]);
    }

    public function decideRequest(mixed $id, mixed $decision): void
    {
        $administrator = $this->administrator('groups.manage');
        abort_unless(in_array($decision, ['approve', 'reject'], true), 422);
        $group = $this->openGroup();
        $request = $group->pendingJoinRequests()->findOrFail($this->recordId($id));

        DB::transaction(function () use ($administrator, $group, $request, $decision): void {
            if ($decision === 'approve') {
                $requester = $request->requester;
                abort_unless($requester instanceof User, 404);
                $this->ensureGroupLimitsAllow($group, $requester, 'rejectReason');
                // Adding accepts the pending request.
                $group->conversation->addParticipant($requester, undoAdminRemovalAction: true, reviewedBy: $administrator);
            } else {
                $this->validate(['rejectReason' => ['nullable', 'string', 'max:500']]);
                $request->forceFill(['data' => ($request->data ?? []) + ['rejected_reason' => trim($this->rejectReason) ?: null]]);
                $request->dismiss($administrator);
            }

            app(Journal::class)->record($administrator, 'request_'.$decision, $group, null, ['request' => $request->getKey()]);
        });
        $this->rejectReason = '';
    }

    /** Fields, members and statistics. No message text. */
    public function exportGroup(GroupDirectory $directory): StreamedResponse
    {
        $this->administrator();
        $group = $this->openGroup();
        $statistics = $directory->statistics($group, ViewerZone::of($this->administrator()));
        $members = $group->conversation->participants()->with('participantable')->get();

        $rows = [
            [__('account::groups.columns.id'), $group->getKey()],
            [__('account::groups.fields.name'), $group->name],
            [__('account::groups.fields.description'), $group->description],
        ];

        foreach ($members as $member) {
            $account = $member->getRelationValue('participantable');
            $rows[] = [__('account::admin.roles.'.$member->role->value), $account?->getAttribute('name'), $account?->getAttribute('email'), $member->created_at?->toIso8601String()];
        }

        foreach ($statistics['perDay'] as $day => $total) {
            $rows[] = [$day, $total, $statistics['members'][$day], $statistics['left'][$day]];
        }

        return Csv::download('group-'.$group->getKey().'.csv', ['', '', '', ''], $rows);
    }

    public function askRemove(mixed $id): void
    {
        $this->administrator('groups.remove');
        $this->removingId = (int) $this->group($this->recordId($id))->getKey();
        $this->deleted = false;
        $this->confirmName = '';
        $this->notifyMembers = false;
        $this->resetConfirmation();
    }

    public function cancelRemove(): void
    {
        $this->administrator();
        $this->removingId = null;
        $this->resetConfirmation();
    }

    public function remove(GroupRemoval $removal): void
    {
        $administrator = $this->administrator('groups.remove');
        $group = $this->group((int) $this->removingId);

        $this->checkName($group);
        ['reason' => $reason, 'comment' => $comment] = $this->confirmed($administrator, 'group_removed');
        $removal->start($administrator, $group, $reason, $comment, $this->notifyMembers);

        $this->removingId = null;
        $this->groupId = null;
        $this->deleted = true;
        $this->resetConfirmation();
    }

    /** @param array<int, string> $ids */
    public function bulkArchive(array $ids): void
    {
        $this->setArchived($ids, true);
    }

    /** @param array<int, string> $ids */
    public function bulkUnarchive(array $ids): void
    {
        $this->setArchived($ids, false);
    }

    /** @param array<int, string> $ids */
    private function setArchived(array $ids, bool $archived): void
    {
        $administrator = $this->administrator('groups.manage');

        foreach ($this->groups()->whereKey($ids)->get() as $group) {
            $settings = GroupSettings::of($group);

            if ($settings->archived === $archived) {
                continue;
            }

            $settings->archived = $archived;
            $settings->save();
            app(Journal::class)->record($administrator, 'group_edited', $group, ['archived' => ! $archived], ['fields' => ['archived'], 'archived' => $archived]);
        }
    }

    private function checkName(Group $group): void
    {
        if (trim($this->confirmName) !== $this->title($group)) {
            throw ValidationException::withMessages(['confirmName' => __('account::groups.removal.wrong_name')]);
        }
    }

    private function listingMembers(): bool
    {
        return $this->groupId !== null && $this->tab === 'members';
    }

    private function resetListState(): void
    {
        $this->reset('search', 'filters', 'selected', 'sort', 'hidden');
        $this->page = 1;
    }

    /** An administrator does not get around the countries or the minimum age of a group. */
    private function ensureGroupLimitsAllow(Group $group, User $account, string $field): void
    {
        foreach ([app(CountryRestrictions::class), app(AgeRestrictions::class)] as $restrictions) {
            if (! $restrictions->admits($group, $account)) {
                throw ValidationException::withMessages([$field => $restrictions->refusal($account)]);
            }
        }
    }

    private function openGroup(): Group
    {
        return $this->group((int) $this->groupId);
    }

    private function member(Group $group, int $id): Participant
    {
        return Wirechat::participantModelClass()::query()->withoutGlobalScopes()->with('participantable')
            ->where('conversation_id', $group->conversation_id)->findOrFail($id);
    }

    private function account(string $email, string $field): User
    {
        $user = User::query()->whereRaw('lower(email) = ?', [mb_strtolower(trim($email))])->first();

        return $user ?? throw ValidationException::withMessages([$field => __('account::groups.manage.no_account')]);
    }

    private function fillForm(Group $group): void
    {
        $settings = GroupSettings::of($group);
        $this->form = [
            'name' => (string) $group->name,
            'description' => (string) $group->description,
            'type' => $group->type->value,
            'lifetime' => (int) $group->conversation->disappearing_duration,
            'member_limit' => (string) $settings->member_limit,
            'slow_mode' => $settings->slow_mode,
            'announcement' => (string) $settings->announcement,
            'tags' => (string) $settings->tags,
            'notes' => (string) $settings->notes,
        ];

        foreach (GroupManagement::RIGHTS as $right) {
            $this->form[$right] = (bool) $group->getAttribute($right);
        }

        foreach (['allow_links', 'allow_files', 'allow_voice', 'archived', 'hidden', 'verified'] as $field) {
            $this->form[$field] = (bool) $settings->getAttribute($field);
        }
    }

    /** @return Builder<covariant Model> */
    private function memberQuery(): Builder
    {
        $group = $this->openGroup();
        $state = $this->filterValue('member_state');
        $needle = $this->needle();
        $query = Wirechat::participantModelClass()::query()->withoutGlobalScopes()->with('participantable', 'actions')
            ->where('conversation_id', $group->conversation_id)
            ->when($this->filterValue('member_role') !== '', fn (Builder $members) => $members->where('role', $this->filterValue('member_role')))
            ->when($needle !== '', static fn (Builder $members) => $members->whereHasMorph('participantable', [User::class], static fn (Builder $users) => $users->scopes(['nameOrEmailContains' => [$needle]])));

        match ($state) {
            'current' => $query->scopes(['staying'])->whereDoesntHave('actions', static fn (Builder $actions) => $actions->scopes(['removedByAdmin'])),
            'left' => $query->scopes(['exited']),
            'removed' => $query->whereHas('actions', static fn (Builder $actions) => $actions->scopes(['removedByAdmin'])),
            'banned' => $query->whereHas('actions', static fn (Builder $actions) => $actions->scopes(['bans'])),
            'limited' => $query->where('participantable_type', (new User)->getMorphClass())->whereIn('participantable_id', GroupMemberLimit::query()->where('conversation_id', $group->conversation_id)
                ->scopes(['inForce'])->select('user_id')),
            default => null,
        };
        $this->betweenFilterDates($query);

        return $this->sorting() === 'newest' ? $query->latest('id') : $query->oldest('id');
    }

    /**
     * @param  Collection<int, Model>  $records
     * @return list<array<string, mixed>>
     */
    private function memberRows(Collection $records): array
    {
        $group = $this->openGroup();
        $zone = ViewerZone::of($this->administrator());
        $date = ViewerZone::dates($zone, 'LL');
        $limits = GroupMemberLimit::query()->where('conversation_id', $group->conversation_id)
            ->scopes(['inForce'])->get()->keyBy('user_id');
        $adds = DB::table('group_member_adds')->whereIn('participant_id', $records->modelKeys())->pluck('added_by', 'participant_id');
        $links = InviteJoins::available() ? DB::table('group_member_invites')->whereIn('participant_id', $records->modelKeys())->get()->keyBy('participant_id') : collect();
        $person = static fn (mixed $link): mixed => $link?->invited_by_type === (new User)->getMorphClass() ? $link->invited_by_id : null;
        $adders = Avatars::accounts($adds->values()->merge($links->map($person)->values()));
        Refs::for($this->administrator())->prime('invite', $links->pluck('invite_id'));
        Refs::for($this->administrator())->prime('user', $links->map($person)->values());
        $canManage = $this->administrator()->canAdminister('groups.manage');

        Refs::for($this->administrator())->prime('user', $records->map(static fn (Model $member): mixed => $member->getAttribute('actions')?->first()?->getAttribute('actor_id')));

        return $records->map(function (Model $record) use ($date, $limits, $adds, $adders, $links, $person, $canManage): array {
            abort_unless($record instanceof Participant, 404);
            $member = $record;
            $id = (int) $member->getKey();
            $account = $member->getRelationValue('participantable');
            $account = $account instanceof User ? $account : null;
            $removal = $member->removedByAdminAction();
            $banned = $member->isBannedByAdmin();
            $limit = $account === null ? null : $limits->get($account->getKey());
            $status = __('account::groups.member_states.'.match (true) {
                $banned => 'banned', $removal !== null => 'removed', $member->exited_at !== null => 'left', default => 'current',
            });
            $role = __('account::admin.roles.'.$member->role->value);
            $current = ! $banned && $removal === null && $member->exited_at === null;
            $remover = $removal?->getRelationValue('actor');
            $button = static fn (string $change, string $icon, bool $danger = false): array => ['label' => __('account::groups.member_actions.'.$change), 'icon' => $icon, 'click' => "changeMember({$id}, '{$change}')", 'danger' => $danger,
                'confirm' => $danger || $change === 'owner' ? __('account::groups.member_actions.'.$change).'?' : null];

            $actions = [];

            if ($canManage) {
                if ($current) {
                    if ($member->role->value !== 'owner') {
                        $actions[] = $button($member->role->value === 'admin' ? 'demote' : 'promote', 'shield');
                        $actions[] = $button('owner', 'user');
                        $actions[] = $button('remove', 'user-minus', true);
                        $actions[] = $button('ban', 'ban', true);
                    }

                    if ($account !== null && ! $account->isStaff()) {
                        $actions[] = $limit === null ? $button('read_only', 'lock') : $button('write', 'unlock');
                    }
                } elseif ($banned) {
                    $actions[] = $button('unban', 'unlock');
                }
            }

            if ($account !== null) {
                $actions[] = ['label' => __('account::usercard.open'), 'icon' => 'user', 'href' => route('admin.users', ['open' => $account->getKey()])];
            }

            return [
                'id' => $id,
                'title' => $account === null ? __('account::admin.groups.deleted_account') : $account->name,
                'url' => $account === null || ! $this->administrator()->canAdminister('users.view') ? null : Refs::url('user', $account->getKey()),
                'links' => array_values(array_filter([
                    $remover instanceof User ? Refs::for($this->administrator())->one('user', $remover->getKey()) : null,
                    Refs::for($this->administrator())->one('invite', $links->get($id)?->invite_id),
                    Refs::for($this->administrator())->one('user', $person($links->get($id))),
                ])),
                'subtitle' => $role.' · '.$status,
                'avatar' => Avatars::user($account),
                'badges' => $limit === null ? [] : [['label' => __('account::restrictions.types.read_only'), 'icon' => 'lock', 'tone' => 'warning']],
                'cells' => [
                    'email' => $account?->email,
                    'role' => $role,
                    'member_status' => $status,
                    'joined' => $date($member->created_at),
                    'added_by' => $adders->get((int) $adds->get($id))?->name,
                    // Joins from before this was remembered cannot be told apart.
                    'invited_by' => match (true) {
                        $links->has($id) => $adders->get((int) $person($links->get($id)))->name ?? __('account::system.unknown'),
                        $adds->has($id) || $member->role->value === 'owner' => null,
                        default => __('account::system.unknown'),
                    },
                    'left' => $date($member->exited_at ?? $removal?->created_at),
                    'removed_by' => $remover instanceof Participant ? $remover->getRelationValue('participantable')?->getAttribute('name') : $remover?->getAttribute('name'),
                    'limit' => $limit === null ? null : ($limit->ends_at === null ? __('account::restrictions.forever') : $date($limit->ends_at)),
                ],
                'actions' => $actions,
            ];
        })->all();
    }

    private function groupView(Group $group): View
    {
        $administrator = $this->administrator();
        $zone = ViewerZone::of($administrator);
        $date = ViewerZone::dates($zone);
        $tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'overview';
        $data = [
            'group' => ['id' => (int) $group->getKey(), 'name' => $this->title($group), 'avatar' => Avatars::group($group)],
            'tab' => $tab,
            'tabs' => [
                'overview' => ['info', __('account::groups.tabs.overview')],
                'members' => ['users', __('account::groups.tabs.members')],
                'invites' => ['link', __('account::groups.tabs.invites')],
                'requests' => ['inbox', __('account::groups.requests.title')],
                'statistics' => ['chart', __('account::groups.tabs.statistics')],
            ],
            'canManage' => $administrator->canAdminister('groups.manage'),
            'canRemove' => $administrator->canAdminister('groups.remove'),
            'reasons' => Reasons::grouped(''),
        ];

        if ($tab === 'members') {
            return $this->listView($data + ['before' => 'app::admin.member-confirm']);
        }

        if ($tab === 'invites' || $tab === 'requests') {
            return $this->listView($data + ['before' => 'app::admin.group-links-head']);
        }

        if ($tab === 'statistics') {
            $statistics = app(GroupDirectory::class)->statistics($group, $zone);
            $label = static fn (array $values, callable $name): array => collect($values)->mapWithKeys(static fn (mixed $value, mixed $key): array => [$name($key) => $value])->all();
            $files = $label($statistics['files'], static fn (string $kind): string => __('account::users.file_kinds.'.$kind));
            $written = array_map(static fn (array $kind): string => $kind[0].' · '.Number::fileSize($kind[1], 1), $files);
            $data['charts'] = [
                Chart::of(__('account::groups.statistics.members'), $statistics['members'], 'line'),
                Chart::of(__('account::groups.statistics.left'), $statistics['left']),
                Chart::of(__('account::groups.statistics.per_day'), $statistics['perDay']),
                Chart::of(__('account::groups.statistics.per_hour'), $label($statistics['perHour'], static fn (int $hour): string => sprintf('%02d:00', $hour))),
                Chart::of(__('account::groups.statistics.languages'), $label($statistics['languages'], static fn (string $code): string => SetLocale::LOCALES[$code] ?? $code), 'bar'),
                Chart::of(__('account::groups.statistics.space'), array_map(static fn (array $kind): int => $kind[1], $files), 'bar', $written),
            ];
            $refs = Refs::for($administrator);
            $refs->prime('user', array_map(static fn (array $entry): mixed => $entry['user']?->getKey(), $statistics['active']));
            $data['active'] = array_map(static fn (array $entry): array => ['ref' => $refs->one('user', $entry['user']?->getKey()), 'name' => $entry['user']?->name, 'avatar' => Avatars::user($entry['user']), 'total' => $entry['total']], $statistics['active']);
            $data['files'] = $written;
            $data['space'] = Number::fileSize(array_sum(array_column($statistics['files'], 1)), 1);
            $data['risks'] = $label($statistics['risks'], static fn (string $risk): string => __('account::groups.statistics.risks.'.$risk));

            return view('app::admin.group', $data);
        }

        $data['facts'] = array_filter([
            'ID' => $group->getKey(),
            __('account::groups.columns.created') => $date($group->created_at),
            __('account::groups.columns.activity') => $date(Wirechat::messageModelClass()::query()->withoutGlobalScopes()->where('conversation_id', $group->conversation_id)->max('created_at')),
            __('account::groups.fields.link') => ($link = $group->inviteLinks()->scopes(['unrevoked'])->latest('is_primary')->first()) === null
                ? __('account::users.no') : route(Wirechat::getDefaultPanel()->generateRouteName('invite.show'), ['token' => $link->token]),
            __('wirechat::countries.title') => app(CountryRestrictions::class)->enabled()
                ? (Countries::names($group->allowedCountries()) ?: __('wirechat::countries.everyone')) : null,
            __('wirechat::age.title') => app(AgeRestrictions::class)->enabled()
                ? ($group->minimumAge() === null ? __('wirechat::age.none') : __('wirechat::age.option', ['age' => $group->minimumAge()])) : null,
        ] + ($data['canManage'] ? [] : $this->readOnlyFacts($group)), filled(...));
        $refs = Refs::for($administrator);
        $owner = $group->conversation->participants()->where('role', ParticipantRole::OWNER)->first()?->getRelationValue('participantable');
        $data['owner'] = $refs->one('user', $owner instanceof User ? $owner->getKey() : null);
        $data['conversation'] = $refs->one('conversation', $group->conversation_id);
        $data['records'] = array_filter([
            __('account::records.related.cases') => array_values($refs->many('case', Restriction::query()->where('subject_type', 'group')->where('subject_id', $group->getKey())->latest('id')->limit(15)->pluck('id'))),
            __('account::records.related.reports') => array_values($refs->many('report', Report::query()->where('reported_group_id', $group->getKey())->latest('id')->limit(15)->pluck('id'))),
            __('account::removal.nav') => $administrator->canAdminister('users.view')
                ? array_values($refs->many('removal', Removal::query()->scopes(['ofKind' => ['group']])->where('subject_id', $group->getKey())->latest('id')->limit(5)->pluck('id'))) : [],
        ]);
        $data['rights'] = GroupManagement::RIGHTS;
        $data['slowModes'] = GroupSettings::SLOW_MODES;
        $data['lifetimes'] = GroupManagement::LIFETIMES;
        $data['maxMembers'] = Wirechat::getDefaultPanel()->getMaxGroupMembers();
        $history = JournalEntry::query()->where('subject_type', 'group')->where('subject_id', $group->getKey())->latest('id')->limit(15)->get();
        $refs->prime('entry', $history->modelKeys());
        $refs->prime('user', $history->pluck('actor_id'));
        $data['history'] = $history
            ->map(static fn (JournalEntry $entry): array => ['time' => $date($entry->created_at), 'ref' => $refs->one('entry', $entry->id), 'by' => $refs->one('user', $entry->actor_id), 'actor' => $entry->actor_label])->all();

        return view('app::admin.group', $data);
    }

    /** @return array<string, string|null> what the form holds, for whoever may only look */
    private function readOnlyFacts(Group $group): array
    {
        $settings = GroupSettings::query()->where('conversation_id', $group->conversation_id)->first();
        $yes = static fn (mixed $on): string => __($on ? 'account::users.yes' : 'account::users.no');
        $facts = [
            __('account::groups.fields.name') => (string) $group->name,
            __('account::groups.fields.description') => (string) $group->description,
            __('account::groups.columns.type') => __('account::groups.states.'.($group->isPublic() ? 'public' : 'private')),
            __('account::usercard.tags') => $settings?->tags,
            __('account::restrictions.note') => $settings?->notes,
        ];

        foreach (['verified', 'hidden', 'archived'] as $flag) {
            $facts[__('account::groups.fields.'.$flag)] = $yes($settings?->{$flag});
        }

        return $facts;
    }
}
