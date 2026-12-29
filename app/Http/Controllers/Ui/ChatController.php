<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui;

use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesOwner;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Ui\State\ChatState;
use Wirechat\Wirechat\Ui\UiResponse;

/**
 * The reads of an open chat for its Vue screen. The routes run the panel's guards and
 * middleware, compare the viewer, gate the screen and run the chat middleware before this.
 */
class ChatController
{
    use ResolvesOwner;

    public function __construct(private readonly ChatState $state) {}

    /** Whether the chat is still open to the viewer. A refusal says why it no longer is. */
    public function check(string $conversation): UiResponse
    {
        [, $page] = $this->state->open($this->panel(), $this->settingsOwner(), $conversation);

        return $page === null ? UiResponse::make(['locked' => false]) : UiResponse::make()->redirect($page);
    }

    private function panel(): Panel
    {
        return Wirechat::currentPanel() ?? abort(404);
    }
}
