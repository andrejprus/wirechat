<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesOwner;
use Wirechat\Wirechat\Services\AttachmentDownloads;
use Wirechat\Wirechat\Services\OpenChat;
use Wirechat\Wirechat\Support\ClientValues;
use Wirechat\Wirechat\Ui\State\ChatState;

/**
 * Saves a file of the open chat, for the plain link of the Vue chat. The request
 * carries no header of the screen's: the session says who asks, and the guards of
 * the chat and of the file decide.
 */
class DownloadController
{
    use ResolvesOwner;

    public function __construct(private readonly ChatState $state, private readonly AttachmentDownloads $downloads) {}

    /** The file is named by its own token (`file`), or by the token of its message (`message`). */
    public function show(Request $request, string $conversation): StreamedResponse
    {
        $panel = Wirechat::currentPanel() ?? abort(404);
        $viewer = $this->settingsOwner();

        [$chat, $secret] = $this->state->open($panel, $viewer, $conversation);
        abort_if($secret !== null, 404);

        $file = $request->query('file');
        $message = $request->query('message');
        $token = $file ?? $message;
        abort_unless(($file === null) !== ($message === null) && is_string($token) && strlen($token) <= 4000, 422);

        if ($message !== null) {
            abort_unless($panel->hasDownloadAttachmentAction(), 403);
            $id = app(OpenChat::class)->message($panel, $viewer, $chat, $token)->attachment?->getKey() ?? abort(404);
        } else {
            $id = ClientValues::recordKey($token);
        }

        $attachment = $this->downloads->find((int) $id);
        $of = $this->downloads->conversationOf($attachment);
        abort_unless((string) $of?->getKey() === (string) $chat->getKey(), 404);
        $this->downloads->authorize($viewer, $of, $panel);

        $response = $this->downloads->stream(
            $attachment,
            static fn (string $path): string => Wirechat::storage()->diskOf($path),
            fn (): string => $this->downloads->name($attachment),
        );
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
