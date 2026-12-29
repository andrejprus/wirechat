<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui;

use Illuminate\Http\Request;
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

    public function window(Request $request, string $conversation): UiResponse
    {
        return $this->answer($this->state->window($this->panel(), $this->settingsOwner(), $conversation, $request->query()));
    }

    public function sync(Request $request, string $conversation): UiResponse
    {
        return $this->answer($this->state->sync($this->panel(), $this->settingsOwner(), $conversation, $request->query()));
    }

    public function header(string $conversation): UiResponse
    {
        return $this->answer($this->state->header($this->panel(), $this->settingsOwner(), $conversation));
    }

    /** Whether the chat is still open to the viewer. A refusal says why it no longer is. */
    public function check(string $conversation): UiResponse
    {
        [, $page] = $this->state->open($this->panel(), $this->settingsOwner(), $conversation);

        return $this->answer($page ?? ['locked' => false]);
    }

    /**
     * A secret chat is read on its own page: the page is sent there.
     *
     * @param  array<string, mixed>|string  $read
     */
    private function answer(array|string $read): UiResponse
    {
        return is_string($read) ? UiResponse::make()->redirect($read) : UiResponse::make($read);
    }

    private function panel(): Panel
    {
        return Wirechat::currentPanel() ?? abort(404);
    }
}
