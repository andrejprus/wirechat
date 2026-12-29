<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;

/**
 * The answer to a message request, given in the open chat. The caller has checked
 * that the viewer may view the chat and that no PIN closes it.
 */
class AnswerMessageRequest
{
    /** @param  Closure(): bool  $awaited  whether the chat waits for this viewer's answer, as the screen knows it */
    public function accept(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation, Closure $awaited): void
    {
        $this->authorize($panel, $viewer, $awaited);

        $request = $conversation->pendingMessageRequestFor($viewer);

        app(AcceptMessageRequest::class)->handle($conversation, $viewer, $request?->sender, $panel->getId(), rescueTouch: true);
    }

    /** @param  Closure(): bool  $awaited */
    public function dismiss(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation, Closure $awaited): void
    {
        $this->authorize($panel, $viewer, $awaited);

        $request = $conversation->pendingMessageRequestFor($viewer);

        // False when another tab accepted or dismissed it first.
        abort_unless(
            app(DismissMessageRequest::class)->handle($conversation, $viewer, $request?->sender, $panel->getId()),
            404,
            __('wirechat::errors.request_not_found'),
        );
    }

    /**
     * @param  Closure(): bool  $awaited
     *
     * @phpstan-assert !null $viewer
     */
    private function authorize(Panel $panel, Model|Authenticatable|null $viewer, Closure $awaited): void
    {
        abort_unless($viewer !== null, 401);
        abort_unless($panel->hasMessageRequests(), 404);
        abort_unless($awaited(), 403);
    }
}
