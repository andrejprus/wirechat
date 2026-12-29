<?php

namespace Wirechat\Wirechat\Actions\Messages;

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
     */
    public function __construct(
        public mixed $body = null,
        public array $media = [],
        public array $files = [],
        public ?Message $reply = null,
        public ?array $quote = null,
        public array $mentionIds = [],
        public array $photoTags = [],
    ) {}
}
