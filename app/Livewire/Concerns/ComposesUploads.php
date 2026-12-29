<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use League\Flysystem\FilesystemException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\SendTokens;
use Wirechat\Wirechat\View\Composers\ChatFooter;

/** The photos, files and recording picked in the composer. */
trait ComposesUploads
{
    public function resetAttachmentErrors()
    {
        $this->resetErrorBag(['media', 'media.*', 'files', 'files.*']);
        $this->refreshComposerPreviews();
    }

    public function updatedRecording(): void
    {
        $this->resetErrorBag('recording');

        // The local recorder owns the preview. Livewire still returns the
        // upload event and file reference. Sending needs the entire window.
        if ($this->recording instanceof TemporaryUploadedFile
            && ($this->panel()->hasVoiceMessages() || $this->panel()->hasVideoMessages())
            && $this->canKeepChatWindow(['_finishUpload']) && $this->postingAllowed) {
            $this->skipRender();
        }
    }

    /**
     * Puts the pending attachments of one kind in the order of the given temporary
     * file names. Anything but each current name exactly once changes nothing.
     */
    public function reorderUploads(mixed $field, mixed $names): void
    {
        abort_unless(in_array($field, ['files', 'media'], true) && is_array($names), 422);

        $uploads = [];
        foreach ($this->{$field} as $upload) {
            if ($upload instanceof TemporaryUploadedFile) {
                $uploads[$upload->getFilename()] = $upload;
            }
        }

        $ordered = [];
        foreach ($names as $name) {
            if (is_string($name) && isset($uploads[$name])) {
                $ordered[$name] = $uploads[$name];
            }
        }

        // A list from before another upload or removal is not applied.
        if (count($names) === count($this->{$field}) && count($ordered) === count($names)) {
            $this->{$field} = array_values($ordered);
        }

        $this->refreshComposerPreviews();
    }

    public function updatedFiles(): void
    {
        $this->checkUploads('files', updated: true);
        $this->refreshComposerPreviews();
    }

    public function updatedMedia(): void
    {
        $this->checkUploads('media', updated: true);
        $this->refreshComposerPreviews();
    }

    /**
     * Keep mutations on the ordinary component request queue. In particular,
     * removeReply() also runs inside send and delete, which need a full render.
     */
    private function refreshComposerPreviews(): void
    {
        $methods = [
            'setReply', 'setQuotedReply', 'removeReply', 'resetAttachmentErrors', '_finishUpload', '_removeUpload', 'reorderUploads', 'applyPhotoEdit',
        ];
        if (! $this->canKeepChatWindow($methods)) {
            return;
        }

        if (! $this->postingAllowed) {
            return;
        }

        $this->renderIsland('composer-previews', with: ['onlyPreviews' => true]);
    }

    /** @param  list<string>  $methods */
    private function canKeepChatWindow(array $methods): bool
    {
        // Files that left with a stored send are settled by a render of the whole chat.
        return static::class === self::class
            && ! $this->uploadFailed && $this->deliveredSends === []
            && ! $this->canRespondToMessageRequest && ! $this->hasPendingOutgoingMessageRequest
            && $this->requestCanRenderIsland($methods, $this->liveTypedProperties())
            && ChatFooter::canKeepWindow()
            && $this->liveViewIsCurrent();
    }

    /**
     * Only the shipped island opts out of the parent render. A published view
     * without this boundary still gets the entire component through render().
     */
    protected function showComposerPreviews(bool $onlyPreviews): bool
    {
        if ($onlyPreviews) {
            $this->skipRender();
        }

        return ! $this->conversationUnavailable && ! $this->canRespondToMessageRequest
            && ($this->replyMessage || $this->files || $this->media || $this->getErrorBag()->hasAny(['files', 'files.*', 'media', 'media.*']))
            && $this->postingAllowed;
    }

    /** An expired selection must neither break the preview nor send its caption alone. */
    private function checkUploads(string $field, bool $updated = false): void
    {
        if ($updated) {
            $this->resetErrorBag([$field, $field.'.*']);
        }

        $uploads = $this->{$field};
        $available = array_filter($uploads, static function ($file): bool {
            try {
                return $file instanceof TemporaryUploadedFile && $file->exists();
            } catch (FilesystemException $e) {
                report($e);

                return false;
            }
        });

        $this->{$field} = array_values($available);
        $missing = array_diff_key($uploads, $available);

        // A file that left with a stored message is sent, not lost.
        if ($missing !== [] && $this->authParticipant !== null) {
            $names = array_map(
                static fn (TemporaryUploadedFile $file): string => $file->getFilename(),
                array_filter($missing, static fn ($file): bool => $file instanceof TemporaryUploadedFile),
            );
            ['uploads' => $sent, 'sends' => $sends] = SendTokens::withUploads($this->authParticipant, $names);
            $missing = array_diff_key($missing, $sent);
            array_push($this->deliveredSends, ...$sends);
        }

        if ($missing !== []) {
            $this->uploadFailed = true;
            $message = __('wirechat::chat.labels.upload_failed');
            $this->addError($field, $message);
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: $message);
        }

    }
}
