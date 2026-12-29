<?php

namespace App\Livewire\Admin\Concerns;

use App\Admin\Avatars;
use App\Admin\Editing;
use App\Admin\Person;
use App\Admin\Refs;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Moderation\Ladder;
use App\Moderation\Reasons;
use App\Moderation\RecipientLocale;
use App\Moderation\RegistrationBan;
use App\Moderation\Restriction;
use App\Moderation\Restrictions;
use App\Moderation\RestrictionType;
use App\Moderation\SignIn;
use App\Moderation\SubjectType;
use App\Moderation\Template;
use App\Moderation\ViewerZone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Support\FileName;
use Wirechat\Wirechat\Support\MediaOptimizer;

/** The form and history of the cases of one account or group. */
trait ManagesCases
{
    use ConfirmsPassword, HoldsPassword, WithFileUploads;
    use NotifiesAdmin;

    private const array DURATIONS = ['1h' => 1, '1d' => 24, '3d' => 72, '7d' => 168, '30d' => 720, '90d' => 2160, '1y' => 8760, 'date' => null];

    #[Locked]
    public ?int $managingId = null;

    #[FlatInput]
    public string $type = '';

    #[FlatInput]
    public string $duration = '7d';

    #[FlatInput]
    public string $until = '';

    #[FlatInput]
    public string $startsOn = '';

    #[FlatInput]
    public string $reasonSearch = '';

    #[FlatInput]
    public string $reason = '';

    #[FlatInput]
    public string $customReason = '';

    #[FlatInput]
    public string $comment = '';

    #[FlatInput]
    public string $note = '';

    #[FlatInput]
    public bool $notify = true;

    #[FlatInput]
    public bool $appealable = true;

    #[FlatInput]
    public string $appealUntil = '';

    #[FlatInput]
    public bool $banEmail = false;

    #[FlatInput]
    public bool $banDomain = false;

    #[FlatInput]
    public bool $banIp = false;

    /** @var array<mixed> */
    public array $forbidden = [];

    /** @var mixed an uploaded file */
    public $evidence = null;

    #[FlatInput]
    public string $liftReason = '';

    #[FlatInput]
    public string $reportId = '';

    #[FlatInput]
    public string $banDays = '';

    #[FlatInput]
    public bool $endSessions = false;

    abstract protected function caseSubject(int $id): User|Group|null;

    /** @return list<string> */
    abstract protected function caseTypes(): array;

    public function manage(mixed $id): void
    {
        $this->administrator();

        $id = (int) $this->recordId($id);
        abort_if($this->caseSubject($id) === null, 404);
        $this->managingId = $id;
        $this->resetForm();
    }

    public function closeCase(): void
    {
        $this->administrator();

        $this->resetForm();
        $this->managingId = null;
    }

    /** A chosen reason suggests the type and how long. */
    public function updatedReason(): void
    {
        if (! Reasons::has($this->reason)) {
            return;
        }

        // A hijacked account is its owner's: locked until the password changes.
        if (in_array($this->reason, ['account.compromised', 'account.suspicious_sign_in'], true) && in_array(RestrictionType::Password->value, $this->caseTypes(), true)) {
            $this->type = RestrictionType::Password->value;

            return;
        }

        $days = Reasons::suggestedDays($this->reason);
        $type = Reasons::suggestedType($this->reason);
        $this->appealable = Reasons::appealable($this->reason);

        if (in_array($type, $this->caseTypes(), true)) {
            $this->type = $type;
            if ($days !== null) {
                // A length the list does not offer is filled in as a date.
                $listed = isset(self::DURATIONS[$days.'d']);
                $this->duration = $listed ? $days.'d' : 'date';
                $this->until = $listed ? $this->until : now(ViewerZone::of($this->administrator()))->addDays($days)->format('Y-m-d\TH:i');
            }
        }
    }

