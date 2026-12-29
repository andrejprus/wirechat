<?php

namespace Wirechat\Wirechat\Livewire\Chats;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Enums\StatusDuration;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\OffersEmojiCatalog;
use Wirechat\Wirechat\Livewire\Concerns\OpensAsSettingsWindow;
use Wirechat\Wirechat\Livewire\Concerns\RateLimitsActions;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\StatusChoice;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Rules\CatalogueEmoji;
use Wirechat\Wirechat\Services\DateFormats;
use Wirechat\Wirechat\Services\StatusChoices;
use Wirechat\Wirechat\Services\Statuses;
use Wirechat\Wirechat\Support\BrowserId;
use Wirechat\Wirechat\Support\EmojiCatalog;

/** The viewer's own status: write one, pick how long it stays, or clear it. */
class Status extends ModalComponent
{
    use HasPanel;
    use OffersEmojiCatalog;
    use OpensAsSettingsWindow;
    use RateLimitsActions;
    use ReauthorizesDialog;
    use SendsToasts;
    use Widget;

    /** Ready statuses: each fills the form, which may still be changed. */
    private const array PRESETS = [
        'meeting' => ['emoji' => '📅', 'duration' => StatusDuration::HOUR->value, 'glyph' => 'calendar', 'colour' => 'text-sky-600 dark:text-sky-400'],
        'busy' => ['emoji' => '⛔', 'duration' => StatusDuration::HOUR->value, 'glyph' => 'ban', 'colour' => 'text-red-600 dark:text-red-400'],
        'lunch' => ['emoji' => '🍽️', 'duration' => StatusDuration::HOUR->value, 'glyph' => 'clock', 'colour' => 'text-amber-600 dark:text-amber-400'],
        'remote' => ['emoji' => '🏠', 'duration' => StatusDuration::TODAY->value, 'glyph' => 'globe', 'colour' => 'text-emerald-600 dark:text-emerald-400'],
        'commuting' => ['emoji' => '🚌', 'duration' => StatusDuration::HALF_HOUR->value, 'glyph' => 'send', 'colour' => 'text-violet-600 dark:text-violet-400'],
        'vacation' => ['emoji' => '🌴', 'duration' => StatusDuration::WEEK->value, 'glyph' => 'star', 'colour' => 'text-orange-600 dark:text-orange-400'],
        'sick' => ['emoji' => '🤒', 'duration' => StatusDuration::TODAY->value, 'glyph' => 'heart', 'colour' => 'text-pink-600 dark:text-pink-400'],
    ];

    private const string LOCAL = 'Y-m-d\TH:i';

    #[FlatInput]
    public mixed $text = '';

    #[FlatInput]
    public mixed $emoji = '';

    #[FlatInput]
    public mixed $duration = StatusDuration::HOUR->value;

    /** A time of the viewer's own zone, for the "custom" duration. */
    #[FlatInput]
    public mixed $until = '';

    /** @var array{string, string}|null the duration and end taken over from the status in force */
    #[Locked]
    public ?array $copied = null;

    /** The kept status the form is rewriting. The status in force is left alone meanwhile. */
    #[Locked]
    public ?int $editingChoiceId = null;

    /** @var array{mixed, mixed}|null the text and emoji the form held before the edit began */
    #[Locked]
    public ?array $draft = null;

    public function mount(): void
    {
        $this->initializePanel($this->panel);
        abort_unless(auth()->check(), 401);
        $this->authorizeDialog();

        $status = app(Statuses::class)->of(auth()->user());

        if ($status !== null) {
            $this->text = $status->text;
            $this->emoji = (string) $status->emoji;
            $this->duration = $status->expires_at === null ? StatusDuration::NEVER->value : StatusDuration::CUSTOM->value;
            $this->until = (string) $status->expires_at?->setTimezone($this->zone())->format(self::LOCAL);
            $this->copied = [$this->duration, $this->until];
        }
    }

