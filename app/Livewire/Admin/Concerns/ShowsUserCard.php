<?php

namespace App\Livewire\Admin\Concerns;

use App\Admin\Avatars;
use App\Admin\Device;
use App\Admin\Icons;
use App\Admin\Person;
use App\Admin\Refs;
use App\Admin\RoleAssignment;
use App\Admin\SessionRegistry;
use App\Admin\TwoFactorSecret;
use App\Auth\AccountName;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Models\UserProfile;
use App\Moderation\AccountRequest;
use App\Moderation\Journal;
use App\Moderation\JournalEntry;
use App\Moderation\Reasons;
use App\Moderation\RecipientLocale;
use App\Moderation\Removal;
use App\Moderation\Report;
use App\Moderation\Restriction;
use App\Moderation\Restrictions;
use App\Moderation\RestrictionType;
use App\Moderation\SignIn;
use App\Moderation\SubjectType;
use App\Moderation\ViewerZone;
use App\Services\Account\BirthDate;
use App\Services\Account\MaritalStatus;
use App\Services\Account\ProfileBackground;
use App\Services\Account\ProfileDetails;
use App\Services\Account\ProfileOptions;
use App\Services\Account\ProfilePhoto;
use App\Services\Admin\AccountSessions;
use App\Services\Admin\UserCardEditor;
use App\Services\Admin\UserDirectory;
use DateTimeZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Services\Statuses;
use Wirechat\Wirechat\Support\Countries;
use Wirechat\Wirechat\Support\MediaOptimizer;

/** One account: what is in it, its sign-ins and what may be done for its owner. */
trait ShowsUserCard
{
    use ConfirmsPassword;
    use NotifiesAdmin;

    #[Locked]
    public ?int $cardId = null;

    #[Locked]
    public bool $failed = false;

    /** @var array<mixed> name, email and the profile fields of the open card */
    #[FlatInput]
    public array $card = [];

    #[FlatInput]
    public string $notes = '';

    #[FlatInput]
    public string $tags = '';

    #[FlatInput]
    public mixed $birthDate = '';

    /** The administrator's own password, typed to change the address or to reset the second step. */
    #[FlatInput]
    public string $emailSecret = '';

    #[FlatInput]
    public string $resetSecret = '';

    /** @var mixed an uploaded file */
    public $photo = null;

    public function open(mixed $id): void
    {
        $this->administrator();

        $user = User::query()->findOrFail($this->recordId($id));
        $this->cardId = (int) $user->getKey();
        $this->failed = false;
        $this->fill(app(UserCardEditor::class)->fields($user));
        $this->photo = null;
        $this->resetValidation();
    }

    public function dehydrateShowsUserCard(): void
    {
        $this->emailSecret = '';
        $this->resetSecret = '';
    }

    public function closeCard(): void
    {
        $this->administrator();

        $this->cardId = null;
    }

    public function saveCard(UserCardEditor $editor): void
    {
        $administrator = $this->administrator('users.edit');
        $user = $this->carded();
        $this->guardAccount($administrator, $user);
        $text = fn (string $field): string => is_string($this->card[$field] ?? null) ? trim($this->card[$field]) : '';
        $name = $text('name');
        $email = mb_strtolower($text('email'));

        $this->validate([
            'card.name' => ['required', 'string', 'max:255', new AccountName],
            'card.email' => ['required', 'email', 'max:255'],
            'notes' => ['string', 'max:5000'],
            'tags' => ['string', 'max:300'],
        ]);

        $moved = $email !== mb_strtolower($user->email);

        if ($moved) {
            // An address listed in ADMIN_EMAILS can neither be given nor taken away here.
            $listed = (array) config('admin.emails', []);

            if ($user->isAdministrator() || in_array($email, $listed, true) || str_ends_with($email, '@deleted.invalid')
                || User::query()->whereRaw('lower(email) = ?', [$email])->whereKeyNot($user->getKey())->exists()) {
                throw ValidationException::withMessages(['card.email' => __('account::users.email_refused')]);
            }
        }

        $details = ProfileDetails::available()
            ? ProfileDetails::validate($user, array_map(static fn (mixed $value): ?string => is_string($value) ? $value : null, Arr::only($this->card, UserProfile::FIELDS)))
            : [];

        // Outside the transaction: a refusal stays in the journal.
        if ($moved) {
            $this->confirmPassword($administrator, $this->emailSecret, 'emailSecret', 'user_edited');
        }

        $editor->save($administrator, $user, $name, $moved ? $email : null, $details, $this->notes, $this->tags);
        $this->notifyRecorded('user_edited');
    }

