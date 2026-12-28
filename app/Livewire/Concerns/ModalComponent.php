<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use JsonSerializable;
use Livewire\Component;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Panel;

abstract class ModalComponent extends Component implements JsonSerializable
{
    use HandlesWirechatActionErrors;

    #[FlatInput]
    public bool $forceClose = false;

    #[FlatInput]
    public int $skipModals = 0;

    #[FlatInput]
    public bool $destroySkipped = false;

    /**
     * The helpers below return the component for chaining in PHP. Called from the
     * browser, or returned by another action, it must not be sent there: that
     * would be every public property, models with all their visible attributes.
     */
    public function jsonSerialize(): mixed
    {
        return null;
    }

    public function destroySkippedModals(): self
    {
        $this->destroySkipped = true;

        return $this;
    }

    public function skipPreviousModals($count = 1, $destroy = false): self
    {
        $this->skipPreviousModal($count, $destroy);

        return $this;
    }

    public function skipPreviousModal($count = 1, $destroy = false): self
    {
        abort_unless(is_scalar($count) && filter_var($count, FILTER_VALIDATE_INT) !== false && is_scalar($destroy), 422);

        $this->skipModals = $count;
        $this->destroySkipped = $destroy;

        return $this;
    }

    public function forceClose(): self
    {
        $this->forceClose = true;

        return $this;
    }

    public function closeWirechatModal(): void
    {
        $this->dispatch('closeWirechatModal', force: $this->forceClose, skipPreviousModals: $this->skipModals, destroySkipped: $this->destroySkipped);
    }

    public function closeChatDrawer(): void
    {
        $this->dispatch('closeChatDrawer', force: $this->forceClose, skipPreviousModals: $this->skipModals, destroySkipped: $this->destroySkipped);
    }

    public function closeChatListDrawer(): void
    {
        $this->dispatch('closeChatListDrawer', force: $this->forceClose, skipPreviousModals: $this->skipModals, destroySkipped: $this->destroySkipped);
    }

    public function closeModalWithEvents(array $events): void
    {
        $this->emitModalEvents($events);
        $this->closeWirechatModal();
        $this->closeChatDrawer();
        $this->closeChatListDrawer();
    }

    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'dispatchCloseEvent' => false,
            'destroyOnClose' => false,
            'closeOnClickAway' => true,
        ];

    }

    /**
     * Livewire omits child hooks when a shell reveals an existing key.
     * Built-in dialogs and settings receive their already bound arguments.
     * The shell has checked the actor, panel and current conversation access.
     */
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void {}

    private function emitModalEvents(array $events): void
    {
        $dispatches = [];

        foreach ($events as $component => $event) {
            $params = [];
            if (is_array($event)) {
                abort_unless(isset($event[0]) && is_iterable($event[1] ?? null), 422);
                [$event, $params] = $event;
            }

            abort_unless(is_string($event) && $event !== '', 422);

            $params = is_array($params) ? $params : iterator_to_array($params);
            $this->refuseUnspreadableParams($params);
            abort_unless(is_numeric($component) || $component === '' || Livewire::exists($component), 422);
            $dispatches[] = [$component, $event, $params];
        }

        // Checked as a whole, so a bad entry sends nothing.
        foreach ($dispatches as [$component, $event, $params]) {
            if (is_numeric($component)) {
                $this->dispatch($event, ...$params);
            } else {
                $this->dispatch($event, ...$params)->to($component);
            }
        }
    }

    /** dispatch() cannot take a position after a name, or a second `event`. */
    private function refuseUnspreadableParams(array $params): void
    {
        $named = false;

        foreach (array_keys($params) as $key) {
            abort_if($key === 'event' || ($named && is_int($key)), 422);
            $named = $named || is_string($key);
        }
    }
}
