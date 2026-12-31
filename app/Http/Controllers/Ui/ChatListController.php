<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui;

use Illuminate\Http\Request;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesOwner;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ChatHandoffs;
use Wirechat\Wirechat\Support\Access;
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

    public function index(Request $request): UiResponse
    {
        return UiResponse::make($this->state->rows($this->panel(), $this->settingsOwner(), $request->query()));
    }

    public function menu(string $conversation): UiResponse
    {
        return UiResponse::make($this->state->menu($this->panel(), $this->settingsOwner(), $conversation));
    }

    /**
     * What another page left in the session for the list to open: an invite or a
     * chat. It is taken, so each is answered once, as the Livewire list takes it
     * when it is drawn. Whether the chat may be read is checked when it is opened.
     */
    public function handoffs(): UiResponse
    {
        $panel = $this->panel();
        abort_unless(Access::panel($this->settingsOwner(), $panel), 403);
        $taken = app(ChatHandoffs::class)->pull($panel);

        return UiResponse::make(['conversation' => $taken['conversationId'], 'inviteToken' => $taken['inviteToken']]);
    }

    private function panel(): Panel
    {
        return Wirechat::currentPanel() ?? abort(404);
    }

    /** The search, the chosen list and the depth, kept in the session for the next visit of the page. */
    public function keep(Request $request): UiResponse
    {
        $this->state->keep($this->panel(), $this->settingsOwner(), $request->only(['search', 'list', 'window']));

        return UiResponse::make();
    }
}
