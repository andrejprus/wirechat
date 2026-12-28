<?php

namespace Wirechat\Wirechat\Livewire\Chats\Settings;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Enums\AutoArchivePeriod;
use Wirechat\Wirechat\Enums\UserSetting;
use Wirechat\Wirechat\Enums\WaitingReplyDelay;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Services\AutoArchive;
use Wirechat\Wirechat\Services\WirechatSettingsManager;
use Wirechat\Wirechat\Settings\UserSettings;

/** How the chat list arranges itself: unanswered chats back on top, inactive ones into the archive. */
class ChatList extends SettingsPage
{
    use SendsToasts;

    /** Most drafts one browser reports at once. */
    private const int DRAFTS = 500;

    #[Locked]
    public string $waitingReply = 'off';

    #[Locked]
    public string $autoArchive = 'off';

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
    }

    public function setWaitingReply(mixed $delay): void
    {
        $delay = is_string($delay) ? WaitingReplyDelay::tryFrom($delay) : null;

        abort_unless($delay !== null, 422);

        $this->showSettings(app(WirechatSettingsManager::class)->updateFor($this->settingsOwner(), [
            UserSetting::WAITING_REPLY_AFTER->value => $delay->value,
        ]));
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
        $period = is_string($period) ? AutoArchivePeriod::tryFrom($period) : null;

        abort_unless($period !== null && $this->panel()->hasChatArchive(), 422);

        $owner = $this->settingsOwner();
        $this->showSettings(app(WirechatSettingsManager::class)->updateFor($owner, [
            UserSetting::AUTO_ARCHIVE_AFTER->value => $period->value,
        ]));

        $this->notifyDone(__('wirechat::toasts.archiving_saved'));

        if ($period === AutoArchivePeriod::OFF) {
            return;
        }

        $ids = array_slice(array_filter(is_array($drafts) ? $drafts : [], static fn ($id): bool => is_int($id) || (is_string($id) && strlen($id) <= 64)), 0, self::DRAFTS);

        if ($ids !== []) {
            Wirechat::participantModelClass()::query()->whereParticipantable($owner)->whereIn('conversation_id', $ids)
                ->toBase()->update(['drafted_at' => now()]);
        }

        app(AutoArchive::class)->run($owner);
        $this->dispatch('refresh-chats');
    }

    private function showSettings(UserSettings $settings): void
    {
        $this->waitingReply = $settings->waiting_reply_after;
        $this->autoArchive = $settings->auto_archive_after;
    }

    protected function settingsOwner(): Model
    {
        $owner = auth()->user();

        abort_unless($owner instanceof Model, 401);

        return $owner;
    }

    /**
     * The picture of each delay: none for "off", then a colour of its own, shortest first.
     *
     * @param  list<string>  $options
     * @return array<string, array{string, string}>
     */
    private function delayGlyphs(array $options): array
    {
        $colours = [
            'text-sky-600 dark:text-sky-400', 'text-emerald-600 dark:text-emerald-400', 'text-amber-600 dark:text-amber-400',
            'text-orange-600 dark:text-orange-400', 'text-violet-600 dark:text-violet-400', 'text-pink-600 dark:text-pink-400',
        ];
        $glyphs = [];
        $shown = 0;

        foreach ($options as $option) {
            $glyphs[$option] = $option === 'off' ? ['ban', 'text-red-600 dark:text-red-400'] : ['clock', $colours[$shown++ % count($colours)]];
        }

        return $glyphs;
    }

    public function render()
    {
        $choices = [
            'waiting' => [
                'value' => $this->waitingReply,
                'options' => array_column(WaitingReplyDelay::cases(), 'value'),
                'glyphs' => $this->delayGlyphs(array_column(WaitingReplyDelay::cases(), 'value')),
                'method' => 'setWaitingReply',
                'action' => null,
            ],
        ];

        if ($this->panel()->hasChatArchive()) {
            $choices['archive'] = [
                'value' => $this->autoArchive,
                'options' => array_column(AutoArchivePeriod::cases(), 'value'),
                'glyphs' => $this->delayGlyphs(array_column(AutoArchivePeriod::cases(), 'value')),
                'method' => 'setAutoArchive',
                // The browser adds what only it knows: where unsent text is.
                'action' => 'choose',
            ];
        }

        return view('wirechat::livewire.chats.settings.chat-list', ['choices' => $choices]);
    }
}
