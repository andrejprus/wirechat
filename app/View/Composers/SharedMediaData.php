<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Support\SharedMedia;

/**
 * livewire.chat.partials.shared-media (the block of an info panel) and
 * livewire.chat.shared-media (the window with everything).
 */
class SharedMediaData extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $panel = $component !== null && method_exists($component, 'panel') ? $component->panel() : null;
        $conversation = $data['conversation'] ?? null;

        if ($panel === null || $conversation === null || ! $panel->hasMessageSearch()) {
            return ['sharedEnabled' => false];
        }

        return [
            'sharedEnabled' => true,
            'sharedUrl' => route('wirechat.search.'.$panel->getId().'.chat', ['conversation' => $conversation->getKey()], false),
            'sharedTabs' => SharedMedia::tabs(),
            'sharedPanel' => $panel->getId(),
            'sharedWidget' => method_exists($component, 'isWidget') && $component->isWidget(),
            'sharedDownload' => $panel->hasDownloadAttachmentAction(),
        ];
    }
}
