<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Ui\Presenters\AttachmentPresenter;

/**
 * livewire.chat.partials.file.
 */
class FileAttachment extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        return app(AttachmentPresenter::class)->file($data['attachment']) + [
            'usesSolidOutgoingTone' => ($data['belongsToAuth'] ?? false) && ($data['hasSolidColorTone'] ?? false),
        ];
    }
}