    /** The time typed is the administrator's own; a date alone lasts until its end. */
    private function ahead(): \Closure
    {
        $zone = ViewerZone::of($this->administrator());

        return static function (string $attribute, mixed $value, \Closure $fail) use ($zone): void {
            $time = is_string($value) && strtotime($value) !== false ? Carbon::parse($value, $zone) : null;

            if ($time === null || (strlen((string) $value) === 10 ? $time->endOfDay() : $time)->isPast()) {
                $fail('validation.after')->translate(['date' => now($zone)->format('Y-m-d H:i')]);
            }
        };
    }

    /** @return list<string> a limit can stand until it is lifted, a temporary block cannot */
    private function durations(): array
    {
        $listed = array_keys(self::DURATIONS);

        return $this->type === RestrictionType::Temporary->value || ($this->type === '' && $this->caseTypes()[0] === RestrictionType::Temporary->value) ? $listed : [...$listed, 'forever'];
    }

    /** Fills the comment with a saved template. */
    public function useCommentTemplate(mixed $id): void
    {
        $this->administrator();
        $subject = $this->caseSubject((int) $this->managingId);
        $this->comment = Template::query()->scopes(['ofKind' => ['restriction']])->findOrFail($this->recordId($id))
            ->text($subject instanceof User ? RecipientLocale::of($subject) : app()->getLocale());
    }

    /** Fills in the next step of the penalty ladder. */
    public function applyStep(): void
    {
        $this->administrator();
        $subject = $this->managingId === null ? null : $this->caseSubject($this->managingId);

        if ($subject instanceof User) {
            [$this->type, $duration] = Ladder::next($subject);
            $this->duration = $duration ?? $this->duration;
        }
    }

    public function restrict(Restrictions $restrictions): void
    {
        $subject = $this->caseSubject((int) $this->managingId);
        abort_if($subject === null, 404);
        $administrator = $this->administrator($subject instanceof User ? 'users.restrict' : 'groups.manage');
        $timed = in_array($this->type, Restriction::TIMED, true);

        $this->validate([
            'type' => ['required', Rule::in($this->caseTypes())],
            'duration' => [Rule::requiredIf($timed), Rule::in($this->durations())],
            'until' => [Rule::requiredIf($timed && $this->duration === 'date'), 'nullable', 'date_format:Y-m-d,Y-m-d\\TH:i', $this->ahead()],
            // Confirming the address is asked for at once.
            'startsOn' => $this->type === RestrictionType::Email->value ? ['prohibited'] : ['nullable', 'date_format:Y-m-d,Y-m-d\\TH:i', $this->ahead()],
            'reportId' => ['nullable', 'integer', 'exists:reports,id'],
            'banDays' => ['nullable', 'integer', 'between:1,3650'],
            'endSessions' => ['boolean'],
            'reason' => ['required', Rule::in(Reasons::available())],
            'customReason' => [Rule::requiredIf($this->reason === Reasons::OTHER), 'string', 'max:500'],
            'comment' => [Rule::requiredIf($this->reason !== Reasons::OTHER && Reasons::commentRequired($this->reason)), 'string', 'max:2000'],
            'note' => ['string', 'max:2000'],
            'forbidden' => [Rule::requiredIf($this->type === RestrictionType::Partial->value), 'array'],
            'forbidden.*' => ['string', Rule::in(Restriction::ACTIONS)],
            'appealUntil' => ['nullable', 'date_format:Y-m-d', 'after:'.today()->toDateString()],
            'evidence' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf,txt'],
            'password' => ['required', 'string'],
        ]);
        $this->confirmPassword($administrator, $this->password, 'password', 'user_blocked');

        $zone = ViewerZone::of($administrator);
        $day = static fn (string $value): Carbon => Carbon::parse($value, $zone);
        // A date alone means its first moment to start and its last to end.
        $starts = $this->startsOn === '' ? now() : (strlen($this->startsOn) === 10 ? $day($this->startsOn)->startOfDay() : $day($this->startsOn))->utc();
        $hours = self::DURATIONS[$this->duration] ?? null;
        $ends = match (true) {
            ! $timed, $this->duration === 'forever' => null,
            $hours === null => (strlen($this->until) === 10 ? $day($this->until)->endOfDay() : $day($this->until))->utc(),
            default => $starts->copy()->addHours($hours),
        };

        if ($ends !== null && $ends <= $starts) {
            throw ValidationException::withMessages(['until' => __('account::restrictions.ends_before_start')]);
        }

        $bans = $subject instanceof User && in_array($this->type, Restriction::BLOCKING, true) ? $this->bans($subject) : [];
        $file = $this->evidence;

        $restrictions->restrict($administrator, $subject, [
            'type' => $this->type,
            'reason_code' => $this->reason,
            'custom_reason' => $this->reason === Reasons::OTHER ? trim($this->customReason) : null,
            'comment' => trim($this->comment) ?: null,
            'note' => trim($this->note) ?: null,
            'actions' => $this->type === RestrictionType::Partial->value ? array_values($this->forbidden) : null,
            'starts_at' => $starts,
            'ends_at' => $ends,
            'appealable' => $subject instanceof User && $this->appealable,
            'appeal_until' => $this->appealUntil === '' ? null : $day($this->appealUntil)->endOfDay()->utc(),
            'evidence_path' => ($path = $file ? MediaOptimizer::store($file, 'moderation/evidence', 'local', field: 'evidence') : null) ?: null,
            'evidence_name' => $file ? mb_substr(MediaOptimizer::storedName($file, (string) $path), -120) : null,
            'report_id' => $this->reportId === '' ? null : (int) $this->reportId,
        ], $this->notify, $bans,
            banDays: $bans === [] || $this->banDays === '' ? null : (int) $this->banDays,
            endSessions: $this->endSessions && $subject instanceof User);

        // The upload as it arrived is not kept.
        rescue(static fn () => $file?->delete(), report: false);

        $this->resetForm();
        $this->notifyDone(__('account::usercard.done'), key: 'admin');
    }

