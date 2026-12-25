<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;

/**
 * livewire.chat.partials.file.
 */
class FileAttachment extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $extension = str($data['attachment']->extension ?: 'file')->upper()->toString();

        return [
            'fileExtension' => $extension,
            'fileIconExtension' => str($extension)->limit(4, '')->toString(),
            'usesSolidOutgoingTone' => ($data['belongsToAuth'] ?? false) && ($data['hasSolidColorTone'] ?? false),
        ];
    }
}
