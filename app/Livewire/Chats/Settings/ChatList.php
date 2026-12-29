<?php

namespace Wirechat\Wirechat\Livewire\Chats\Settings;

use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesOwner;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Services\ChatListSettings;
use Wirechat\Wirechat\Settings\UserSettings;
use Wirechat\Wirechat\Ui\Presenters\ChatListSettingsPresenter;
use Wirechat\Wirechat\Ui\Screen;
use Wirechat\Wirechat\Ui\Screens;

/** How the chat list arranges itself: unanswered chats back on top, inactive ones into the archive. */
class ChatList extends SettingsPage
{
    use ResolvesOwner;
    use SendsToasts;

    /** How the view here sends a choice of each group. */
    private const array WIRING = [
        'waiting' => ['method' => 'setWaitingReply', 'action' => null],
        // The browser adds what only it knows: where unsent text is.
        'archive' => ['method' => 'setAutoArchive', 'action' => 'choose'],
    ];

    #[Locked]
    public string $waitingReply = 'off';

    #[Locked]
    public string $autoArchive = 'off';

    /** Chosen once, at mount: a later request never changes what the window is drawn with. */
    #[Locked]
    public bool $vue = false;

    #[\Override]
    protected function toastsWhenBusy(string $methodName): bool
    {
        return in_array($methodName, ['setWaitingReply', 'setAutoArchive'], true);
    }

    #[\Override]
    public function mount(): void
    {
        parent::mount();

        $this->showSettings(Wirechat::settings($this->settingsOwner()));
        $this->vue = app(Screens::class)->draws(Screen::ChatListSettings);
    }

    public function setWaitingReply(mixed $delay): void
    {
        $this->showSettings(app(ChatListSettings::class)->setWaitingReply($this->settingsOwner(), $delay));
        $this->dispatch('refresh-chats');
        $this->notifyDone(__('wirechat::toasts.reminder_saved'));
    }

    /**
     * Turning it on archives what is inactive already.
     *
     * @param  mixed  $drafts  ids of the chats this browser holds unsent text for, which stay where they are
     */
    public function setAutoArchive(mixed $period, mixed $drafts = []): void
    {
        $owner = $this->settingsOwner();
        $settings = app(ChatListSettings::class)->setAutoArchive($owner, $this->panel(), $period, $drafts);

        $this->showSettings($settings);
        $this->notifyDone(__('wirechat::toasts.archiving_saved'));

        if (app(ChatListSettings::class)->archiveInactive($owner, $settings)) {
            $this->dispatch('refresh-chats');
        }
    }

    private function showSettings(UserSettings $settings): void
    {
        $this->waitingReply = $settings->waiting_reply_after;
        $this->autoArchive = $settings->auto_archive_after;
    }

    public function render()
    {
        $screen = app(ChatListSettingsPresenter::class)->present($this->panel(), $this->waitingReply, $this->autoArchive);

        // The window of the Vue screen is its mount point, which later redraws leave alone.
        if ($this->vue) {
            return view('wirechat::livewire.chats.settings.vue-page', [
                'screen' => Screen::ChatListSettings->value,
                'state' => $this->vueState($screen),
            ]);
        }

        $choices = [];

        foreach ($screen['groups'] as $group) {
            $options = array_column($group['options'], null, 'value');

            $choices[$group['key']] = [
                'label' => $group['label'],
                'description' => $group['description'],
                'value' => $group['value'],
                'options' => array_keys($options),
                'labels' => array_column($group['options'], 'label', 'value'),
                'glyphs' => array_map(static fn (array $option): array => [$option['glyph']['name'], $option['glyph']['class']], $options),
                ...self::WIRING[$group['key']],
            ];
        }

        return view('wirechat::livewire.chats.settings.chat-list', [
            'heading' => $screen['strings']['heading'],
            'choices' => $choices,
        ]);
    }

    /**
     * What the Vue screen starts from, and where it reads and writes.
     *
     * @param  array<string, mixed>  $screen
     */
    private function vueState(array $screen): string
    {
        $panel = $this->panel()->getId();

        return json_encode([
            ...$screen,
            'id' => $this->getId(),
            'panel' => $panel,
            'viewer' => $this->wirechatViewer,
            'base' => route("wirechat.ui.{$panel}.settings.chat-list", [], false),
            // Where the browser keeps the drafts of this account.
            'scope' => $panel.':'.$this->wirechatViewer,
        ], JSON_THROW_ON_ERROR);
    }
}
