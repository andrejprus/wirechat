<?php

namespace App\Livewire\Admin\Concerns;

use App\Models\User;
use App\Models\UserProfile;
use App\Moderation\AdminNote;
use App\Moderation\Journal;
use App\Moderation\JournalEntry;
use App\Moderation\Reasons;
use App\Moderation\RecipientLocale;
use App\Moderation\Removal;
use App\Moderation\Restriction;
use App\Moderation\Restrictions;
use App\Moderation\SignIn;
use App\Moderation\ViewerZone;
use App\Services\Account\ProfileDetails;
use App\Services\Admin\UserDirectory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Number;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/** One account: what is in it, its sign-ins and what may be done for its owner. */
trait ShowsUserCard
{
    #[Locked]
    public ?int $cardId = null;

    #[Locked]
    public bool $done = false;

    #[Locked]
    public bool $failed = false;

    #[FlatInput]
    public string $editName = '';

    #[FlatInput]
    public string $editCity = '';

    #[FlatInput]
    public string $editBio = '';

    #[FlatInput]
    public string $notes = '';

    #[FlatInput]
    public string $tags = '';

    public function open(mixed $id): void
    {
        $this->administrator();

        $user = User::query()->findOrFail($this->recordId($id));
        $this->cardId = (int) $user->getKey();
        $this->done = false;
        $this->failed = false;
        $this->fill($this->cardFields($user));
        $this->resetValidation();
    }

    public function closeCard(): void
    {
        $this->administrator();

        $this->cardId = null;
    }

    public function saveCard(Journal $journal): void
    {
        $administrator = $this->administrator('users.edit');
        $user = $this->carded();
        $this->validate([
            'editName' => ['required', 'string', 'max:255'],
            'editCity' => ['string', 'max:100'],
            'editBio' => ['string', 'max:500'],
            'notes' => ['string', 'max:5000'],
            'tags' => ['string', 'max:300'],
        ]);

        $before = $this->cardFields($user);
        $user->getConnection()->transaction(function () use ($user, $administrator, $journal, $before): void {
            $user->forceFill(['name' => trim($this->editName)])->save();

            if (ProfileDetails::available()) {
                $profile = $user->profile()->first() ?? $user->profile()->make();
                $profile->fill(['city' => trim($this->editCity) ?: null, 'bio' => trim($this->editBio) ?: null]);

                if ($profile->exists || array_filter($profile->only(['city', 'bio']))) {
                    $profile->save();
                }
            }

            AdminNote::query()->updateOrCreate(['user_id' => $user->getKey()], ['notes' => trim($this->notes) ?: null, 'tags' => trim($this->tags) ?: null]);

            $after = $this->cardFields($user->unsetRelation('profile'));
            $changed = array_keys(array_diff_assoc($after, $before));

            // Only which fields: the journal cannot be corrected or erased later.
            if ($changed !== []) {
                $journal->record($administrator, 'user_edited', $user, null, ['fields' => $changed]);
            }
        });
        $this->done = true;
    }

    /** For an owner who cannot receive the letter. */
    public function verifyNow(Journal $journal, Restrictions $restrictions): void
    {
        $administrator = $this->administrator('users.edit');
        $user = $this->carded();

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            // No Verified event here: a case waiting for the address ends now.
            if (Restriction::available()) {
                $restrictions->fulfilled($user, 'email');
            }

            $journal->record($administrator, 'user_verified', $user);
        }

