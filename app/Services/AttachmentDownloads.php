<?php

namespace Wirechat\Wirechat\Services;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\MessageSignatures;

/**
 * A file of a chat that somebody saves: whether it may be, under which name, and
 * the answer that sends it. The same file routes serve it in place by these rules.
 */
class AttachmentDownloads
{
    public function find(int $id): Attachment
    {
        return Wirechat::attachmentModelClass()::query()->find($id) ?? abort(404);
    }

    /** The chat that the file belongs to, through its message, its group or itself. */
    public function conversationOf(Attachment $attachment): ?Conversation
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

    /**
     * A signed-in user who may not have the file gets the same 404 as for a
     * file that does not exist, so attachments cannot be probed.
     */
    public function authorize(Model|Authenticatable $viewer, ?Conversation $conversation, ?Panel $panel): void
    {
        abort_unless($conversation !== null && Access::conversation($viewer, 'viewChat', $conversation), 404);
        abort_if($conversation->hidesAttachmentsFrom($viewer, $panel), 404);
        abort_if(app(ChatLocks::class)->isClosed($conversation->getKey(), $viewer), 404);
    }

    /** The name the sender gave the file, never the one it is stored under. */
    public function name(Attachment $attachment): string
    {
        $name = preg_replace('/[\x00-\x1f\x7f]/', '', Str::afterLast(str_replace('\\', '/', (string) $attachment->original_name), '/'));

        return blank($name) || in_array($name, ['.', '..'], true) ? 'attachment' : $name;
    }

    /**
     * The file, after authorize(). A file whose message was altered in the database is not sent.
     *
     * @param  Closure(string): string  $disk  the disk that holds the file at a path
     * @param  Closure(): string  $name
     */
    public function stream(Attachment $attachment, Closure $disk, Closure $name): StreamedResponse
    {
        abort_unless(app(MessageSignatures::class)->fileIntact($attachment), 404);

        $path = $attachment->file_path ?? $attachment->file_name;
        $files = Storage::disk($disk((string) $path));
        abort_unless(filled($path) && $files->exists($path), 404);

        return $files->download($path, $name());
    }
}
