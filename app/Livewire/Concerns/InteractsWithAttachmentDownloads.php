<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Renderless;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\MessageSignatures;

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
        $attachment = Wirechat::attachmentModelClass()::query()->find($attachmentId) ?? abort(404);
        $this->authorizeAttachmentDownload($attachment);
        abort_unless(app(MessageSignatures::class)->fileIntact($attachment), 404);

        $path = $attachment->file_path ?? $attachment->file_name;
        $disk = Storage::disk($this->storageDisk((string) $path));
        abort_unless(filled($path) && $disk->exists($path), 404);

        return $disk->download($path, $this->downloadName($attachment));
    }

    /** The name the sender gave the file, never the one it is stored under. */
    protected function downloadName(Attachment $attachment): string
    {
        $name = preg_replace('/[\x00-\x1f\x7f]/', '', Str::afterLast(str_replace('\\', '/', (string) $attachment->original_name), '/'));

        return blank($name) || in_array($name, ['.', '..'], true) ? 'attachment' : $name;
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

        abort_unless($conversation !== null && Access::conversation($auth, 'viewChat', $conversation), 404);

        $panel = method_exists($this, 'panel') ? $this->panel() : Wirechat::currentPanel();

        abort_if($conversation->hidesAttachmentsFrom($auth, $panel), 404);
        abort_if(app(ChatLocks::class)->isClosed($conversation->getKey(), $auth), 404);
    }

    protected function resolveAttachmentConversation(Attachment $attachment): ?Conversation
    {
        $attachable = $attachment->attachable()->first();
        // Kept for the signature check, which looks at the same message.
        $attachment->setRelation('attachable', $attachable);

        if (! $attachable instanceof Model) {
            return null;
        }

        if ($attachable instanceof Message) {
            return $attachable->conversation;
        }

        if ($attachable instanceof Group) {
            return $attachable->conversation;
        }

        if ($attachable instanceof Conversation) {
            return $attachable;
        }

        return null;
    }

    /** The disk that holds the file at the path. */
    protected function storageDisk(string $path = ''): string
    {
        return Wirechat::storage()->diskOf($path);
    }
}
