<?php

namespace App\Livewire\Admin;

use App\Admin\Avatars;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Models\User;
use App\Moderation\Appeal;
use App\Moderation\AppealNotice;
use App\Moderation\Journal;
use App\Moderation\RecipientLocale;
use App\Moderation\RegistrationBan;
use App\Moderation\Restriction;
use App\Moderation\Restrictions;
use App\Moderation\Template;
use App\Moderation\ViewerZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Support\Like;

/** Appeals against restrictions, the waiting ones first. */
class Appeals extends Component
{
    /** @use ListsRecords<Appeal> */
    use AuthorizesAdministrator, ListsRecords;

    private const array DECISIONS = ['upheld', 'shortened', 'replaced', 'revoked'];

    /** The one appeal whose answer is being written. */
    #[Locked]
    public ?int $openId = null;

    #[FlatInput]
    public string $answer = '';

    #[FlatInput]
    public string $newEnd = '';

    #[FlatInput]
    public string $newType = '';

    public function open(mixed $id): void
    {
        $this->administrator();

        $this->openId = (int) $this->recordId($id);
        $this->reset('answer', 'newEnd', 'newType');
        $this->resetValidation();
    }

    public function decide(mixed $decision, Restrictions $restrictions, Journal $journal): void
    {
        $administrator = $this->administrator();
        abort_unless(in_array($decision, self::DECISIONS, true), 422);
        $this->validate([
            'answer' => ['required', 'string', 'max:2000'],
            'newEnd' => [$decision === 'shortened' ? 'required' : 'nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'newType' => $decision === 'replaced' ? ['required', Rule::in(array_diff(Restriction::TYPES, ['email', 'password']))] : ['nullable'],
        ]);

        $appeal = Appeal::query()->where('status', 'new')->with('restriction')->findOrFail($this->openId);
        $case = $appeal->restriction;
        $user = $case?->subject_type === 'user' ? User::query()->find($case->subject_id) : null;
        abort_if($case === null || $user === null, 404);
        $end = $this->newEnd === '' ? null : Carbon::parse($this->newEnd, ViewerZone::of($administrator))->endOfDay()->utc();

        DB::transaction(function () use ($administrator, $appeal, $case, $user, $decision, $end, $restrictions, $journal): void {
            if ($decision === 'revoked') {
                $restrictions->lift($administrator, $user, $case->id, trim($this->answer));
            } elseif ($decision === 'shortened') {
                abort_if($case->ends_at !== null && $end >= $case->ends_at, 422, __('account::restrictions.not_shorter'));
                // A case for good becomes a temporary one.
                $case->update(['ends_at' => $end] + ($case->type === 'permanent' ? ['type' => 'temporary'] : []));
                RegistrationBan::query()->where('restriction_id', $case->id)->update(['ends_at' => $end]);
            } elseif ($decision === 'replaced') {
                abort_if(in_array($this->newType, Restriction::TIMED, true) && $end === null, 422, __('account::appeals.end_needed'));
                $restrictions->lift($administrator, $user, $case->id, trim($this->answer));
                $restrictions->restrict($administrator, $user, [
                    'type' => $this->newType,
                    'reason_code' => $case->reason_code,
                    'custom_reason' => $case->custom_reason,
                    'comment' => trim($this->answer),
                    'actions' => $this->newType === 'partial' ? ($case->actions ?: ['messages']) : null,
                    'ends_at' => in_array($this->newType, Restriction::TIMED, true) ? $end : null,
                    'appealable' => false,
                ]);
            }

            $appeal->update(['status' => $decision, 'answer' => trim($this->answer), 'reviewed_by' => $administrator->getKey(), 'reviewed_at' => now()]);
            $journal->record($administrator, 'appeal_decided', $user, null, ['case' => $case->id, 'decision' => $decision], $case->reason_code);
        });

        rescue(fn () => $user->notify((new AppealNotice($appeal))->locale(RecipientLocale::of($user))));
        $this->reset('openId', 'answer', 'newEnd', 'newType');
    }

    /** Fills the answer with a saved template, in the language of the appellant. */
    public function useTemplate(mixed $id): void
    {
        $this->administrator();
        $appeal = Appeal::query()->with('restriction')->findOrFail($this->openId);
        $user = User::query()->find($appeal->restriction?->subject_id);
        $this->answer = Template::query()->findOrFail($this->recordId($id))->text($user ? RecipientLocale::of($user) : app()->getLocale());
    }

    protected function ability(): string
    {
        return 'appeals.handle';
    }

    protected function listKey(): string
    {
        return 'appeals';
    }

    protected function filterFields(): array
    {
        return [
            'status' => ['label' => __('account::users.status'), 'type' => 'select', 'options' => collect(Appeal::STATUSES)->mapWithKeys(fn (string $status): array => [$status => __('account::restrictions.appeal_states.'.$status)])->all()],
            ...$this->dateFilters(),
        ];
    }

    protected function columns(): array
    {
        return ['case' => __('account::moderation.columns.number'), 'type' => __('account::restrictions.type'), 'reason' => __('account::restrictions.reason'),
            'sent' => __('account::moderation.columns.time'), 'text' => __('account::restrictions.appeal'), 'answer' => __('account::restrictions.answer'), 'by' => __('account::moderation.columns.actor')];
    }

    /** @return Builder<Appeal> */
    protected function listQuery(): Builder
    {
        $needle = $this->needle();
        $status = $this->filterValue('status');
        $query = $this->betweenFilterDates(Appeal::query()->with('restriction'))
            ->when($status !== '', static fn (Builder $appeals) => $appeals->where('status', $status))
            ->when($needle !== '', static fn (Builder $appeals) => $appeals->where(static function (Builder $match) use ($needle): void {
                Like::orWhereContains($match, 'body', $needle);

                if (ctype_digit($needle)) {
                    $match->orWhere('restriction_id', (int) $needle);
                }
            }))
            ->orderByRaw("status = 'new' desc");

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, Appeal> $records */
    protected function listRows(Collection $records): array
    {
        $zone = ViewerZone::of($this->administrator());
        $users = Avatars::accounts($records->map(static fn (Appeal $appeal) => $appeal->restriction?->subject_id)->merge($records->pluck('reviewed_by')));

        return $records->map(function (Appeal $appeal) use ($zone, $users): array {
            $case = $appeal->restriction;
            $user = $users->get((int) $case?->subject_id);
            $waiting = $appeal->status === 'new';

            return [
                'id' => $appeal->id,
                'title' => $user === null ? __('account::admin.groups.deleted_account') : $user->name,
                'subtitle' => $case === null ? null : __('account::restrictions.case', ['number' => $case->id]),
                'avatar' => Avatars::user($user),
                'badges' => [['label' => __('account::restrictions.appeal_states.'.$appeal->status), 'icon' => $waiting ? 'clock' : 'check', 'tone' => $waiting ? 'warning' : 'muted']],
                'cells' => [
                    'case' => $case?->id,
                    'type' => $case === null ? null : __('account::restrictions.types.'.$case->type),
                    'reason' => $case?->reason(),
                    'sent' => $appeal->created_at->copy()->setTimezone($zone)->isoFormat('LLL'),
                    'text' => $appeal->body,
                    'answer' => $appeal->answer,
                    'by' => $users->get((int) $appeal->reviewed_by)?->name,
                ],
                'actions' => array_values(array_filter([
                    $appeal->file_path === null ? null : ['label' => $appeal->file_name, 'icon' => 'download', 'href' => route('admin.appeal-file', ['appeal' => $appeal->id])],
                    $waiting && $case !== null && $this->openId !== $appeal->id ? ['label' => __('account::restrictions.answer'), 'icon' => 'reply', 'click' => "open({$appeal->id})"] : null,
                ])),
                'detail' => $waiting && $this->openId === $appeal->id ? 'app::admin.appeal' : null,
            ];
        })->all();
    }

    public function render(): View
    {
        $this->administrator();

        return $this->listView([
            'templates' => $this->openId === null ? [] : Template::options('appeal'),
            'types' => array_values(array_diff(Restriction::TYPES, ['email', 'password'])),
        ]);
    }
}
