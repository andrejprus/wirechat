<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Ui\ActionEntry;
use Wirechat\Wirechat\Ui\Slot;

/**
 * What a host application puts inside the Vue chat list and open chat: components of
 * its own in named slots, and entries of its own in a menu. The package only passes
 * them on to the screen. The Livewire screens take the same from published views.
 */
trait HasUiExtensions
{
    /** @var array<string, array<string, ?Closure>> by slot, then by component name */
    protected array $uiSlots = [];

    /** @var array<string, ActionEntry> by key */
    protected array $messageMenuEntries = [];

    /**
     * Draws a component in a slot, under the name that the application's script registers
     * it by. `$data` may ask for `$viewer` and, in a slot of an open chat, `$conversation`.
     * The array it returns goes to the browser as the component's data; with null the
     * component is not drawn. Without `$data` it is always drawn.
     */
    public function uiSlot(Slot $slot, string $component, ?Closure $data = null): static
    {
        $this->uiSlots[$slot->value][$component] = $data;

        return $this;
    }

    /** Adds an entry to the menu of a message. A later entry of the same key replaces it. */
    public function messageMenuEntry(ActionEntry $entry): static
    {
        $this->messageMenuEntries[$entry->key] = $entry;

        return $this;
    }

    /**
     * What stands in these slots for a viewer who has passed the screen's guards.
     *
     * @param  list<Slot>  $slots
     * @return list<array{place: string, component: string, data: object}>
     */
    public function uiSlotEntries(array $slots, Model $viewer, ?Conversation $conversation = null): array
    {
        $entries = [];

        foreach ($slots as $slot) {
            foreach ($this->uiSlots[$slot->value] ?? [] as $component => $data) {
                $given = $data === null ? [] : $this->evaluate($data, ['viewer' => $viewer, 'conversation' => $conversation]);

                if ($given !== null) {
                    $entries[] = ['place' => $slot->value, 'component' => $component, 'data' => (object) $given];
                }
            }
        }

        return $entries;
    }

    /**
     * The entries of the message menu, as a screen is told of them once.
     *
     * @return list<array<string, mixed>>
     */
    public function messageMenuDefinitions(): array
    {
        return array_values(array_map(static fn (ActionEntry $entry): array => $entry->toArray(), $this->messageMenuEntries));
    }

    /**
     * The keys of the entries that the menu of this message offers.
     *
     * @return list<string>
     */
    public function messageMenuKeys(Message $message, bool $mine): array
    {
        $keys = [];

        foreach ($this->messageMenuEntries as $entry) {
            if ($entry->condition === null || $this->evaluate($entry->condition, ['message' => $message, 'mine' => $mine])) {
                $keys[] = $entry->key;
            }
        }

        return $keys;
    }
}