    public function lift(Restrictions $restrictions, mixed $case): void
    {
        $this->validate(['liftReason' => ['required', 'string', 'max:500']]);
        $subject = $this->caseSubject((int) $this->managingId);
        abort_if($subject === null, 404);
        $administrator = $this->administrator($subject instanceof User ? 'users.restrict' : 'groups.manage');

        $this->validate(['password' => ['required', 'string']]);
        $this->confirmPassword($administrator, $this->password, 'password', 'user_unblocked');
        $restrictions->lift($administrator, $subject, (int) $this->recordId($case), trim($this->liftReason));
        $this->resetForm();
        $this->notifyDone(__('account::usercard.done'), key: 'admin');
    }

    /** @return list<array{kind: string, value: string}> */
    private function bans(User $user): array
    {
        $email = mb_strtolower($user->email);
        $domain = (string) substr((string) strrchr($email, '@'), 1);
        $bans = $this->banEmail ? [['kind' => 'email', 'value' => $email]] : [];

        if ($this->banDomain) {
            if (in_array($domain, RegistrationBan::PUBLIC_DOMAINS, true)) {
                throw ValidationException::withMessages(['banDomain' => __('account::restrictions.public_domain')]);
            }

            $bans[] = ['kind' => 'domain', 'value' => $domain];
        }

        if ($this->banIp && ($ip = $this->lastAddress($user)) !== null) {
            $bans[] = ['kind' => 'ip', 'value' => $ip];
        }

        return $bans;
    }

    private function lastAddress(User $user): ?string
    {
        return SignIn::query()->where('user_id', $user->getKey())->where('succeeded', true)->latest('id')->value('ip');
    }

    private function resetForm(): void
    {
        $this->reset('type', 'duration', 'until', 'startsOn', 'reasonSearch', 'reason', 'customReason', 'comment', 'note', 'notify',
            'appealable', 'appealUntil', 'banEmail', 'banDomain', 'banIp', 'reportId', 'banDays', 'endSessions', 'forbidden', 'evidence', 'password', 'liftReason');
        // What the list shows as chosen is what is sent.
        $this->type = $this->caseTypes()[0];
        $this->resetValidation();
    }

