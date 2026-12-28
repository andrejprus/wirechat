<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Moderation\Appeal;
use App\Moderation\AppealNotice;
use App\Moderation\Journal;
use App\Moderation\RecipientLocale;
use App\Moderation\RegistrationBan;
use App\Moderation\Restriction;
use App\Moderation\Restrictions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Keep, shorten, replace or revoke: what an appeal ends in. */
class AppealDecisions
{
    public function __construct(private readonly Restrictions $restrictions, private readonly Journal $journal) {}

    public function decide(User $administrator, int $id, string $decision, string $answer, ?Carbon $end, string $type): void
    {
        $appeal = Appeal::query()->scopes(['withStatus' => ['new']])->with('restriction')->findOrFail($id);
        $case = $appeal->restriction;
        $user = $case?->subject_type === 'user' ? User::query()->find($case->subject_id) : null;
        abort_if($case === null || $user === null, 404);

        // Asked before the transaction, so the request stays when the decision stops here.
        if ($decision === 'replaced' && $type === 'permanent') {
            app(Approvals::class)->hold($administrator, 'appeal', 'users.restrict', $user->name.': appeal '.$appeal->id,
                ['appeal' => $appeal->id, 'decision' => $decision, 'answer' => $answer, 'type' => $type]);
        }

        DB::transaction(function () use ($administrator, $appeal, $case, $user, $decision, $answer, $end, $type): void {
            if ($decision === 'revoked') {
                $this->restrictions->lift($administrator, $user, $case->id, $answer);
            } elseif ($decision === 'shortened') {
                abort_if($case->ends_at !== null && $end >= $case->ends_at, 422, __('account::restrictions.not_shorter'));
                // A case for good becomes a temporary one.
                $case->update(['ends_at' => $end] + ($case->type === 'permanent' ? ['type' => 'temporary'] : []));
                RegistrationBan::query()->where('restriction_id', $case->id)->update(['ends_at' => $end]);
            } elseif ($decision === 'replaced') {
                abort_if(in_array($type, Restriction::TIMED, true) && $end === null, 422, __('account::appeals.end_needed'));
                $this->restrictions->lift($administrator, $user, $case->id, $answer);
                $this->restrictions->restrict($administrator, $user, [
                    'type' => $type,
                    'reason_code' => $case->reason_code,
                    'custom_reason' => $case->custom_reason,
                    'comment' => $answer,
                    'actions' => $type === 'partial' ? ($case->actions ?: ['messages']) : null,
                    'ends_at' => in_array($type, Restriction::TIMED, true) ? $end : null,
                    'appealable' => false,
                ], approved: true);
            }

            $appeal->update(['status' => $decision, 'answer' => $answer, 'reviewed_by' => $administrator->getKey(), 'reviewed_at' => now()]);
            $this->journal->record($administrator, 'appeal_decided', $user, null, ['case' => $case->id, 'decision' => $decision], $case->reason_code);
        });

        rescue(fn () => $user->notify((new AppealNotice($appeal))->locale(RecipientLocale::of($user))));
    }
}