    public function choosePreset(mixed $key): void
    {
        abort_unless(is_string($key) && isset(self::PRESETS[$key]), 422);
        $this->authorizeDialog();

        $this->leaveEdit();
        $this->text = __('wirechat::status.presets.'.$key);
        $this->emoji = self::PRESETS[$key]['emoji'];
        $this->duration = self::PRESETS[$key]['duration'];
        $this->copied = null;
        $this->resetValidation();
    }

    /** A pasted emoji replaces the chosen one only when the picker offers it. */
    public function pasteEmoji(mixed $pasted): void
    {
        $this->authorizeDialog();
        $emoji = EmojiCatalog::canonical(is_string($pasted) ? trim($pasted) : null);
        $this->resetValidation(['emoji', 'pasted']);

        // A key of its own: a later choice takes this message away, and never one about what is saved.
        if ($emoji === null) {
            $this->addError('pasted', __('wirechat::status.errors.emoji'));

            return;
        }

        $this->emoji = $emoji;
    }

    /** Fills the form with a kept or lately used status. */
    public function useChoice(mixed $id): void
    {
        $choice = app(StatusChoices::class)->find($this->choiceOwner(), $this->choiceId($id));
        abort_unless($choice !== null, 404);

        $this->leaveEdit();
        $this->text = (string) $choice->text;
        $this->emoji = (string) $choice->emoji;

        // Another status does not inherit the end of the one in force, unless the person set it.
        if ($this->copied === [$this->duration, $this->until]) {
            $this->reset('duration', 'until', 'copied');
        }

        $this->resetValidation();
    }

    /** Keeps what the form holds as a quick choice, without setting it. */
    public function keepChoice(): void
    {
        $owner = $this->choiceOwner();
        [$text, $emoji] = $this->written();

        if ($this->withinRateLimit('status')) {
            app(StatusChoices::class)->keep($owner, $text, $emoji);
            $this->resetValidation();
            $this->notifyDone(__('wirechat::toasts.quick_kept'), emoji: $emoji);
            $this->dispatch('wc-status-kept');
        }
    }

    /** Fills the form with a kept status, to change what it says. */
    public function editChoice(mixed $id): void
    {
        $choice = app(StatusChoices::class)->find($this->choiceOwner(), $this->choiceId($id));
        abort_unless($choice !== null && $choice->kind === 'own', 404);

        $this->draft ??= [$this->text, $this->emoji];
        $this->editingChoiceId = (int) $choice->getKey();
        $this->text = (string) $choice->text;
        $this->emoji = (string) $choice->emoji;
        $this->resetValidation();
    }

    public function cancelChoice(): void
    {
        if ($this->draft !== null) {
            [$this->text, $this->emoji] = $this->draft;
        }

        $this->leaveEdit();
        $this->resetValidation();
    }

    public function saveChoice(): void
    {
        abort_unless($this->editingChoiceId !== null, 409);
        $owner = $this->choiceOwner();
        [$text, $emoji] = $this->written();

        if ($this->withinRateLimit('status')) {
            app(StatusChoices::class)->update($owner, $this->editingChoiceId, $text, $emoji);
            $this->cancelChoice();
            $this->notifyDone(__('wirechat::toasts.quick_saved'), emoji: $emoji);
        }
    }

    public function saveChoiceAsNew(): void
    {
        abort_unless($this->editingChoiceId !== null, 409);
        $owner = $this->choiceOwner();
        [$text, $emoji] = $this->written();

        if ($this->withinRateLimit('status')) {
            app(StatusChoices::class)->add($owner, $text, $emoji);
            $this->cancelChoice();
            $this->notifyDone(__('wirechat::toasts.quick_kept'), emoji: $emoji);
            $this->dispatch('wc-status-kept');
        }
    }

    public function removeChoice(mixed $id): void
    {
        app(StatusChoices::class)->forget($this->choiceOwner(), $this->choiceId($id));

        if ($this->editingChoiceId === $this->choiceId($id)) {
            $this->cancelChoice();
        }

        $this->notifyDone(__('wirechat::toasts.quick_removed'));
    }