    /** Takes one entry out of the open form; saving the form makes it final. */
    public function removeCardEntry(mixed $list, mixed $index): void
    {
        $this->administrator('users.edit');
        abort_unless(is_string($list) && isset(ProfileBackground::LISTS[$list]) && is_int($index), 422);

        $rows = ProfileBackground::decode($this->card[$list] ?? '');
        unset($rows[$index]);
        $this->card[$list] = ProfileBackground::encode(array_values($rows));
    }

    /** The date itself is never shown here, and the journal records only that it changed. */
    public function correctBirthDate(Journal $journal): void
    {
        $administrator = $this->administrator('users.edit');
        $user = $this->carded();
        $this->guardAccount($administrator, $user);
        abort_unless(ProfileDetails::available(), 404);

        $user->getConnection()->transaction(function () use ($user, $administrator, $journal): void {
            BirthDate::correct($user, $this->birthDate, 'birthDate');
            $journal->record($administrator, 'user_edited', $user, null, ['fields' => ['birth_date']]);
        });
        $this->birthDate = '';
        $this->notifyRecorded('user_edited');
    }

    /** A new photo is cropped to the middle square, as the owner's own editor does. */
    public function updatedPhoto(UserCardEditor $editor): void
    {
        $administrator = $this->administrator('users.edit');
        $user = $this->carded();
        $this->guardAccount($administrator, $user);
        $this->validate(['photo' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'dimensions:max_width=6000,max_height=6000']]);

        if (! ProfilePhoto::supported() || ! ProfilePhoto::canEdit($user)) {
            ProfilePhoto::invalid();
        }

