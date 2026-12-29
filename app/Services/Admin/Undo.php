<?php

namespace App\Services\Admin;

use App\Admin\SettingsCatalogue;
use App\Models\User;
use App\Moderation\AccountRequest;
use App\Moderation\AccountRequestStatus;
use App\Moderation\GroupSettings;
use App\Moderation\Journal;
use App\Moderation\JournalEntry;
use App\Moderation\MemberChange;
use App\Moderation\Removal;
use App\Moderation\Restriction;
use App\Moderation\Restrictions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Services\CountryRestrictions;

/**
 * Takes back a journal entry, for the actions where the entry says enough to do
 * that. Each goes through the same service as doing it by hand, needs the same
 * right, and only while things are still as the entry left them. Nothing that
 * sent mail, ended sessions, erased data or grants rights is taken back here.
 */
class Undo
{
    /** action => the right it needs */
    private const array RIGHTS = [
        'user_blocked' => 'users.restrict', 'user_restricted' => 'users.restrict', 'group_blocked' => 'groups.manage',
        'account_deactivate' => 'users.remove', 'account_anonymise' => 'users.remove', 'account_delete' => 'users.remove', 'group_removed' => 'groups.remove',
        'setting_changed' => 'settings.manage', 'setting_reset' => 'settings.manage', 'group_edited' => 'groups.manage',
        'member_promote' => 'groups.manage', 'member_demote' => 'groups.manage', 'member_remove' => 'groups.manage', 'member_read_only' => 'groups.manage',
        'invite_revoked' => 'groups.manage', 'request_answered' => 'users.remove',
    ];

    public function __construct(private readonly Journal $journal, private readonly Settings $settings) {}

    /** Whether the entry is of a kind that can be taken back; the state is checked when asked to. */
    public function offered(User $administrator, JournalEntry $entry): bool
    {
        $right = self::RIGHTS[$entry->action] ?? null;

        if ($right === null || $entry->result !== 'success' || ! $administrator->canAdminister($right)) {
            return false;
        }

        return match ($entry->action) {
            // A case that replaced another cannot bring the old one back.
            'user_blocked', 'user_restricted', 'group_blocked' => $entry->before === null && isset($entry->after['case']),
            // Security settings stay with their own page, which guards against locking oneself out.
            'setting_changed', 'setting_reset' => $this->settingKey($entry) !== null,
            'group_edited' => isset($entry->before['archived']),
            'member_read_only' => $entry->before === null && isset($entry->after['account']),
            default => true,
        };
    }

