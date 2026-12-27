<?php

namespace Wirechat\Wirechat\Livewire\Chats\Settings;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Enums\LastSeenVisibility;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Enums\UserSetting;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Services\Presence;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Services\WirechatSettingsManager;
use Wirechat\Wirechat\Settings\UserSettings;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

class SecurityPrivacy extends SettingsPage
{
    #[Locked]
    public bool $groupsCanAddMe = true;

    #[Locked]
    public bool $readReceipts = true;

    #[Locked]
    public string $lastSeenVisibility = 'everybody';

    /** Text to look for when adding an exception; the browser may send anything. */
    #[FlatInput]
    public mixed $lastSeenSearch = '';

    /** The setting, or "blocked", a person is being picked for. */
    #[Locked]
    public string $privacyList = '';

    #[FlatInput]
    public mixed $privacySearch = '';

    #[\Override]
    protected function toastsWhenBusy(string $methodName): bool
    {
        return in_array($methodName, [
            'toggleGroupsCanAddMe', 'toggleReadReceipts',
            'setLastSeenVisibility', 'addLastSeenException', 'removeLastSeenException',
            'setPrivacyAudience', 'addPrivacyException', 'removePrivacyException',
        ], true);
    }

    #[\Override]
    public function mount(): void
    {
        parent::mount();

        $this->showSettings(Wirechat::settings($this->settingsOwner()));
        if ($this->panel()->hasPresence()) {
            $this->lastSeenVisibility = app(Presence::class)->visibility($this->settingsOwner())->value;
        }
    }

    public function setLastSeenVisibility(mixed $visibility): void
    {
        $choice = is_string($visibility) ? LastSeenVisibility::tryFrom($visibility) : null;

        abort_unless($choice !== null && $this->panel()->hasPresence(), 422);

        app(Presence::class)->setVisibility($this->settingsOwner(), $choice);
        $this->lastSeenVisibility = $choice->value;
        $this->dispatch('wirechat-presence-refresh');
    }

    /** "Always share with" (true) or "Never share with" one of the people found. */
    public function addLastSeenException(mixed $person, mixed $allowed): void
    {
        abort_unless(is_string($person) && is_bool($allowed) && $this->panel()->hasPresence(), 422);

        $peer = $this->peopleMatching($this->lastSeenSearch)->get($person);

        abort_unless($peer !== null, 422);

        app(Presence::class)->setException($this->settingsOwner(), $peer, $allowed);
        $this->lastSeenSearch = '';
        $this->dispatch('wirechat-presence-refresh');
    }

    public function removeLastSeenException(mixed $exception): void
    {
        abort_unless((is_int($exception) || (is_string($exception) && ctype_digit($exception))) && $this->panel()->hasPresence(), 422);

        app(Presence::class)->removeException($this->settingsOwner(), (int) $exception);
        $this->dispatch('wirechat-presence-refresh');
    }

    public function setPrivacyAudience(mixed $setting, mixed $audience): void
    {
        $setting = is_string($setting) ? PrivacySetting::tryFrom($setting) : null;
        $audience = is_string($audience) ? LastSeenVisibility::tryFrom($audience) : null;

        abort_unless($setting !== null && $audience !== null && $this->panel()->hasPrivacySettings(), 422);

        app(Privacy::class)->setAudience($this->settingsOwner(), $setting, $audience);
        $this->showSettings(Wirechat::settings($this->settingsOwner()));
    }

    public function openPrivacyList(mixed $list): void
    {
        abort_unless(is_string($list) && ($list === Privacy::BLOCKED || PrivacySetting::tryFrom($list) !== null)
            && $this->panel()->hasPrivacySettings(), 422);

        $this->privacyList = $list;
        $this->privacySearch = '';
    }

    /** Blocks the person, or adds them to the open setting's exceptions. */
    public function addPrivacyException(mixed $person, mixed $allowed = false): void
    {
        abort_unless(is_string($person) && is_bool($allowed) && $this->privacyList !== ''
            && $this->panel()->hasPrivacySettings(), 422);

        $peer = $this->peopleMatching($this->privacySearch)->get($person);

        abort_unless($peer !== null, 422);

        app(Privacy::class)->setException($this->settingsOwner(), $peer, PrivacySetting::tryFrom($this->privacyList), $allowed);
        $this->privacyList = '';
        $this->privacySearch = '';
        // A block hides online and last seen.
        $this->dispatch('wirechat-presence-refresh');
    }

    public function removePrivacyException(mixed $exception): void
    {
        abort_unless((is_int($exception) || (is_string($exception) && ctype_digit($exception)))
            && $this->panel()->hasPrivacySettings(), 422);

        app(Privacy::class)->removeException($this->settingsOwner(), (int) $exception);
        $this->dispatch('wirechat-presence-refresh');
    }

