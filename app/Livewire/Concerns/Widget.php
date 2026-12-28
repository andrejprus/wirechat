<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Models\Conversation;

/**
 * Trait Actionable
 *
 * @property Conversation|null $conversation
 */
trait Widget
{
    #[Locked]
    public bool $widget = false;

    /**
     * ----------------------------------------
     * ----------------------------------------
     * Check if is Widget
     * --------------------------------------------
     */
    public function isWidget(): bool
    {
        return $this->widget;
    }

    /** Keep full-page selectors and distinguish the same dialog in two widgets. */
    protected function wirechatElementId(string $id): string
    {
        return $this->isWidget() ? $id.'-'.$this->getId() : $id;
    }

    /**
     * Handle the termination of the component.
     *
     * If the component is a widget, it dispatches events to refresh the chat list
     * and notify the listener to close the chat. Otherwise, it redirects to the chats page.
     */
    /**
     * handleComponentTermination() is public for PHP callers only: from the browser
     * it would redirect anywhere and dispatch any event.
     */
    public function callWidget(string $methodName): void
    {
        abort_if(strcasecmp($methodName, 'handleComponentTermination') === 0, 403);
    }

    public function handleComponentTermination(?string $redirectRoute = null, ?array $events = null)
    {

        // set redirect route
        if ($redirectRoute == null) {

            $redirectRoute = $this->panel()?->chatsUrl();
        }

        // set events to dispatch on termination
        if ($events == null) {
            $events = [
                ['close-chat', ['conversation' => $this->resolveConversationId()]],
            ];
        }
        if ($this->usesInternalWirechatNavigation() || $redirectRoute === null) {

            $this->dispatchWidgetEvents($events);
        } else {
            // Redirect to the main chats page
            return $this->redirect($redirectRoute);
        }
    }

    public function navigateToChat(int|string $conversation)
    {
        // An empty id has no route.
        abort_if(blank($conversation), 422);

        $redirectRoute = $this->panel()?->chatRouteIfRegistered($conversation);

        if ($this->usesInternalWirechatNavigation() || $redirectRoute === null) {
            $this->openChat($conversation);

            return null;
        }

        return $this->redirect($redirectRoute);
    }

    protected function usesInternalWirechatNavigation(): bool
    {
        return $this->isWidget() || (method_exists($this, 'isTray') && $this->isTray());
    }

    /**
     * Dispatch events to the widget components. upon terminatoin
     */
    private function dispatchWidgetEvents(array $events): void
    {
        foreach ($events as $component => $event) {
            $params = [];

            if (is_array($event)) {
                [$event, $params] = $event;
            }

            if (is_numeric($component)) {
                $this->dispatch($event, ...$params);
            } else {
                $this->dispatch($event, ...$params)->to($component);
            }
        }
    }

    /**
     * A method to dispatch open chat widget
     */
    public function openChat(int|string $conversation): void
    {
        $this->dispatch('open-chat', conversation: $conversation, arguments: ['panel' => $this->panel]);
    }

    /**
     * A method to dispatch close chat widget
     */
    public function closeChat(): void
    {
        $this->dispatch('close-chat', panel: $this->panel);
    }

    /**
     * Resolve the current conversation id from either $conversation or $conversationId.
     */
    protected function resolveConversationId(): int|string|null
    {
        if (isset($this->conversation)) {
            return $this->conversation->getKey();
        }

        /** @phpstan-ignore-next-line */
        return $this->conversationId ?? null;
    }
}
