<?php

namespace Wirechat\Wirechat\Livewire\Chats\Settings;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Enums\LastSeenVisibility;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Enums\UserSetting;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Services\Presence;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Services\WirechatSettingsManager;
use Wirechat\Wirechat\Settings\UserSettings;
use Wirechat\Wirechat\Support\PrivacyWindow;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

class SecurityPrivacy extends SettingsPage
{
    use SendsToasts;

    #[Locked]
    public bool $groupsCanAddMe = true;

    #[Locked]
    public bool $readReceipts = true;

    #[Locked]
    public bool $typingIndicator = true;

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
            'toggleGroupsCanAddMe', 'toggleReadReceipts', 'toggleTypingIndicator',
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
        $this->notifyDone(__('wirechat::toasts.privacy_saved'));
    }

    /** "Always share with" (true) or "Never share with" one of the people found. */
    public function addLastSeenException(mixed $person, mixed $allowed): void
    {
        abort_unless(is_string($person) && is_bool($allowed) && $this->panel()->hasPresence(), 422);

        $peer = $this->window()->peopleMatching($this->lastSeenSearch)->get($person);

        abort_unless($peer !== null, 422);

        app(Presence::class)->setException($this->settingsOwner(), $peer, $allowed);
        $this->lastSeenSearch = '';
        $this->dispatch('wirechat-presence-refresh');
        $this->notifyDone(__('wirechat::toasts.privacy_saved'));
    }

    public function removeLastSeenException(mixed $exception): void
    {
        abort_unless((is_int($exception) || (is_string($exception) && ctype_digit($exception))) && $this->panel()->hasPresence(), 422);

        app(Presence::class)->removeException($this->settingsOwner(), (int) $exception);
        $this->dispatch('wirechat-presence-refresh');
        $this->notifyDone(__('wirechat::toasts.privacy_saved'));
    }

    public function setPrivacyAudience(mixed $setting, mixed $audience): void
    {
        $setting = is_string($setting) ? PrivacySetting::tryFrom($setting) : null;
        $audience = is_string($audience) ? LastSeenVisibility::tryFrom($audience) : null;

        abort_unless($setting !== null && $audience !== null && $this->panel()->hasPrivacySettings()
            && ($setting !== PrivacySetting::PROFILE || ($this->panel()->hasProfilePrivacy() && $audience !== LastSeenVisibility::NOBODY))
            && ($setting !== PrivacySetting::MARITAL_STATUS || $this->panel()->hasMaritalStatusPrivacy()), 422);

        app(Privacy::class)->setAudience($this->settingsOwner(), $setting, $audience);
        $this->showSettings(Wirechat::settings($this->settingsOwner()));
        $this->notifyDone(__('wirechat::toasts.privacy_saved'));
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

        $peer = $this->window()->peopleMatching($this->privacySearch)->get($person);

        abort_unless($peer !== null, 422);

        app(Privacy::class)->setException($this->settingsOwner(), $peer, PrivacySetting::tryFrom($this->privacyList), $allowed);
        $this->privacyList = '';
        $this->privacySearch = '';
        // A block hides online and last seen.
        $this->dispatch('wirechat-presence-refresh');
        $this->notifyDone(__('wirechat::toasts.privacy_saved'));
    }

    public function removePrivacyException(mixed $exception): void
    {
        abort_unless((is_int($exception) || (is_string($exception) && ctype_digit($exception)))
            && $this->panel()->hasPrivacySettings(), 422);

        app(Privacy::class)->removeException($this->settingsOwner(), (int) $exception);
        $this->dispatch('wirechat-presence-refresh');
        $this->notifyDone(__('wirechat::toasts.privacy_saved'));
    }

    private function showSettings(UserSettings $settings): void
    {
        $this->groupsCanAddMe = $settings->groups_can_add_me;
        $this->readReceipts = $settings->read_receipts_enabled;
        $this->typingIndicator = $settings->typing_indicator_enabled;
    }

    public function toggleGroupsCanAddMe(): void
    {
        $this->showSettings(app(WirechatSettingsManager::class)->updateFor($this->settingsOwner(), [
            UserSetting::GROUPS_CAN_ADD_ME->value => ! $this->groupsCanAddMe,
        ]));
        $this->notifyDone(__('wirechat::toasts.privacy_saved'));
    }

    public function toggleReadReceipts(): void
    {
        $this->showSettings(app(WirechatSettingsManager::class)->updateFor($this->settingsOwner(), [
            UserSetting::READ_RECEIPTS->value => ! $this->readReceipts,
        ]));
        $this->notifyDone(__('wirechat::toasts.privacy_saved'));
    }

    public function toggleTypingIndicator(): void
    {
        abort_unless($this->sendsActivity(), 422);

        $this->showSettings(app(WirechatSettingsManager::class)->updateFor($this->settingsOwner(), [
            UserSetting::TYPING_INDICATOR->value => ! $this->typingIndicator,
        ]));
        $this->dispatch('wirechat-presence-refresh');
        $this->notifyDone(__('wirechat::toasts.privacy_saved'));
    }

    /** Whether the panel tells others what a member is typing at all. */
    private function sendsActivity(): bool
    {
        return $this->panel()->hasPresence() && $this->panel()->hasBroadcasting();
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
        return [
            'appName' => config('app.name', __('wirechat::chat.labels.this_app')),
            'showsTypingIndicator' => $this->sendsActivity(),
            ...$this->window()->viewData($this->lastSeenVisibility, $this->lastSeenSearch, $this->privacyList, $this->privacySearch),
        ];
    }

    private function window(): PrivacyWindow
    {
        return new PrivacyWindow($this->panel(), $this->settingsOwner());
    }
}
