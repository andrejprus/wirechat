<?php

namespace App\Livewire\Admin\Concerns;

use App\Models\User;
use App\Moderation\Reasons;
use App\Moderation\Restriction;
use App\Moderation\Restrictions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/** The form and history of one account's cases. */
trait RestrictsAccounts
{
    private const array DURATIONS = ['1h' => 1, '1d' => 24, '3d' => 72, '7d' => 168, '30d' => 720, '90d' => 2160, '1y' => 8760, 'date' => null];

    #[Locked]
    public ?int $managingId = null;

    #[FlatInput]
    public string $type = 'temporary';

    #[FlatInput]
    public string $duration = '7d';

    #[FlatInput]
    public string $until = '';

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
    public string $password = '';

    #[FlatInput]
    public string $liftReason = '';

    /** The password never goes back to the browser, whatever the request was for. */
    public function dehydrateRestrictsAccounts(): void
    {
        $this->password = '';
    }

    public function manage(mixed $id): void
    {
        $this->administrator();

        $this->resetForm();
        $this->managingId = (int) User::query()->findOrFail($this->recordId($id))->getKey();
    }

    public function closeCase(): void
    {
        $this->administrator();

        $this->resetForm();
        $this->managingId = null;
    }

    /** A chosen reason suggests how long. */
    public function updatedReason(): void
    {
        if (! Reasons::has($this->reason)) {
            return;
        }

        // A hijacked account is its owner's: locked until the password changes.
        if (in_array($this->reason, ['account.compromised', 'account.suspicious_sign_in'], true)) {
            $this->type = 'password';

            return;
        }

        $days = Reasons::suggestedDays($this->reason);
        $this->type = $days === null ? 'permanent' : 'temporary';
        $this->duration = $days === null ? $this->duration : $days.'d';
    }

    public function restrict(Restrictions $restrictions): void
    {
        $administrator = $this->administrator();
        $user = User::query()->findOrFail($this->managingId);

        $this->validate([
            'type' => ['required', Rule::in(Restriction::TYPES)],
            'duration' => [Rule::requiredIf($this->type === 'temporary'), Rule::in(array_keys(self::DURATIONS))],
            'until' => [Rule::requiredIf($this->type === 'temporary' && $this->duration === 'date'), 'nullable', 'date_format:Y-m-d', 'after:today'],
            'reason' => ['required', Rule::in(Reasons::codes())],
            'customReason' => [Rule::requiredIf($this->reason === Reasons::OTHER), 'string', 'max:500'],
            'comment' => ['string', 'max:2000'],
            'note' => ['string', 'max:2000'],
            'password' => ['required', 'string'],
        ]);
        $this->confirmPassword($administrator);

        $hours = self::DURATIONS[$this->duration] ?? null;
        $restrictions->restrict($administrator, $user, [
            'type' => $this->type,
            'reason_code' => $this->reason,
            'custom_reason' => $this->reason === Reasons::OTHER ? trim($this->customReason) : null,
            'comment' => trim($this->comment) ?: null,
            'note' => trim($this->note) ?: null,
            'ends_at' => $this->type !== 'temporary' ? null : ($hours === null ? Carbon::parse($this->until)->endOfDay() : now()->addHours($hours)),
        ], $this->notify);

        $this->resetForm();
    }

    public function lift(Restrictions $restrictions): void
    {
        $administrator = $this->administrator();
        $this->validate(['liftReason' => ['required', 'string', 'max:500']]);

        $restrictions->lift($administrator, User::query()->findOrFail($this->managingId), trim($this->liftReason));
        $this->resetForm();
    }

    private function confirmPassword(User $administrator): void
    {
        $key = 'admin-password:'.$administrator->getKey();

        if (RateLimiter::tooManyAttempts($key, 5) || ! Hash::check($this->password, $administrator->getAuthPassword())) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['password' => __('account::restrictions.wrong_password')]);
        }

        RateLimiter::clear($key);
    }

    private function resetForm(): void
    {
        $this->reset('type', 'duration', 'until', 'reasonSearch', 'reason', 'customReason', 'comment', 'note', 'notify', 'password', 'liftReason');
        $this->resetValidation();
    }

    private function caseView(User $user): View
    {
        $needle = trim(mb_substr($this->reasonSearch, 0, 100));
        $frequent = $needle !== '' ? [] : Restriction::query()->selectRaw('reason_code, count(*) as uses')
            ->groupBy('reason_code')->orderByDesc('uses')->limit(5)->pluck('reason_code')
            ->filter(fn (string $code): bool => Reasons::has($code))
            ->mapWithKeys(fn (string $code): array => [$code => Reasons::label($code)])->all();
        $groups = Reasons::grouped($needle);

        // The chosen reason stays in the list while the search changes.
        if (Reasons::has($this->reason) && ! array_any($groups, fn (array $items): bool => isset($items[$this->reason]))) {
            $frequent = [$this->reason => Reasons::label($this->reason)] + $frequent;
        }

        $cases = Restriction::query()->where('subject_type', 'user')->where('subject_id', $user->getKey())->latest('id')->limit(50)->get();
        $date = static fn (?Carbon $at): ?string => $at?->isoFormat('LLL');

        return view('app::admin.restrict', [
            'name' => $user->name,
            'email' => $user->email,
            'blocked' => $user->isBlocked(),
            'restrictable' => ! $user->is($this->administrator()) && ! $user->isAdministrator(),
            'types' => Restriction::TYPES,
            'durations' => array_keys(self::DURATIONS),
            'frequent' => $frequent,
            'groups' => $groups,
            'custom' => $this->reason === Reasons::OTHER,
            'cases' => $cases->map(fn (Restriction $case): array => [
                'id' => $case->id,
                'state' => $case->state(),
                'type' => $case->type,
                'reason' => $case->reason(),
                'comment' => $case->comment,
                'note' => $case->note,
                'starts' => $date($case->starts_at),
                'ends' => $date($case->ends_at),
                'lifted' => $date($case->lifted_at),
                'liftReason' => $case->lift_reason,
            ])->all(),
        ]);
    }
}