    public function clearRecent(): void
    {
        app(StatusChoices::class)->forgetRecent($this->choiceOwner());
        $this->notifyDone(__('wirechat::toasts.recent_cleared'));
    }

    public function removePreset(mixed $key): void
    {
        abort_unless(is_string($key) && isset(self::PRESETS[$key]), 422);
        app(StatusChoices::class)->hide($this->choiceOwner(), $key);
        $this->notifyDone(__('wirechat::toasts.quick_removed'));
    }

    public function restorePresets(): void
    {
        app(StatusChoices::class)->restore($this->choiceOwner());
        $this->notifyDone(__('wirechat::toasts.presets_restored'));
    }

    public function save(): void
    {
        // Submitting the form while a kept status is open rewrites that one.
        if ($this->editingChoiceId !== null) {
            $this->saveChoice();

            return;
        }

        abort_unless(auth()->check(), 401);
        $this->authorizeDialog();
        abort_unless($this->panel()->allowsStatusOf(auth()->user()), 403, __('wirechat::status.not_allowed'));

        [$text, $emoji] = $this->written();

        validator(['duration' => $this->duration], ['duration' => ['required', Rule::in(Statuses::DURATIONS)]],
            attributes: ['duration' => __('wirechat::status.expires')])->validate();

        $end = app(Statuses::class)->endOf($this->duration, $this->zone(), $this->duration === StatusDuration::CUSTOM->value ? $this->customEnd() : null);

        if (! $this->withinRateLimit('status')) {
            return;
        }

        app(Statuses::class)->set(auth()->user(), $text, $emoji, $end);

        // A ready status is on the list already.
        if (! $this->isListedPreset($text, $emoji)) {
            app(StatusChoices::class)->remember(auth()->user(), $text, $emoji);
        }

        $this->text = $text;
        $this->resetValidation();
        $this->dispatch('wc-profile-updated');
        $this->notifyDone($this->lasting($end), __('wirechat::toasts.status_set'), $emoji);

        // Back to the list of chats, past the settings the window may have been opened from.
        $this->dispatch('closeChatListDrawer', toList: true);
        $this->skipRender();
    }

    public function clear(): void
    {
        abort_unless(auth()->check(), 401);
        $this->authorizeDialog();

        if (! $this->withinRateLimit('status')) {
            return;
        }

        app(Statuses::class)->clear(auth()->user());

        $this->reset('text', 'emoji', 'duration', 'until', 'copied', 'editingChoiceId', 'draft');
        $this->resetValidation();
        $this->dispatch('wc-profile-updated');
        $this->notifyDone(__('wirechat::toasts.status_cleared'));
    }

    public function render(): View
    {
        $user = auth()->user();
        $statuses = app(Statuses::class);
        $status = $statuses->of($user);
        $zone = $this->zone();
        $choices = app(StatusChoices::class)->of($user);
        $hidden = $choices->get('hidden')?->pluck('fingerprint')->all() ?? [];
        $listed = fn (string $kind): array => $choices->get($kind)?->map(fn (StatusChoice $choice): array => [
            'id' => $choice->getKey(), 'text' => (string) $choice->text, 'emoji' => $choice->emoji,
        ])->all() ?? [];

        // A kept status removed elsewhere can no longer be edited.
        if ($this->editingChoiceId !== null && ! in_array($this->editingChoiceId, array_column($listed('own'), 'id'), true)) {
            $this->leaveEdit();
        }

        return view('wirechat::livewire.chats.status', [
            'current' => $status === null ? null : ['text' => $status->text, 'emoji' => $status->emoji, 'ends' => $status->expires_at?->getTimestamp()],
            'currentUntil' => $status?->expires_at === null ? null : app(DateFormats::class)->current()->dateTime($status->expires_at->toImmutable()->setTimezone($zone)),
            'allowed' => $this->panel()->allowsStatusOf($user),
            'presets' => array_diff_key(self::PRESETS, array_flip($hidden)),
            'removedPresets' => $hidden !== [],
            'own' => $listed('own'),
            'recent' => $listed('recent'),
            'durations' => Statuses::DURATIONS,
            'durationGlyphs' => array_combine(Statuses::DURATIONS, array_map(static fn (StatusDuration $duration): array => $duration->glyph(), StatusDuration::cases())),
            ...$this->pickerData(),
            'maxLength' => Statuses::TEXT_LENGTH,
            'zone' => $zone,
            'earliest' => CarbonImmutable::now($zone)->format(self::LOCAL),
        ]);
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        self::authorizeDialogAccess($this->panel(), []);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless($panel->hasStatuses() && auth()->check(), 403, __('wirechat::errors.resource_forbidden'));
    }