    private function caseView(User|Group $subject): View
    {
        $administrator = $this->administrator();
        $zone = ViewerZone::of($administrator);
        $needle = trim(mb_substr($this->reasonSearch, 0, 100));
        $labels = static fn (array $codes): array => collect($codes)->filter(fn (string $code): bool => Reasons::has($code))
            ->mapWithKeys(fn (string $code): array => [$code => Reasons::label($code)])->all();
        $frequent = $needle !== '' ? [] : $labels(array_merge(
            // The last used by this administrator first, then the most used.
            Restriction::query()->where('created_by', $administrator->getKey())->latest('id')->limit(3)->pluck('reason_code')->all(),
            Restriction::query()->selectRaw('reason_code, count(*) as uses')->groupBy('reason_code')->orderByDesc('uses')->limit(5)->pluck('reason_code')->all(),
        ));
        $groups = Reasons::grouped($needle);

        // The chosen reason stays in the list while the search changes.
        if (Reasons::has($this->reason) && ! array_any($groups, fn (array $items): bool => isset($items[$this->reason]))) {
            $frequent = $labels([$this->reason]) + $frequent;
        }

        $isUser = $subject instanceof User;
        $type = $this->type !== '' ? $this->type : $this->caseTypes()[0];
        $cases = Restriction::query()->scopes(['about' => [$isUser ? SubjectType::User : SubjectType::Group, $subject->getKey()]])
            ->with('appeals')->latest('id')->limit(50)->get();
        $date = ViewerZone::dates($zone);
        $refs = Refs::for($this->administrator());
        $refs->prime('case', $cases->modelKeys());
        $refs->prime('user', $cases->pluck('created_by')->merge($cases->pluck('lifted_by')));

        $rows = $cases->map(fn (Restriction $case): array => [
            'ref' => $refs->one('case', $case->id),
            'by' => $refs->one('user', $case->created_by),
            'at' => $date($case->created_at),
            'liftedBy' => $refs->one('user', $case->lifted_by),
            'report' => $case->report_id,
            'language' => $case->locale === null ? null : (SetLocale::LOCALES[$case->locale] ?? $case->locale),
            'id' => $case->id,
            'state' => $case->state(),
            'open' => in_array($case->state(), ['active', 'scheduled'], true),
            'type' => $case->type,
            'reason' => $case->reason(),
            'actions' => $case->forbidden(),
            'actionsText' => implode(', ', array_map(static fn (string $action): string => __('account::restrictions.actions.'.$action), $case->forbidden())),
            'comment' => $case->comment,
            'note' => $case->note,
            'starts' => $date($case->starts_at),
            'ends' => $date($case->ends_at),
            'lifted' => $date($case->lifted_at),
            'liftReason' => $case->lift_reason,
            'seen' => $date($case->acknowledged_at),
            'evidence' => $case->evidence_path ? route('admin.evidence', ['case' => $case->id]) : null,
            'evidenceName' => $case->evidence_path === null ? $case->evidence_name : FileName::safe((string) $case->evidence_name, null, $case->evidence_path),
            'appeal' => $case->appeals->first()?->status,
        ])->all();

        return view('app::admin.restrict', [
            'busy' => Editing::open(($isUser ? 'user:' : 'group:').$subject->getKey(), $administrator),
            'templates' => Template::options('restriction'),
            'name' => $subject instanceof User ? Person::name($subject) : $subject->name,
            'avatar' => $isUser ? Avatars::user($subject) : Avatars::group($subject),
            'email' => $isUser ? $subject->email : null,
            'isUser' => $isUser,
            'zone' => $zone,
            'restrictable' => ! $isUser || Gate::forUser($administrator)->allows('restrict', $subject),
            'types' => $this->caseTypes(),
            'selected' => $type,
            'timed' => in_array($type, Restriction::TIMED, true),
            'blocking' => $isUser && in_array($type, Restriction::BLOCKING, true),
            'durations' => $this->durations(),
            'forbiddable' => Restriction::ACTIONS,
            'address' => $isUser ? $this->lastAddress($subject) : null,
            'step' => $isUser ? Ladder::next($subject) : null,
            'frequent' => $frequent,
            'groups' => $groups,
            'custom' => $this->reason === Reasons::OTHER,
            'cases' => $rows,
            'hasOpenCase' => array_any($rows, static fn (array $row): bool => $row['open']),
        ]);
    }
}
