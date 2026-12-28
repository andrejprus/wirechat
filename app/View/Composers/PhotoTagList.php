<?php

namespace Wirechat\Wirechat\View\Composers;

use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Support\Access;

/**
 * livewire.chat.partials.photo-tags: the people named on a sent photo.
 */
class PhotoTagList extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $chat = $this->renderedBy($component, Chat::class);
        $message = $data['message'];
        $viewer = $chat->auth;
        // In a private chat the other person's name would lead to the chat already open.
        $opens = $viewer !== null && $chat->conversation->isGroup() && Access::createChats($viewer);
        $tags = [];

        foreach ((array) ($message->meta['mentions'] ?? []) as $index => $mention) {
            if (! is_int($index) || ! is_string($mention['label'] ?? null)) {
                continue;
            }

            $own = $viewer instanceof Model && ($mention['type'] ?? null) === $viewer->getMorphClass()
                && (string) ($mention['id'] ?? '') === (string) $viewer->getKey();
            $tags[] = ['index' => $index, 'label' => $mention['label'], 'own' => $own, 'opens' => $opens && ! $own];
        }

        return ['tags' => $tags, 'token' => $tags === [] ? null : encrypt($message->id)];
    }
}
