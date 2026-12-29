<?php

namespace App\Livewire\Admin;

use App\Admin\Avatars;
use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Livewire\Admin\Concerns\NotifiesAdmin;
use App\Models\User;
use App\Moderation\Appeal;
use App\Moderation\AppealStatus;
use App\Moderation\RecipientLocale;
use App\Moderation\Restriction;
use App\Moderation\SubjectType;
use App\Moderation\Template;
use App\Moderation\ViewerZone;
use App\Services\Admin\AppealDecisions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Support\FileName;
use Wirechat\Wirechat\Support\Like;

/** Appeals against restrictions, the waiting ones first. */
class Appeals extends Component
{
    /** @use ListsRecords<Appeal> */
    use AuthorizesAdministrator, ListsRecords;

    use NotifiesAdmin;

    private const array DECISIONS = [AppealStatus::Upheld->value, AppealStatus::Shortened->value, AppealStatus::Replaced->value, AppealStatus::Revoked->value];

    /** The one appeal whose answer is being written. */
    #[Locked]
    public ?int $openId = null;

    #[FlatInput]
    public string $answer = '';

    #[FlatInput]
    public string $newEnd = '';

    #[FlatInput]
    public string $newType = '';

    /** One answer for all the appeals chosen. */
    #[FlatInput]
    public string $bulkAnswer = '';

    protected function bulkActions(): array
    {
        return ['uphold' => ['label' => __('account::restrictions.uphold'), 'icon' => 'check']];
    }

    /** Only keeping can be done to many at once: the other decisions need their own end or type. @param list<int|string> $ids */
    protected function bulkUphold(array $ids): void
    {
        $administrator = $this->administrator();
        $this->validate(['bulkAnswer' => ['required', 'string', 'max:2000']]);

        foreach (Appeal::query()->scopes(['withStatus' => [AppealStatus::New->value]])->with('restriction')->whereKey($ids)->get() as $appeal) {
            if ($appeal->restriction?->isOf(SubjectType::User) && User::query()->whereKey($appeal->restriction->subject_id)->exists()) {
                app(AppealDecisions::class)->decide($administrator, $appeal->id, AppealStatus::Upheld->value, trim($this->bulkAnswer), null, '');
            }
        }

        $this->reset('bulkAnswer', 'openId');
    }

    public function open(mixed $id): void
    {
        $this->administrator();

        $this->openId = (int) $this->recordId($id);
        $this->reset('answer', 'newEnd', 'newType');
        $this->resetValidation();
    }

    public function decide(mixed $decision, AppealDecisions $appeals): void
    {
        $administrator = $this->administrator();
        abort_unless(in_array($decision, self::DECISIONS, true), 422);
        $this->validate([
            'answer' => ['required', 'string', 'max:2000'],
            'newEnd' => [$decision === AppealStatus::Shortened->value ? 'required' : 'nullable', 'date_format:Y-m-d', 'after_or_equal:'.today()->toDateString()],
            'newType' => $decision === AppealStatus::Replaced->value ? ['required', Rule::in(Restriction::REPLACEMENTS)] : ['nullable'],
        ]);
        $end = $this->newEnd === '' ? null : Carbon::parse($this->newEnd, ViewerZone::of($administrator))->endOfDay()->utc();

        try {
            $appeals->decide($administrator, (int) $this->openId, $decision, trim($this->answer), $end, $this->newType);
        } catch (ValidationException $held) {
            // Waiting for a second administrator is told under the answer.
            throw ValidationException::withMessages(['answer' => $held->validator->errors()->first()]);
        }

        $this->reset('openId', 'answer', 'newEnd', 'newType');
        $this->notifyDone(__('account::usercard.done'), key: 'admin');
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
            'status' => $this->selectFilter(__('account::users.status'), $this->translated('account::restrictions.appeal_states', Appeal::STATUSES)),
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
            ->when($status !== '', static fn (Builder $appeals) => $appeals->scopes(['withStatus' => [$status]]))
            ->when($needle !== '', static fn (Builder $appeals) => $appeals->where(static function (Builder $match) use ($needle): void {
                Like::orWhereContains($match, 'body', $needle);

                if (ctype_digit($needle)) {
                    $match->orWhere('restriction_id', (int) $needle);
                }
            }))
            ->orderByRaw("status = '".AppealStatus::New->value."' desc");

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, Appeal> $records */
    protected function listRows(Collection $records): array
    {
        $zone = ViewerZone::of($this->administrator());
        $users = Avatars::accounts($records->map(static fn (Appeal $appeal) => $appeal->restriction?->subject_id)->merge($records->pluck('reviewed_by')));

        $refs = Refs::for($this->administrator());

        $cases = $records->pluck('restriction')->filter();
        $refs->prime('user', $records->pluck('reviewed_by')->merge($cases->where('subject_type', SubjectType::User->value)->pluck('subject_id')));
        $refs->prime('group', $cases->where('subject_type', SubjectType::Group->value)->pluck('subject_id'));
        $refs->prime('case', $cases->pluck('id'));

        return $records->map(function (Appeal $appeal) use ($zone, $users, $refs): array {
            $case = $appeal->restriction;
            $user = $users->get((int) $case?->subject_id);
            $waiting = $appeal->status === AppealStatus::New->value;

            return [
                'id' => $appeal->id,
                'title' => $user === null ? __('account::admin.groups.deleted_account') : $user->name,
                'subtitle' => $case === null ? null : __('account::restrictions.case', ['number' => $case->id]),
                'url' => Refs::url('appeal', $appeal->id),
                'links' => array_values(array_filter([
                    $refs->one($case->subject_type ?? SubjectType::User->value, $case?->subject_id),
                    $refs->one('case', $case?->id),
                    $refs->one('user', $appeal->reviewed_by),
                ])),
                'avatar' => Avatars::user($user),
                'badges' => [['label' => __('account::restrictions.appeal_states.'.$appeal->status), 'icon' => $waiting ? 'clock' : 'check', 'tone' => $waiting ? 'warning' : 'muted']],
                'cells' => [
                    'case' => $case?->id,
                    'type' => $case === null ? null : __('account::restrictions.types.'.$case->type),
                    'reason' => $case?->reason(),
                    'sent' => ViewerZone::dates($zone)($appeal->created_at),
                    'text' => $appeal->body,
                    'answer' => $appeal->answer,
                    'by' => $users->get((int) $appeal->reviewed_by)?->name,
                ],
                'actions' => array_values(array_filter([
                    $appeal->file_path === null ? null : ['label' => FileName::safe((string) $appeal->file_name, null, $appeal->file_path), 'icon' => 'download', 'href' => route('admin.appeal-file', ['appeal' => $appeal->id])],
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
            'before' => $this->selected === [] ? null : 'app::admin.appeal-bulk',
            'templates' => $this->openId === null ? [] : Template::options('appeal'),
            'types' => Restriction::REPLACEMENTS,
        ]);
    }
}
