<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui\Concerns;

use Closure;
use Illuminate\Http\JsonResponse;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesOwner;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Ui\State\OpenChatWrite;
use Wirechat\Wirechat\Ui\UiResponse;

/** How an endpoint that writes into an open chat begins. */
trait WritesToOpenChat
{
    use ResolvesOwner;

    /**
     * Runs the write once the guards of the chat's window have passed. A secret
     * chat is written on its own page: the screen is sent there.
     *
     * @param  Closure(OpenChatWrite): (UiResponse|JsonResponse)  $write
     */
    private function inChat(string $conversation, Closure $write): UiResponse|JsonResponse
    {
        $chat = OpenChatWrite::of($this->panel(), $this->settingsOwner(), $conversation);

        return is_string($chat) ? UiResponse::make()->redirect($chat) : $write($chat);
    }

    private function panel(): Panel
    {
        return Wirechat::currentPanel() ?? abort(404);
    }
}