    /** How long a status that ends at this time is shown, in the viewer's zone and formats. */
    private function lasting(?CarbonImmutable $end): string
    {
        if ($end === null) {
            return __('wirechat::toasts.status_no_end');
        }

        $local = $end->setTimezone($this->zone());
        $formats = app(DateFormats::class)->current();

        return __('wirechat::status.until', [
            'time' => $local->isSameDay(CarbonImmutable::now($this->zone())) ? $formats->time($local) : $formats->dateTime($local),
        ]);
    }

    /**
     * The checked text and emoji of the form.
     *
     * @return array{string, ?string}
     *
     * @throws ValidationException
     */
    private function written(): array
    {
        $text = is_string($this->text) ? trim((string) preg_replace('/[\s\p{Cc}]+/u', ' ', $this->text)) : '';
        $emoji = is_string($this->emoji) ? trim($this->emoji) : '';

        // Characters that draw nothing on their own make no status.
        if (preg_replace('/[\p{Z}\p{Cc}\p{Cf}\x{034F}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180B}-\x{180F}\x{2800}\x{3164}\x{FE00}-\x{FE0F}\x{FFA0}\x{E0100}-\x{E01EF}]+/u', '', $text) === '') {
            $text = '';
        }

        validator(['text' => $text], ['text' => ['required', 'string', 'max:'.Statuses::TEXT_LENGTH]],
            attributes: ['text' => __('wirechat::status.text')])->validate();

        // An empty one stays allowed: the rule is not asked about it.
        validator(['emoji' => $emoji], ['emoji' => [new CatalogueEmoji('wirechat::status.errors.emoji')]])->validate();

        return [$text, EmojiCatalog::canonical($emoji)];
    }

    /** Whether it is one of the ready statuses that the person still has on the list. */
    private function isListedPreset(string $text, ?string $emoji): bool
    {
        $hidden = app(StatusChoices::class)->of(auth()->user())->get('hidden')?->pluck('fingerprint')->all() ?? [];

        foreach (array_diff_key(self::PRESETS, array_flip($hidden)) as $key => $preset) {
            if ($preset['emoji'] === $emoji && __('wirechat::status.presets.'.$key) === $text) {
                return true;
            }
        }

        return false;
    }

    private function leaveEdit(): void
    {
        $this->reset('editingChoiceId', 'draft');
    }

    /** The person whose list is changed, once they may change it. */
    private function choiceOwner(): Model
    {
        abort_unless(auth()->check(), 401);
        $this->authorizeDialog();

        return auth()->user();
    }

    private function choiceId(mixed $id): int
    {
        return BrowserId::parse($id) ?? abort(422);
    }

    private function zone(): string
    {
        return $this->panel()->getStatusTimezone(auth()->user());
    }

    /** @throws ValidationException when it is no time within a year from now */
    private function customEnd(): CarbonImmutable
    {
        $until = is_string($this->until) && preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d$/', $this->until)
            ? CarbonImmutable::createFromFormat('!'.self::LOCAL, $this->until, $this->zone()) : null;

        if ($until === null || $until->isPast() || $until->greaterThan(CarbonImmutable::now()->addYear())) {
            throw ValidationException::withMessages(['until' => __('wirechat::status.errors.until')]);
        }

        return $until;
    }
}