        $this->done = true;
    }

    /** The password is never seen or set here: the owner gets the usual link. */
    public function sendReset(Journal $journal): void
    {
        $this->mail($journal, 'reset_sent', static fn (User $user): bool => Password::sendResetLink(['email' => $user->email]) === Password::RESET_LINK_SENT);
    }

    public function resendVerification(Journal $journal): void
    {
        $this->mail($journal, 'verification_sent', static function (User $user): bool {
            if ($user->hasVerifiedEmail()) {
                return false;
            }

            $user->sendEmailVerificationNotification();

            return true;
        });
    }

    private function mail(Journal $journal, string $action, callable $send): void
    {
        $administrator = $this->administrator('users.edit');
        $user = $this->carded();
        abort_unless(RateLimiter::attempt('admin-mail:'.$user->getKey(), 3, static fn (): bool => true), 429);

        // Written in the language of the recipient, not of the administrator.
        $own = App::getLocale();
        App::setLocale(RecipientLocale::of($user));

        try {
            // A mail server that is down is an answer, not a broken page.
            $sent = rescue(static fn (): bool => $send($user), false);
        } finally {
            App::setLocale($own);
        }

        $this->done = $sent;
        $this->failed = ! $sent;

        if ($sent) {
            $journal->record($administrator, $action, $user);
        }
    }

    private function carded(): User
    {
        return User::query()->findOrFail($this->cardId);
    }

    /** @return array{editName: string, editCity: string, editBio: string, notes: string, tags: string} */
    private function cardFields(User $user): array
    {
        $profile = ProfileDetails::available() ? $user->profile()->first() : null;
        $note = AdminNote::query()->find($user->getKey());

        return [
            'editName' => (string) $user->name,
            'editCity' => (string) $profile?->getAttribute('city'),
            'editBio' => (string) $profile?->getAttribute('bio'),
            'notes' => (string) $note?->notes,
            'tags' => (string) $note?->tags,
        ];
    }

    private function cardView(User $user, UserDirectory $directory): View
    {
        $zone = ViewerZone::of($this->administrator());
        $date = static fn (mixed $at): ?string => $at === null ? null : Carbon::parse($at, 'UTC')->setTimezone($zone)->isoFormat('LLL');
        $numbers = $directory->numbers([(int) $user->getKey()]);
        $profile = ProfileDetails::available() ? $user->profile()->first() : null;

        $memberships = Wirechat::participantModelClass()::query()
            ->where('participantable_id', $user->getKey())->where('participantable_type', $user->getMorphClass())->get();
        $groups = Wirechat::groupModelClass()::query()->whereIn('conversation_id', $memberships->pluck('conversation_id'))->get();
        $roles = $memberships->keyBy('conversation_id');

        return view('app::admin.user', [
            'id' => $user->getKey(),
            'removable' => ! $user->mayAdminister() && ! $user->isAdministrator() && $this->administrator()->canAdminister('users.remove')
                && ! in_array((int) $user->getKey(), Removal::held('user'), true),
            'email' => $user->email,
            'name' => $user->name,
            'verified' => $user->hasVerifiedEmail(),
            'facts' => array_filter([
                __('account::profile.username') => $numbers['profiles']->get($user->getKey())?->username,
                __('account::profile.country_code') => $profile?->getAttribute('country_code'),
                __('account::profile.locale') => $profile?->getAttribute('locale') ?? $user->getAttribute('last_locale'),
                __('account::profile.timezone') => $profile?->getAttribute('timezone'),
                __('account::profile.occupation') => $profile instanceof UserProfile ? $profile->occupation : null,
                __('account::profile.interests') => $profile instanceof UserProfile ? implode(', ', $profile->interests ?? []) : null,
                __('account::usercard.registered') => $date($user->created_at),
                __('account::usercard.last_sign_in') => $date($numbers['seen']->get($user->getKey())),
                __('account::admin.statistics.conversations') => (int) $numbers['chats']->get($user->getKey(), 0),
                __('account::admin.statistics.messages') => (int) $numbers['messages']->get($user->getKey(), 0),
                __('account::admin.statistics.attachments') => Number::fileSize($directory->fileBytes($user), 1),
            ], static fn (mixed $value): bool => filled($value)),
            'groups' => $groups->map(fn ($group): array => [
                'name' => filled($group->name) ? $group->name : __('account::admin.groups.unnamed'),
                'role' => __('account::admin.roles.'.$roles[$group->conversation_id]->role->value),
            ])->all(),
            'signIns' => SignIn::query()->where('user_id', $user->getKey())->latest('id')->limit(10)->get()->map(fn (SignIn $entry): array => [
                'time' => $date($entry->created_at),
                'ok' => $entry->succeeded,
                'ip' => $entry->ip,
                'device' => $entry->device,
            ])->all(),
            'actions' => JournalEntry::query()->where('subject_type', 'user')->where('subject_id', $user->getKey())->latest('id')->limit(20)->get()
                ->map(fn (JournalEntry $entry): array => [
                    'time' => $date($entry->created_at),
                    'action' => JournalEntry::label($entry->action),
                    'actor' => $entry->actor_label,
                    'reason' => $entry->reason_code !== null && Reasons::has($entry->reason_code) ? Reasons::label($entry->reason_code) : null,
                ])->all(),
        ]);
    }
}
