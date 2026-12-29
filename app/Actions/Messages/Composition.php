<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Wirechat\Wirechat\Models\Message;

/** What the composer holds at the moment of a send, as the screen that sends it knows it. */
final readonly class Composition
{
    /**
     * @param  mixed  $body  the typed text, as it came: the send validates it
     * @param  array<array-key, mixed>  $media  the files picked as photos or videos
     * @param  array<array-key, mixed>  $files  the files picked as files
     * @param  ?Message  $reply  the message being answered
     * @param  array{id: int, text: string, offset: int}|null  $quote  the chosen part of it
     * @param  array<array-key, mixed>  $mentionIds  participants the browser picked
     * @param  array<string, list<int>>  $photoTags  temporary file name => participants named on the photo
     * @param  mixed  $token  the name the browser gives this send, stored with it
     * @param  ?string  $attempt  changes with every send that the composer is emptied after
     */
    public function __construct(
        public mixed $body = null,
        public array $media = [],
        public array $files = [],
        public ?Message $reply = null,
        public ?array $quote = null,
        public array $mentionIds = [],
        public array $photoTags = [],
        public mixed $token = null,
        public ?string $attempt = null,
    ) {}

    public function text(): string
    {
        return is_string($this->body) ? $this->body : '';
    }

    /** @return array<array-key, mixed> the files that go with the text, photos and videos first */
    public function attachments(): array
    {
        return array_merge($this->media, $this->files);
    }

    /** @return list<string> the temporary names of the uploads held */
    public function uploadNames(): array
    {
        return array_values(array_map(
            static fn (TemporaryUploadedFile $upload): string => $upload->getFilename(),
            array_filter($this->attachments(), static fn ($upload): bool => $upload instanceof TemporaryUploadedFile),
        ));
    }
}
