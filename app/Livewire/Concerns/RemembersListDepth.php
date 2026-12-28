<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/**
 * On the full page, opening a chat mounts the chat list again. A wire:navigate
 * visit renders as many rows as the list it replaces, so the reader stays where
 * they were. A full page load starts from the first page.
 *
 * @property array<int, int|string> $conversationIds
 * @property array{0: string, 1: string, 2: int|string}|null $windowStart
 */
trait RemembersListDepth
{
    /** Trait mount hooks run after mount(), which has emptied the list. */
    public function mountRemembersListDepth(): void
    {
        if (! request()->hasHeader('X-Livewire-Navigate')) {
            return;
        }

        $kept = session($this->listDepthKey());

        if (is_array($kept)) {
            $this->reloadDepth = $kept['depth'];
            $this->windowStart = $kept['start'];
        }
    }

    /** Runs after rendering, so it sees the rows the browser now has. */
    public function dehydrateRemembersListDepth(): void
    {
        // Nothing loaded: a list that has not rendered, or has no chats.
        if ($this->conversationIds === []) {
            return;
        }

        session()->put($this->listDepthKey(), [
            'depth' => count($this->conversationIds),
            'start' => $this->windowStart,
        ]);
    }

    private function listDepthKey(): string
    {
        return 'wirechat_chats_depth:'.$this->searchSessionScope();
    }
}
