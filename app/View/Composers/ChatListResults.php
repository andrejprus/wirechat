<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Ui\Presenters\ChatListPresenter;

/**
 * livewire.chats.partials.results.
 */
class ChatListResults extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        // Only a list without chats says why it has none.
        if (! isset($data['conversations']) || count($data['conversations']) > 0) {
            return [];
        }

        $component = $this->renderedBy($component, Chats::class);
        $searching = (bool) ($data['searching'] ?? false);
        $archive = ! $searching && $component->showingArchive();

        return ['emptyState' => app(ChatListPresenter::class)->emptyState(
            $searching,
            $archive,
            ! $searching && ! $archive && $component->activeContactList() !== null,
        )];
    }
}
