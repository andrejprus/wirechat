<?php

namespace App\Services\Admin;

use App\Admin\Approval;
use App\Models\User;
use App\Moderation\ApprovalKind;
use App\Moderation\Journal;
use App\Moderation\Restrictions;
use App\Moderation\SubjectType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * With several administrators, removals and permanent bans can be made to wait
 * for a second one. Off unless switched on. Registered as a scoped instance.
 */
class Approvals
{
    private bool $granted = false;

    public function __construct(
        private readonly Settings $settings,
        private readonly Alerts $alerts,
        private readonly Journal $journal,
    ) {}

    public function required(string $ability): bool
    {
        // Alone, there is nobody to ask.
        return ! $this->granted && $this->settings->get('security.second_approval', false)
            && Schema::hasTable('admin_approvals') && $this->alerts->staff($ability)->count() > 1;
    }

    /**
     * Call outside any transaction, so the request is kept when the action stops.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ValidationException when the action now waits for a second administrator
     */
    public function hold(User $administrator, string $kind, string $ability, string $label, array $payload): void
    {
        if (! $this->required($ability)) {
            return;
        }

        DB::table('admin_approvals')->insert([
            'kind' => $kind, 'ability' => $ability, 'label' => Str::limit($label, 500, ''),
            'payload' => Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR)), 'requested_by' => $administrator->getKey(), 'created_at' => now(),
        ]);
        $message = __('account::approvals.queued');

        // Shown under the password field of whichever form asked.
        throw ValidationException::withMessages(['confirmSecret' => $message, 'password' => $message]);
    }

    public function decide(User $approver, int $id, bool $approve): void
    {
        $request = Approval::query()->scopes(['pending'])->whereKey($id)->toBase()->first();
        abort_if($request === null, 404);
        abort_unless($approver->canAdminister($request->ability), 403);
        // Whoever asked may only withdraw.
        abort_if($approve && (int) $request->requested_by === (int) $approver->getKey(), 403);

        DB::transaction(function () use ($approver, $request, $approve): void {
            DB::table('admin_approvals')->where('id', $request->id)->update(['decided_by' => $approver->getKey(), 'decided_at' => now(), 'approved' => $approve]);
            $this->journal->record($approver, $approve ? 'approval_granted' : 'approval_refused', null, null, ['request' => $request->id, 'subject' => $request->label]);

            if ($approve) {
                $this->granted = true;

                try {
                    $this->carryOut($approver, $request->kind, json_decode(Crypt::decryptString($request->payload), true, flags: JSON_THROW_ON_ERROR));
                } finally {
                    $this->granted = false;
                }
            }
        });
    }

    /**
     * A start still ahead is kept; one that has passed means now.
     *
     * @param  array<string, mixed>  $case
     * @return array<string, mixed>
     */
    private function scheduled(array $case): array
    {
        $starts = isset($case['starts_at']) ? Carbon::parse($case['starts_at']) : null;
        $case['starts_at'] = $starts?->isFuture() ? $starts : now();
        $case['ends_at'] = isset($case['ends_at']) ? Carbon::parse($case['ends_at']) : null;

        return $case;
    }

    /** @param array<string, mixed> $payload */
    private function carryOut(User $approver, string $kind, array $payload): void
    {
        $group = static fn (mixed $id) => Wirechat::groupModelClass()::query()->findOrFail($id);

        match ($kind) {
            ApprovalKind::AccountRemove->value => app(AccountRemoval::class)->start($approver, User::query()->findOrFail($payload['user']),
                $payload['variant'], $payload['reason'], $payload['comment'], $payload['options'], $payload['notify']),
            ApprovalKind::GroupRemove->value => app(GroupRemoval::class)->start($approver, $group($payload['group']), $payload['reason'], $payload['comment'], $payload['notify']),
            ApprovalKind::GroupMerge->value => [
                app(GroupManagement::class)->moveMembers($approver, $group($payload['group']), $group($payload['into'])),
                app(GroupRemoval::class)->start($approver, $group($payload['group']), $payload['reason'], $payload['comment'], false),
            ],
            ApprovalKind::Restrict->value => app(Restrictions::class)->restrict($approver,
                $payload['type'] === SubjectType::Group->value ? $group($payload['subject']) : User::query()->findOrFail($payload['subject']),
                $this->scheduled($payload['case']), $payload['notify'], $payload['bans'],
                banDays: $payload['banDays'] ?? null, endSessions: $payload['endSessions'] ?? false),
            ApprovalKind::Appeal->value => app(AppealDecisions::class)->decide($approver, $payload['appeal'], $payload['decision'], $payload['answer'], null, $payload['type']),
            default => abort(422),
        };
    }
}
