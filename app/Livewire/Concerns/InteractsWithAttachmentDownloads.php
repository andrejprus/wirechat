<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Livewire\Attributes\Renderless;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\AttachmentDownloads;

trait InteractsWithAttachmentDownloads
{
    use DecryptsClientValues;

    /**
     * Download an attachment by encrypted ID.
     *
     * This is intended to be called from a Livewire action:
     *   wire:click="download('{{ encrypt($attachment->id) }}')"
     */
    #[Renderless]
    public function download(string $encryptedId): StreamedResponse
    {
        return $this->completeDownload((int) $this->decryptRecordKey($encryptedId));
    }

    protected function completeDownload(int $attachmentId): StreamedResponse
    {
        $downloads = app(AttachmentDownloads::class);
        $attachment = $downloads->find($attachmentId);
        $this->authorizeAttachmentDownload($attachment);

        return $downloads->stream(
            $attachment,
            fn (string $path): string => $this->storageDisk($path),
            fn (): string => $this->downloadName($attachment),
        );
    }

    /** The name the sender gave the file, never the one it is stored under. */
    protected function downloadName(Attachment $attachment): string
    {
        return app(AttachmentDownloads::class)->name($attachment);
    }

    /**
     * A signed-in user who may not have the file gets the same 404 as for a
     * file that does not exist, so attachments cannot be probed.
     */
    protected function authorizeAttachmentDownload(Attachment $attachment): void
    {
        $auth = auth()->user();

        abort_unless($auth !== null, 401);

        $conversation = $this->resolveAttachmentConversation($attachment);
        $panel = method_exists($this, 'panel') ? $this->panel() : Wirechat::currentPanel();

        app(AttachmentDownloads::class)->authorize($auth, $conversation, $panel);
    }

    protected function resolveAttachmentConversation(Attachment $attachment): ?Conversation
    {
        return app(AttachmentDownloads::class)->conversationOf($attachment);
    }

    /** The disk that holds the file at the path. */
    protected function storageDisk(string $path = ''): string
    {
        return Wirechat::storage()->diskOf($path);
    }
}
