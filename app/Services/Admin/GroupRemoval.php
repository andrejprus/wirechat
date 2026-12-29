<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Moderation\ApprovalKind;
use App\Moderation\GroupNotice;
use App\Moderation\Journal;
use App\Moderation\RecipientLocale;
use App\Moderation\Removal;
use App\Moderation\RemovalVariant;
use App\Moderation\Restrictions;
use App\Moderation\RestrictionType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\DeleteConversationJob;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Support\LiveUpdates;

/**
 * A removed group is closed at once and waits in the bin, where it can be
 * restored until it is purged.
 */
class GroupRemoval
{
    public function __construct(
        private readonly LiveUpdates $updates,
        private readonly Journal $journal,
        private readonly Restrictions $restrictions,
    ) {}

    public function start(User $administrator, Group $group, string $reason, ?string $comment, bool $notify): Removal
    {
        abort_if($group->conversation === null, 404);
        abort_if(Removal::query()->scopes(['open'])->scopes(['ofKind' => ['group']])->where('subject_id', $group->getKey())->exists(), 409);

        app(Approvals::class)->hold($administrator, ApprovalKind::GroupRemove->value, 'groups.remove', (string) $group->name,
            ['group' => $group->getKey(), 'reason' => $reason, 'comment' => $comment, 'notify' => $notify]);

        $removal = DB::transaction(function () use ($administrator, $group, $reason, $comment): Removal {
            $case = $this->restrictions->restrict($administrator, $group, [
                'type' => RestrictionType::Closed->value, 'reason_code' => $reason, 'comment' => $comment, 'appealable' => false,
            ]);
            $removal = Removal::query()->create([
                'kind' => 'group',
                'subject_id' => $group->getKey(),
                'label' => Str::limit((string) $group->name, 500, '') ?: '#'.$group->getKey(),
                'variant' => RemovalVariant::Delete->value,
                'reason_code' => $reason,
                'comment' => $comment,
                'options' => ['case' => $case->getKey()],
                'created_by' => $administrator->getKey(),
                'purge_at' => now()->addDays(Removal::DAYS),
            ]);
            $this->journal->record($administrator, 'group_removed', $group, null, ['removal' => $removal->getKey()], $reason);

            return $removal;
        });

        $this->announce($group);

        if ($notify) {
            foreach ($this->members($group) as $member) {
                rescue(fn () => $member->notify((new GroupNotice($group, 'removed', $reason, $comment))->locale(RecipientLocale::of($member))));
            }
        }

        return $removal;
    }

    public function restore(User $administrator, Removal $removal): void
    {
        abort_unless($removal->kind === 'group' && $removal->restored_at === null && $removal->purged_at === null, 409);
        $group = $this->find($removal->subject_id);
        abort_if($group === null, 404);

        DB::transaction(function () use ($administrator, $removal, $group): void {
            $this->restrictions->lift($administrator, $group, (int) ($removal->options['case'] ?? 0), null);
            $removal->update(['restored_at' => now(), 'restored_by' => $administrator->getKey()]);
            $this->journal->record($administrator, 'group_restored', $group, null, ['removal' => $removal->getKey()]);
        });

        $this->announce($group);
    }

    /**
     * Irreversible: the package's own deletion. Messages, files, members, invite
     * links and join requests go with the conversation.
     */
    public function purge(Removal $removal, ?User $administrator = null, ?string $reason = null, ?string $comment = null): void
    {
        if ($removal->kind !== 'group' || $removal->restored_at !== null || $removal->purged_at !== null) {
            return;
        }

        $group = $this->find($removal->subject_id);
        $conversation = $group?->conversation;

        if ($group !== null && $conversation !== null) {
            $this->announce($group);
        }

        DB::transaction(function () use ($removal, $administrator, $group, $conversation, $reason, $comment): void {
            $removal->update(['purged_at' => now(), 'purged_by' => $administrator?->getKey()]);

            if ($group === null || $conversation === null) {
                return;
            }

            if ($administrator !== null) {
                $this->journal->record($administrator, 'group_deleted', $group, ['members' => $conversation->participants()->count()], $comment === null ? null : ['comment' => $comment], $reason ?? $removal->reason_code);
            }

            DeleteConversationJob::dispatchSync($conversation, Wirechat::getDefaultPanel()->getId());
        });
    }

    private function find(int $id): ?Group
    {
        return Wirechat::groupModelClass()::query()->whereHas('conversation')->find($id);
    }

    /** @return list<User> The current members who are accounts of this application. */
    private function members(Group $group): array
    {
        return $group->conversation->participants()->with('participantable')->get()
            ->map(static fn ($participant) => $participant->getRelationValue('participantable'))
            ->whereInstanceOf(User::class)->values()->all();
    }

    /** Tells the open chat lists to read the group again. */
    private function announce(Group $group): void
    {
        $conversation = $group->conversation;
        $this->updates->conversation($conversation, $conversation->getKey(), 'info');

        foreach ($conversation->participants()->get() as $participant) {
            $this->updates->participant($conversation, $participant->participantable_type, $participant->participantable_id, $conversation->getKey(), 'membership');
        }
    }
}
