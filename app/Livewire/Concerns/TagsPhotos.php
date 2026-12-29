<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Wirechat\Wirechat\Actions\Chats\OpenChatFromMessage;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\Mentions;

/** The text drawn onto a picked photo and the people named on it. */
trait TagsPhotos
{
    /**
     * Temporary file name of a picked photo => ids of the participants on it.
     *
     * @var array<string, list<int>>
     */
    #[Locked]
    public array $photoTags = [];

    /**
     * Who may be named on a photo: members of this group, or the two people of this private chat.
     *
     * @return list<array{id: int, name: string, username: ?string, avatar: ?string}>
     */
    #[Renderless]
    public function photoTagCandidates(mixed $search): array
    {
        if (! is_string($search) || mb_strlen($search) > 50 || ! $this->authParticipant || ! $this->canTagPhotos()
            || ! $this->canStillRead() || ! $this->postingAllowed || ! $this->withinRateLimit('mentions')) {
            return [];
        }

        return $this->suggestedMembers($this->conversation->participants(), $search);
    }

    /**
     * Keeps what the photo editor changed: the picture drawn anew takes the place of
     * the one it was made from, and the people named on it go along.
     */
    public function applyPhotoEdit(mixed $name, mixed $replacement, mixed $ids): void
    {
        abort_unless(is_string($name) && ($replacement === null || is_string($replacement)) && is_array($ids), 422);
        $this->authorizeSend();
        abort_unless($this->panel()->hasMediaUploads(), 403);

        $uploads = [];
        foreach ($this->media as $upload) {
            if ($upload instanceof TemporaryUploadedFile) {
                $uploads[$upload->getFilename()] = $upload;
            }
        }

        // Removed or sent in the meantime.
        if (! isset($uploads[$name]) || ($replacement !== null && ($replacement === $name || ! isset($uploads[$replacement])))) {
            $this->refreshComposerPreviews();

            return;
        }

        if ($replacement !== null) {
            $drawn = $uploads[$replacement];
            $original = $uploads[$name];
            unset($uploads[$replacement], $this->photoTags[$name]);
            $this->media = array_values(array_map(
                static fn (TemporaryUploadedFile $upload): TemporaryUploadedFile => $upload === $original ? $drawn : $upload,
                $uploads,
            ));
            rescue(static fn () => $original->delete());
            $name = $replacement;
        }

        $tagged = $this->canTagPhotos() ? Mentions::members($this->conversation, $ids)->modelKeys() : [];
        if ($tagged === []) {
            unset($this->photoTags[$name]);
        } else {
            $this->photoTags[$name] = array_values(array_map(intval(...), $tagged));
        }

        $this->refreshComposerPreviews();
    }

    /** The chat with a person named on a sent photo. Who that is comes from the stored message. */
    public function openTaggedPerson(string $id, int $index): mixed
    {
        $conversation = app(OpenChatFromMessage::class)->taggedPerson(
            $this->panel(), $this->auth, $this->conversation, $id, $index,
            fn (): bool => $this->withinRateLimit('chats'),
            fn (string $warning) => $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $warning),
        );

        return $conversation ? $this->navigateToChat($conversation->getKey()) : null;
    }

    private function canTagPhotos(): bool
    {
        return Mentions::canTag($this->conversation);
    }

    /** Tags of photos that were sent or removed are forgotten. */
    private function prunePhotoTags(): void
    {
        $names = [];
        foreach ($this->media as $upload) {
            if ($upload instanceof TemporaryUploadedFile) {
                $names[$upload->getFilename()] = true;
            }
        }

        $this->photoTags = array_intersect_key($this->photoTags, $names);
    }
}
