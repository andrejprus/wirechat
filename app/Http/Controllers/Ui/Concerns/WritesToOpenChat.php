<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesOwner;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ActionLimits;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Ui\State\OpenChatWrite;
use Wirechat\Wirechat\Ui\UiResponse;

/** How an endpoint that acts on an open chat begins, and the account's limits that it counts. */
trait WritesToOpenChat
{
    use ResolvesOwner;

    /**
     * Runs the request once the guards of the chat's window have passed. A secret
     * chat is read and written on its own page: the screen is sent there.
     *
     * @param  Closure(OpenChatWrite): (UiResponse|JsonResponse)  $write
     */
    private function inChat(string $conversation, Closure $write): UiResponse|JsonResponse
    {
        $chat = OpenChatWrite::of($this->panel(), $this->settingsOwner(), $conversation);

        return is_string($chat) ? UiResponse::make()->redirect($chat) : $write($chat);
    }

    /**
     * Counts one attempt at what ActionLimits names, and keeps the words to say
     * when that was one too many.
     *
     * @return Closure(): bool
     */
    private function within(string $action, ?Model $viewer, ?string &$warning): Closure
    {
        return static function () use ($action, $viewer, &$warning): bool {
            if (app(ActionLimits::class)->attempt($action, $viewer)) {
                return true;
            }

            $warning = (string) __('wirechat::chat.messages.rate_limit');

            return false;
        };
    }

    private function warned(UiResponse $answer, ?string $warning): UiResponse
    {
        return $warning === null ? $answer : $answer->toast($warning, type: ToastType::Warning);
    }

    private function panel(): Panel
    {
        return Wirechat::currentPanel() ?? abort(404);
    }
}
