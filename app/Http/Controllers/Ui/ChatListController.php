<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui;

use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesOwner;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Ui\State\ChatListState;
use Wirechat\Wirechat\Ui\UiResponse;

/**
 * The reads of the chat list for its Vue screen. The routes run the panel's guards and
 * middleware, compare the viewer and gate the screen before this.
 */
class ChatListController
{
    use ResolvesOwner;

    public function __construct(private readonly ChatListState $state) {}

    public function menu(string $conversation): UiResponse
    {
        return UiResponse::make($this->state->menu($this->panel(), $this->settingsOwner(), $conversation));
    }

    private function panel(): Panel
    {
        return Wirechat::currentPanel() ?? abort(404);
    }
}
