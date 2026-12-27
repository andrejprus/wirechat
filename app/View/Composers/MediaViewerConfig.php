<?php

namespace Wirechat\Wirechat\View\Composers;

use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;

/**
 * livewire.chat.partials.media-viewer.
 */
class MediaViewerConfig extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $chat = $this->renderedBy($component, Chat::class);
        $panel = $chat->panel();
        $route = "wirechat.media.{$panel->getId()}";

        return [
            'viewer' => Route::has($route) && ! $chat->attachmentsHidden ? [
                'url' => route($route, ['conversation' => $data['conversation']->getKey()], false),
                'conversation' => (string) $data['conversation']->getKey(),
                'position' => __('wirechat::media.position'),
            ] : null,
            'canDownload' => $panel->hasDownloadAttachmentAction(),
        ];
    }
}
