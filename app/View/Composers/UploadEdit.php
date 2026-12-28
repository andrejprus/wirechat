<?php

namespace Wirechat\Wirechat\View\Composers;

use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Support\Mentions;

/**
 * livewire.chat.partials.upload-edit.
 */
class UploadEdit extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $chat = $this->renderedBy($component, Chat::class);
        $ids = $chat->photoTags[$data['upload']->getFilename()] ?? [];
        $tags = [];

        foreach (Mentions::members($chat->conversation, $ids) as $participant) {
            $account = $participant->getRelationValue('participantable');
            if ($account instanceof Model) {
                $tags[] = ['id' => (int) $participant->getKey(), 'name' => Mentions::label($account)];
            }
        }

        return ['tags' => $tags];
    }
}