    /**
     * What the panel's user search finds, without the user.
     *
     * @return Collection<string, Model>
     */
    private function peopleMatching(mixed $search): Collection
    {
        $needle = is_string($search) ? trim($search) : '';

        if ($needle === '') {
            return collect();
        }

        $owner = $this->settingsOwner();

        return collect($this->panel()->searchUsers($needle)->collection)
            ->map(fn ($resource) => $resource->resource)
            ->reject(fn (Model $model): bool => $model->is($owner))
            ->take(10)
            ->keyBy(fn (Model $model): string => MorphClassResolver::encode($model->getMorphClass()).'.'.$model->getKey());
    }

    private function showSettings(UserSettings $settings): void
    {
        $this->groupsCanAddMe = $settings->groups_can_add_me;
        $this->readReceipts = $settings->read_receipts_enabled;
    }

    public function toggleGroupsCanAddMe(): void
    {
        $this->showSettings(app(WirechatSettingsManager::class)->updateFor($this->settingsOwner(), [
            UserSetting::GROUPS_CAN_ADD_ME->value => ! $this->groupsCanAddMe,
        ]));
    }

    public function toggleReadReceipts(): void
    {
        $this->showSettings(app(WirechatSettingsManager::class)->updateFor($this->settingsOwner(), [
            UserSetting::READ_RECEIPTS->value => ! $this->readReceipts,
        ]));
    }

    protected function settingsOwner(): Model
    {
        $owner = auth()->user();

        abort_unless($owner instanceof Model, 401);

        return $owner;
    }

    public function render()
    {
        return view('wirechat::livewire.chats.settings.security-privacy');
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        $hasPresence = $this->panel()->hasPresence();
        $exceptions = $hasPresence
            ? app(Presence::class)->exceptions($this->settingsOwner())->load('peer')
            : collect();

        return [
            'appName' => config('app.name', __('wirechat::chat.labels.this_app')),
            'hasPresence' => $hasPresence,
            'lastSeenChoices' => array_column(LastSeenVisibility::cases(), 'value'),
            'lastSeenLists' => [
                'always' => $exceptions->where('allowed', true),
                'never' => $exceptions->where('allowed', false),
            ],
            'lastSeenResults' => $hasPresence ? $this->names($this->peopleMatching($this->lastSeenSearch)) : collect(),
            'lastSeenSearching' => is_string($this->lastSeenSearch) && trim($this->lastSeenSearch) !== '',
            ...$this->privacyViewData(),
        ];
    }

    /**
     * @param  Collection<string, Model>  $people
     * @return Collection<string, string>
     */
    private function names(Collection $people): Collection
    {
        return $people->map(fn (Model $model): string => (string) ($model->wirechat_name ?? ''));
    }

    /** @return array<string, mixed> */
    private function privacyViewData(): array
    {
        $panel = $this->panel();

        if (! $panel->hasPrivacySettings()) {
            return ['hasPrivacy' => false];
        }

        $privacy = app(Privacy::class);
        $owner = $this->settingsOwner();
        $exceptions = $privacy->exceptions($owner)->load('peer')->groupBy('setting');

        $rules = [];
        foreach (PrivacySetting::cases() as $setting) {
            if ($setting === PrivacySetting::VOICE_MESSAGES && ! $panel->hasVoiceMessages() && ! $panel->hasVideoMessages()) {
                continue;
            }
            if ($setting === PrivacySetting::FORWARDS && ! $panel->hasMessageForwarding()) {
                continue;
            }

            $list = $exceptions->get($setting->value, collect());
            $rules[$setting->value] = [
                'anchor' => match ($setting) {
                    PrivacySetting::MESSAGES => 'messages',
                    PrivacySetting::VOICE_MESSAGES => 'voice-messages',
                    PrivacySetting::GROUPS => 'add-me',
                    PrivacySetting::PROFILE_PHOTO => 'profile-photo',
                    PrivacySetting::FORWARDS => 'forwarded-messages',
                },
                'audience' => $privacy->audience($owner, $setting)->value,
                // Telegram has no "nobody" for who may write first.
                'choices' => $setting === PrivacySetting::MESSAGES ? ['everybody', 'contacts'] : ['everybody', 'contacts', 'nobody'],
                'always' => $list->where('allowed', true),
                'never' => $list->where('allowed', false),
            ];
        }

        return [
            'hasPrivacy' => true,
            'privacyRules' => $rules,
            'blockedPeople' => $exceptions->get(Privacy::BLOCKED, collect()),
            'privacyResults' => $this->privacyList === '' ? collect() : $this->names($this->peopleMatching($this->privacySearch)),
            'privacySearching' => is_string($this->privacySearch) && trim($this->privacySearch) !== '',
        ];
    }
}