        $webp = MediaOptimizer::clean((string) $this->photo->get(), ProfilePhoto::SIZE, square: true)['bytes'] ?? ProfilePhoto::invalid();
        $path = 'profile-photos/'.$user->getKey().'/'.sha1($webp).'.webp';
        abort_unless(Storage::disk('local')->put($path, $webp), 500);
        // The upload as it arrived is not kept.
        rescue(fn () => $this->photo->delete(), report: false);
        $this->replacePhoto($editor, $administrator, $user, $path);
        $this->photo = null;
    }

    public function removePhoto(UserCardEditor $editor): void
    {
        $administrator = $this->administrator('users.edit');
        $user = $this->carded();
        $this->guardAccount($administrator, $user);
        abort_unless(ProfilePhoto::path($user) !== null, 404);
        $this->replacePhoto($editor, $administrator, $user, null);
    }

    /** A status is profile text too: whoever moderates the account may take it down. */
    public function removeStatus(UserCardEditor $editor): void
    {
        $administrator = $this->administrator('users.edit');
        $user = $this->carded();
        $this->guardAccount($administrator, $user);
        abort_unless(app(Statuses::class)->of($user) !== null, 404);

        $editor->removeStatus($administrator, $user);
        $this->notifyRecorded('status_removed');
    }

    public function endSession(mixed $id, AccountSessions $sessions): void
    {
        $this->endSessionsOf($this->recordId($id), $sessions);
    }

    public function endAllSessions(AccountSessions $sessions): void
    {
        $this->endSessionsOf(null, $sessions);
    }

    /** For an owner who lost the second step. */
    public function resetTwoFactor(UserCardEditor $editor): void
    {
        $administrator = $this->administrator('users.edit');
        $user = $this->carded();
        $this->guardAccount($administrator, $user);

        $this->confirmPassword($administrator, $this->resetSecret, 'resetSecret', 'two_factor_reset');

        $editor->resetTwoFactor($administrator, $user);
        $this->notifyRecorded('two_factor_reset');
    }

    private function endSessionsOf(?int $id, AccountSessions $sessions): void
    {
        $administrator = $this->administrator('users.edit');
        $user = $this->carded();
        $this->guardAccount($administrator, $user);
        $sessions->end($administrator, $user, $id);
        $this->notifyRecorded('sessions_ended');
    }

    /** Only an ADMIN_EMAILS administrator changes the account of another staff member. */
    private function guardAccount(User $administrator, User $user): void
    {
        abort_if(Gate::forUser($administrator)->denies('edit', $user), 403);
    }

    private function replacePhoto(UserCardEditor $editor, User $administrator, User $user, ?string $path): void
    {
        $editor->replacePhoto($administrator, $user, $path);
        $this->notifyRecorded('user_edited');
    }

    /** For an owner who cannot receive the letter. */
    public function verifyNow(Journal $journal, Restrictions $restrictions): void
    {
        $administrator = $this->administrator('users.edit');
        $user = $this->carded();
        $this->guardAccount($administrator, $user);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            // No Verified event here: a case waiting for the address ends now.
            if (Restriction::available()) {
                $restrictions->fulfilled($user, RestrictionType::Email->value);
            }

            $journal->record($administrator, 'user_verified', $user);
        }

        $this->notifyRecorded('user_verified');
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
        $this->guardAccount($administrator, $user);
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

        if ($sent) {
            $this->notifyDone(__('account::usercard.done'), key: 'admin');
        }
        $this->failed = ! $sent;

        if ($sent) {
            $journal->record($administrator, $action, $user);
        }
    }

    private function carded(): User
    {
        return User::query()->findOrFail($this->cardId);
    }

    /**
     * What the edit form holds, for whoever may only look.
     *
     * @return array<string, string>
     */
    private function profileFacts(User $user): array
    {
        $fields = app(UserCardEditor::class)->fields($user);
        $facts = [];

        foreach (['username', 'bio', 'occupation', 'interests', 'country_code', 'city', 'timezone', 'locale'] as $name) {
            $value = $fields['card'][$name] ?? '';
            $facts[__('account::users.profile.'.($name === 'bio' ? 'about' : $name))] = match (true) {
                $value === '' => '',
                $name === 'locale' => SetLocale::LOCALES[$value] ?? $value,
                $name === 'country_code' => Countries::label($value),
                $name === 'timezone' => trim(self::zoneFlag($value).' '.ProfileOptions::label($name, $value)),
                default => ProfileOptions::label($name, $value),
            };
        }

        foreach (array_keys(ProfileBackground::LISTS) as $list) {
            $facts[__('account::background.'.$list)] = ProfileBackground::summary($list, $fields['card'][$list] ?? '');
        }
        $facts[__('account::background.marital_status')] = MaritalStatus::tryFrom($fields['card']['marital_status'] ?? '')?->label() ?? '';

        $facts[__('wirechat::status.title')] = $this->statusLine($user);

        return $facts + [__('account::usercard.tags') => $fields['tags'], __('account::restrictions.note') => $fields['notes']];
    }

    /**
     * The facts of a card are named in words, so their pictures go by the same words.
     *
     * @return array<string, string>
     */
    private function factGlyphs(): array
    {
        $labels = [
            'email' => __('account::records.fields.email'),
            'registered' => __('account::usercard.registered'),
            'last_sign_in' => __('account::usercard.last_sign_in'),
            'last_activity' => __('account::users.last_activity'),
            'conversations' => __('account::admin.statistics.conversations'),
            'messages' => __('account::admin.statistics.messages'),
            'marital_status' => __('account::background.marital_status'),
            'status_text' => __('wirechat::status.title'),
            'tags' => __('account::usercard.tags'),
            'notes' => __('account::restrictions.note'),
        ];

        foreach (['username', 'bio', 'occupation', 'interests', 'country_code', 'city', 'timezone', 'locale'] as $name) {
            $labels[$name] = __('account::users.profile.'.($name === 'bio' ? 'about' : $name));
        }

        foreach (array_keys(ProfileBackground::LISTS) as $list) {
            $labels[$list] = __('account::background.'.$list);
        }

        foreach (['images', 'videos', 'audio', 'documents'] as $kind) {
            $labels[$kind] = __('account::users.file_kinds.'.$kind);
        }

        return Icons::labelled($labels);
    }

    /** The flag of the country a time zone lies in; UTC and a zone PHP does not know get none. */
    private static function zoneFlag(string $zone): string
    {
        static $zones;
        $zones ??= array_fill_keys(DateTimeZone::listIdentifiers(), true);
        $code = isset($zones[$zone]) ? (string) ((new DateTimeZone($zone))->getLocation()['country_code'] ?? '') : '';

        return in_array($code, Countries::codes(), true) ? Countries::flag($code) : '';
    }

    private function statusLine(User $user): string
    {
        $status = app(Statuses::class)->of($user);

        return $status === null ? '' : trim($status->emoji.' '.$status->text);
    }

    private function cardView(User $user, UserDirectory $directory): View
    {
        $refs = Refs::for($this->administrator());
        $administrator = $this->administrator();
        $zone = ViewerZone::of($administrator);
        $date = ViewerZone::dates($zone);
        $id = (int) $user->getKey();
        $numbers = $directory->numbers([$id]);
        $held = in_array($id, Removal::held('user'), true);

        $memberships = Wirechat::participantModelClass()::query()
            ->where('participantable_id', $id)->where('participantable_type', $user->getMorphClass())->get();
        $groups = Wirechat::groupModelClass()::query()->with('cover')->whereIn('conversation_id', $memberships->pluck('conversation_id'))->get();
        $roles = $memberships->keyBy('conversation_id');
        $reports = Report::query()->where(static fn (Builder $query) => $query->where('reporter_id', $id)->orWhere('reported_user_id', $id))->latest('id')->limit(20)->get();
        $cases = Restriction::query()->scopes(['about' => [SubjectType::User, $id]])->with('appeals')->latest('id')->limit(20)->get();
        $verified = $user->hasVerifiedEmail();

        $state = match (true) {
            $held => 'binned',
            $user->isBlocked() => 'blocked',
            $user->cases()->isNotEmpty() => 'limited',
            ! $verified => 'unverified',
            default => 'active',
        };
        $sessions = app(SessionRegistry::class)->of($user);
        $signIns = SignIn::query()->where('user_id', $id)->latest('id')->limit(10)->get();
        $actions = JournalEntry::query()->where('subject_type', 'user')->where('subject_id', $id)->latest('id')->limit(20)->get();

        // Each kind of reference is looked up once, not once a row.
        $refs->prime('session', array_column($sessions, 'id'));
        $refs->prime('group', $groups->modelKeys());
        $refs->prime('signin', $signIns->modelKeys());
        $refs->prime('case', $cases->modelKeys());
        $refs->prime('report', $reports->modelKeys());
        $refs->prime('entry', $actions->modelKeys());
        $refs->prime('user', $actions->pluck('actor_id'));

        $canEdit = $administrator->canAdminister('users.edit') && Gate::forUser($administrator)->allows('edit', $user);
        // Hundreds of choices, only the form needs them.
        $choices = static fn (string $list): array => $canEdit ? ProfileOptions::list($list) : [];
        $files = [];

        foreach ($directory->filesByKind($user) as $kind => [$count, $bytes]) {
            $files[__('account::users.file_kinds.'.$kind)] = $count.' · '.Number::fileSize($bytes, 1);
        }

        return view('app::admin.user', [
            'id' => $id,
            'avatar' => Avatars::user($user),
            'canEdit' => $canEdit,
            'offersBirthDate' => $canEdit && ProfileDetails::available(),
            'hasBirthDate' => ProfileDetails::available() && $user->profile()->toBase()->whereNotNull('birth_date')->exists(),
            'canPhoto' => ProfilePhoto::supported() && ProfilePhoto::canEdit($user),
            'hasPhoto' => ProfilePhoto::path($user) !== null,
            'removable' => Gate::forUser($administrator)->allows('remove', $user) && $administrator->canAdminister('users.remove') && ! $held,
            'name' => Person::name($user),
            'status' => __('account::users.statuses.'.$state),
            'statusGlyph' => Icons::value($state),
            'factGlyphs' => $this->factGlyphs(),
            'verified' => $verified,
            'verifiedGlyph' => Icons::value($verified ? 'yes' : 'unverified'),
            'verifiedAt' => $date($user->email_verified_at),
            'countries' => $choices('countries'),
            'occupations' => $choices('occupations'),
            'zones' => array_map(static fn (array $zone): array => $zone + ['flag' => self::zoneFlag($zone['value'])], $choices('timezones')),
            'locales' => SetLocale::LOCALES,
            'statuses' => ProfileBackground::statuses(),
            'statusGlyphs' => ['' => 'ban'] + array_combine(array_column(MaritalStatus::cases(), 'value'), array_map(static fn (MaritalStatus $status): array => $status->glyph(), MaritalStatus::cases())),
            'textStatus' => $this->statusLine($user),
            'entries' => array_map(
                fn (string $list): array => ProfileBackground::details($list, ProfileBackground::decode($this->card[$list] ?? '')),
                array_combine($lists = array_keys(ProfileBackground::LISTS), $lists),
            ),
            'facts' => array_filter([
                __('account::records.fields.email') => $user->email,
                __('account::usercard.registered') => $date($user->created_at),
                __('account::usercard.last_sign_in') => $date($numbers['seen']->get($id)),
                __('account::users.last_activity') => $date($directory->lastActive($user)),
                __('account::admin.statistics.conversations') => (int) $numbers['chats']->get($id, 0),
                __('account::admin.statistics.messages') => (int) $numbers['messages']->get($id, 0),
            ] + $this->profileFacts($user) + $files, static fn (mixed $value): bool => filled($value)),
            'twoFactor' => TwoFactorSecret::query()->where('user_id', $id)->scopes(['confirmed'])->exists(),
            'sessions' => array_map(fn (object $session): array => [
                'id' => $session->id, 'ip' => $session->ip, 'device' => Device::describe($session->device),
                'ref' => $refs->one('session', $session->id),
                'started' => $date($session->created_at), 'seen' => $date($session->last_seen_at),
            ], $sessions),
            'records' => array_filter([
                __('account::removal.nav') => array_values($refs->many('removal', Removal::query()->scopes(['ofKind' => ['user']])->where('subject_id', $id)->latest('id')->limit(5)->pluck('id'))),
                __('account::removal.requests') => array_values($refs->many('request', AccountRequest::query()->where('user_id', $id)->latest('id')->limit(10)->pluck('id'))),
                __('account::roles.nav') => array_values($refs->many('role', RoleAssignment::query()->scopes(['current'])->where('user_id', $id)->pluck('role_id'))),
            ]),
            'conversations' => array_values($refs->many('conversation', Wirechat::conversationModelClass()::query()->withoutGlobalScopes()
                ->whereIn('id', Wirechat::participantModelClass()::query()->withoutGlobalScopes()->where('participantable_type', $user->getMorphClass())->where('participantable_id', $id)->select('conversation_id'))
                ->scopes(['withoutGroups'])->latest('id')->limit(50)->pluck('id'))),
            'groups' => $groups->map(fn ($group): array => [
                'ref' => $refs->one('group', $group->getKey()),
                'name' => filled($group->name) ? $group->name : __('account::admin.groups.unnamed'),
                'avatar' => Avatars::group($group),
                'role' => __('account::admin.roles.'.$roles[$group->conversation_id]->role->value),
                'roleGlyph' => Icons::value($roles[$group->conversation_id]->role->value),
            ])->all(),
            'signIns' => $signIns->map(fn (SignIn $entry): array => [
                'ref' => $refs->one('signin', $entry->id),
                'time' => $date($entry->created_at), 'ok' => $entry->succeeded, 'ip' => $entry->ip, 'device' => Device::describe($entry->device),
            ])->all(),
            'failures' => SignIn::query()->where('user_id', $id)->where('succeeded', false)->latest('id')->limit(10)->get()->map(fn (SignIn $entry): array => [
                'time' => $date($entry->created_at), 'ip' => $entry->ip,
            ])->all(),
            'cases' => $cases->map(fn (Restriction $case): array => [
                'ref' => $refs->one('case', $case->id),
                'line' => __('account::restrictions.case', ['number' => $case->id]).' · '.__('account::restrictions.types.'.$case->type).' · '.$case->reason(),
                'state' => __('account::restrictions.states.'.$case->state()),
                'stateGlyph' => Icons::value($case->state(), 'case_state'),
                'appeal' => ($status = $case->appeals->first()?->status) ? __('account::restrictions.appeal_states.'.$status) : null,
                'appealGlyph' => Icons::value((string) $status),
            ])->all(),
            'reports' => $reports->map(fn (Report $report): array => [
                'ref' => $refs->one('report', $report->id),
                'line' => '#'.$report->id.' · '.__($report->reporter_id === $id ? 'account::users.report_sent' : 'account::users.report_received')
                    .' · '.(Reasons::has($report->reason_code) ? Reasons::label($report->reason_code) : $report->reason_code),
                'status' => __('account::users.report_states.'.$report->status),
                'statusGlyph' => Icons::value($report->status),
            ])->all(),
            'actions' => $actions->map(fn (JournalEntry $entry): array => [
                'ref' => $refs->one('entry', $entry->id),
                'by' => $refs->one('user', $entry->actor_id),
                'time' => $date($entry->created_at),
                'action' => JournalEntry::label($entry->action),
                'actor' => Person::actor($entry)[0],
                'reason' => $entry->reason_code !== null && Reasons::has($entry->reason_code) ? Reasons::label($entry->reason_code) : null,
            ])->all(),
        ]);
    }
}
