<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\PagesResults;
use App\Models\User;
use App\Moderation\Appeal;
use App\Moderation\AppealNotice;
use App\Moderation\Journal;
use App\Moderation\RecipientLocale;
use App\Moderation\RegistrationBan;
use App\Moderation\Restrictions;
use App\Moderation\ViewerZone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/** Appeals against restrictions, the waiting ones first. */
class Appeals extends Component
{
    use AuthorizesAdministrator, PagesResults;

    /** The one appeal whose answer is being written. */
    #[Locked]
    public ?int $openId = null;

    #[FlatInput]
    public string $answer = '';

    #[FlatInput]
    public string $newEnd = '';

    public function open(mixed $id): void
    {
        $this->administrator();

        $this->openId = (int) $this->recordId($id);
        $this->reset('answer', 'newEnd');
        $this->resetValidation();
    }

    public function decide(mixed $decision, Restrictions $restrictions, Journal $journal): void
    {
        $administrator = $this->administrator();
        abort_unless(in_array($decision, ['upheld', 'shortened', 'revoked'], true), 422);
        $this->validate([
            'answer' => ['required', 'string', 'max:2000'],
            'newEnd' => [$decision === 'shortened' ? 'required' : 'nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $appeal = Appeal::query()->where('status', 'new')->with('restriction')->findOrFail($this->openId);
        $case = $appeal->restriction;
        $user = $case?->subject_type === 'user' ? User::query()->find($case->subject_id) : null;
        abort_if($case === null || $user === null, 404);

        DB::transaction(function () use ($administrator, $appeal, $case, $user, $decision, $restrictions, $journal): void {
            if ($decision === 'revoked') {
                $restrictions->lift($administrator, $user, $case->id, trim($this->answer));
            } elseif ($decision === 'shortened') {
                $end = Carbon::parse($this->newEnd, ViewerZone::of($administrator))->endOfDay()->utc();
                abort_if($case->ends_at !== null && $end >= $case->ends_at, 422, __('account::restrictions.not_shorter'));
                // A case for good becomes a temporary one.
                $case->update(['ends_at' => $end] + ($case->type === 'permanent' ? ['type' => 'temporary'] : []));
                RegistrationBan::query()->where('restriction_id', $case->id)->update(['ends_at' => $end]);
            }

            $appeal->update(['status' => $decision, 'answer' => trim($this->answer), 'reviewed_by' => $administrator->getKey(), 'reviewed_at' => now()]);
            $journal->record($administrator, 'appeal_decided', $user, null, ['case' => $case->id, 'decision' => $decision], $case->reason_code);
        });

        rescue(fn () => $user->notify((new AppealNotice($appeal))->locale(RecipientLocale::of($user))));
        $this->reset('openId', 'answer', 'newEnd');
    }

    protected function ability(): string
    {
        return 'appeals.handle';
    }

    public function render(): View
    {
        $administrator = $this->administrator();
        $zone = ViewerZone::of($administrator);

        ['rows' => $appeals, 'pager' => $pager] = $this->pageOf(Appeal::query()->with('restriction')
            ->orderByRaw("status = 'new' desc")->latest('id'));
        $users = User::query()->whereKey($appeals->map(fn (Appeal $appeal) => $appeal->restriction?->subject_id)->filter())->get()->keyBy('id');

        return view('app::admin.appeals', [
            'pager' => $pager,
            'appeals' => $appeals->filter(fn (Appeal $appeal): bool => $appeal->restriction !== null)->map(fn (Appeal $appeal): array => [
                'id' => $appeal->id,
                'name' => $users->get($appeal->restriction->subject_id)?->name,
                'case' => $appeal->restriction->id,
                'type' => $appeal->restriction->type,
                'reason' => $appeal->restriction->reason(),
                'body' => $appeal->body,
                'status' => $appeal->status,
                'answer' => $appeal->answer,
                'sent' => $appeal->created_at->copy()->setTimezone($zone)->isoFormat('LLL'),
            ])->values()->all(),
        ]);
    }
}
