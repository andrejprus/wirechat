<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui;

use Illuminate\Http\Request;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chats\Settings\ChatList;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesOwner;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ChatListSettings;
use Wirechat\Wirechat\Settings\UserSettings;
use Wirechat\Wirechat\Ui\Presenters\ChatListSettingsPresenter;
use Wirechat\Wirechat\Ui\UiResponse;

/**
 * The "Chat list" settings window for its Vue screen. The routes run the panel's guards and
 * middleware, compare the viewer and gate the screen before this.
 */
class ChatListSettingsController
{
    use ResolvesOwner;

    public function __construct(
        private readonly ChatListSettings $settings,
        private readonly ChatListSettingsPresenter $presenter,
    ) {}

    public function show(): UiResponse
    {
        $panel = $this->panel();

        return UiResponse::make($this->shown($panel, Wirechat::settings($this->settingsOwner())));
    }

    public function waitingReply(Request $request): UiResponse
    {
        $panel = $this->panel();
        $saved = $this->settings->setWaitingReply($this->settingsOwner(), $request->input('delay'));

        return UiResponse::make($this->shown($panel, $saved))
            ->event('refresh-chats')
            ->toast((string) __('wirechat::toasts.reminder_saved'));
    }

    public function autoArchive(Request $request): UiResponse
    {
        $panel = $this->panel();
        $owner = $this->settingsOwner();
        $saved = $this->settings->setAutoArchive($owner, $panel, $request->input('period'));
        $response = UiResponse::make($this->shown($panel, $saved))->toast((string) __('wirechat::toasts.archiving_saved'));

        if ($this->settings->archiveInactive($owner, $saved, $request->input('drafts'))) {
            $response->event('refresh-chats');
        }

        return $response;
    }

    /** The panel, once the window is open on it: the component checks this before every action. */
    private function panel(): Panel
    {
        $panel = Wirechat::currentPanel() ?? abort(404);
        ChatList::authorizeDialogAccess($panel, []);

        return $panel;
    }

    /** @return array<string, mixed> */
    private function shown(Panel $panel, UserSettings $settings): array
    {
        return $this->presenter->present($panel, $settings->waiting_reply_after, $settings->auto_archive_after);
    }
}