    /** Lifting a case asks for the password, here too. */
    public function needsPassword(JournalEntry $entry): bool
    {
        return in_array($entry->action, ['user_blocked', 'user_restricted', 'group_blocked'], true);
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, true> the entries among these that were taken back
     */
    public function undone(array $ids): array
    {
        return JournalEntry::query()->where('action', 'action_undone')->whereIn('after->entry', $ids)->get()
            ->mapWithKeys(static fn (JournalEntry $entry): array => [(int) ($entry->after['entry'] ?? 0) => true])->all();
    }

    /** False when things changed since, and nothing was done. */
    public function run(User $administrator, JournalEntry $entry): bool
    {
        abort_unless($this->offered($administrator, $entry), 403);

        return DB::transaction(function () use ($administrator, $entry): bool {
            if ($this->undone([(int) $entry->id]) !== [] || ! $this->revert($administrator, $entry)) {
                return false;
            }

            $this->journal->record($administrator, 'action_undone', $this->subject($entry), null, ['entry' => (int) $entry->id, 'action' => $entry->action]);

            return true;
        });
    }

    private function revert(User $administrator, JournalEntry $entry): bool
    {
        return match ($entry->action) {
            'user_blocked', 'user_restricted', 'group_blocked' => $this->lift($administrator, $entry),
            'account_deactivate', 'account_anonymise', 'account_delete', 'group_removed' => $this->restore($administrator, $entry),
            'setting_changed', 'setting_reset' => $this->setting($administrator, $entry),
            'group_edited' => $this->archive($entry),
            'member_promote', 'member_demote', 'member_remove' => $this->member($administrator, $entry),
            'member_read_only' => $this->writeAgain($administrator, $entry),
            'invite_revoked' => $this->invite($entry),
            'request_answered' => $this->request($entry),
            default => false,
        };
    }

    private function lift(User $administrator, JournalEntry $entry): bool
    {
        $subject = $this->subject($entry);
        $case = Restriction::query()->scopes(['unfinished'])->find($entry->after['case'] ?? 0);

        // A removal from the bin has a case of its own: restoring is what takes that back.
        $ofRemoval = $case !== null && Removal::query()->scopes(['open'])->where('subject_id', $entry->subject_id)->get()
            ->contains(static fn (Removal $removal): bool => (int) ($removal->options['case'] ?? 0) === (int) $case->getKey());

        if ($case === null || $ofRemoval || ! ($subject instanceof User || $subject instanceof Group)) {
            return false;
        }

        app(Restrictions::class)->lift($administrator, $subject, (int) $case->getKey(), null);

        return true;
    }

    private function restore(User $administrator, JournalEntry $entry): bool
    {
        $removal = Removal::query()->scopes(['open'])->find($entry->after['removal'] ?? 0);

        if ($removal === null) {
            return false;
        }

        $removal->kind === 'group' ? app(GroupRemoval::class)->restore($administrator, $removal) : app(AccountRemoval::class)->restore($administrator, $removal);

        return true;
    }

    private function settingKey(JournalEntry $entry): ?string
    {
        $key = array_key_first($entry->before ?? []);
        $definition = is_string($key) ? (SettingsCatalogue::all()[$key] ?? null) : null;

        return $definition === null || $definition['group'] === 'security' ? null : $key;
    }

    private function setting(User $administrator, JournalEntry $entry): bool
    {
        $key = (string) $this->settingKey($entry);
        $before = $entry->before[$key] ?? null;
        $after = $entry->action === 'setting_reset' ? null : ($entry->after[$key] ?? null);

        // A replaced picture is deleted: there is nothing to go back to then.
        $gone = is_string($before) && str_starts_with($key, 'interface.') && str_contains($before, '/') && ! Storage::disk('public')->exists($before);

        if ($this->settings->get($key) !== $after || $gone) {
            return false;
        }

        $before === null ? $this->settings->forget($key) : $this->settings->set($administrator, $key, $before);

        return true;
    }

    private function group(JournalEntry $entry): ?Group
    {
        $group = $this->subject($entry);

        return $group instanceof Group && $group->conversation !== null ? $group : null;
    }

    private function archive(JournalEntry $entry): bool
    {
        $group = $this->group($entry);

        if ($group === null) {
            return false;
        }

        $settings = GroupSettings::of($group);

        if ($settings->archived !== (bool) ($entry->after['archived'] ?? false)) {
            return false;
        }

        $settings->archived = (bool) $entry->before['archived'];
        $settings->save();

        return true;
    }

    private function member(User $administrator, JournalEntry $entry): bool
    {
        $group = $this->group($entry);
        $member = $group?->conversation->participants()->withoutGlobalScopes()->whereKey($entry->after['member'] ?? 0)->first();

        if ($group === null || ! $member instanceof Participant) {
            return false;
        }

        $management = app(GroupManagement::class);

        if ($entry->action === 'member_remove') {
            $account = $member->getRelationValue('participantable');

            if (! $account instanceof User || ! $member->isRemovedByAdmin() || $member->isBannedByAdmin() || $member->exited_at !== null || ! app(CountryRestrictions::class)->admits($group, $account) || ! app(AgeRestrictions::class)->admits($group, $account)) {
                return false;
            }

            $held = $this->heldBefore($group, $entry);

            // Somebody else has taken the place since: things are not as the entry left them.
            if (! $group->conversation->hasPlaceToRestore($held)) {
                return false;
            }

            $management->restoreMember($administrator, $group, $account, $held);

            if (($entry->before['role'] ?? null) === ParticipantRole::ADMIN->value) {
                $management->member($administrator, $group, $member->refresh(), MemberChange::Promote);
            }

            return true;
        }

        $admin = $entry->action === 'member_promote';

        if (! $management->isCurrent($member) || $member->isOwner() || $member->isAdmin() !== $admin) {
            return false;
        }

        $management->member($administrator, $group, $member, $admin ? MemberChange::Demote : MemberChange::Promote);

        return true;
    }

    /**
     * How many members the group may hold once this removal is taken back: those
     * it had before, and those whose earlier removals were taken back since.
     */
    private function heldBefore(Group $group, JournalEntry $entry): int
    {
        $noted = $entry->before['members'] ?? null;

        // An entry from before the number was noted: the place is free if nobody joined since.
        if (! is_int($noted)) {
            $members = $group->conversation->participants();

            return (clone $members)->where('created_at', '>', $entry->created_at)->exists() ? 0 : $members->count() + 1;
        }

        return $noted + JournalEntry::query()->where('action', 'action_undone')
            ->where('subject_type', $entry->subject_type)->where('subject_id', $entry->subject_id)->where('id', '>', $entry->id)
            ->where('after->action', 'member_remove')->where('after->entry', '<', $entry->id)->count();
    }

    private function writeAgain(User $administrator, JournalEntry $entry): bool
    {
        $group = $this->group($entry);
        $user = User::query()->find($entry->after['account']);
        $limit = $group === null || $user === null ? null
            : DB::table('group_member_limits')->where('conversation_id', $group->conversation->getKey())->where('user_id', $user->getKey())->first();

        if ($group === null || $user === null || $limit === null) {
            return false;
        }

        app(GroupManagement::class)->writeAgain($administrator, $group, $user);

        return true;
    }

    private function invite(JournalEntry $entry): bool
    {
        $invite = $this->group($entry)?->inviteLinks()->whereKey($entry->after['invite'] ?? 0)->whereNotNull('revoked_at')->first();

        return $invite !== null && $invite->forceFill(['revoked_at' => null])->save();
    }

    private function request(JournalEntry $entry): bool
    {
        $request = AccountRequest::query()->where('status', $entry->after['status'] ?? '')->find($entry->after['request'] ?? 0);

        // A later submission must not leave the owner with two open requests.
        if ($request === null || AccountRequest::query()->where('user_id', $request->user_id)->scopes(['pending'])->exists()) {
            return false;
        }

        return $request->update(['status' => AccountRequestStatus::New->value, 'handled_by' => null, 'handled_at' => null]);
    }

    private function subject(JournalEntry $entry): ?Model
    {
        if ($entry->subject_id === null) {
            return null;
        }

        return match ($entry->subject_type) {
            'user' => User::query()->find($entry->subject_id),
            'group' => Wirechat::groupModelClass()::query()->find($entry->subject_id),
            default => null,
        };
    }
}
