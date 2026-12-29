<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Actions\Chats\AcceptMessageRequest;
use Wirechat\Wirechat\Actions\Chats\DismissMessageRequest;
use Wirechat\Wirechat\Livewire\Chats\Chats;

/** Answering the message request of the open chat, and keeping up with what became of a waiting one. */
trait RespondsToMessageRequests
{
    use SendsToasts;

    protected function syncMessageRequestState(): void
    {
        $this->canRespondToMessageRequest = false;
        $this->hasPendingOutgoingMessageRequest = false;

        if (! $this->panel()->hasMessageRequests() || ! $this->conversation->isPrivate()) {
            return;
        }

        $this->canRespondToMessageRequest = ! $this->authParticipant
            && $this->conversation->hasPendingMessageRequestFor($this->auth);

        $this->hasPendingOutgoingMessageRequest = (bool) $this->authParticipant
            && $this->receiverParticipant === null
            && $this->conversation->hasPendingMessageRequestFrom($this->auth);
    }

    public function acceptMessageRequest(): void
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasMessageRequests(), 404);
        abort_unless($this->canRespondToMessageRequest, 403);

        $request = $this->conversation->pendingMessageRequestFor($this->auth);

        app(AcceptMessageRequest::class)->handle($this->conversation, $this->auth, $request?->sender, $this->panel()->getId(), rescueTouch: true);

        $this->refreshConversationContext();
        $this->refreshConversationList(Chats::class);
        $this->notifyDone(__('wirechat::chat.message_request.messages.accepted'));
    }

    public function dismissMessageRequest()
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasMessageRequests(), 404);
        abort_unless($this->canRespondToMessageRequest, 403);

        $request = $this->conversation->pendingMessageRequestFor($this->auth);

        // False when another tab accepted or dismissed it first.
        abort_unless(
            app(DismissMessageRequest::class)->handle($this->conversation, $this->auth, $request?->sender, $this->panel()->getId()),
            404,
            __('wirechat::errors.request_not_found'),
        );

        $this->notifyDone(__('wirechat::chat.message_request.messages.dismissed'));

        return $this->handleComponentTermination(
            redirectRoute: $this->panel()->chatsUrl(),
            events: [
                'close-chat',
                Chats::class => 'refresh',
            ]
        );
    }

    public function handleMessageRequestUpdated($event)
    {
        if ($this->conversationUnavailable) {
            return;
        }

        if (! $this->isCurrentRequestUpdate($event)) {
            $this->skipRenderForIgnoredEvent();

            return;
        }

        // A delayed dismissal can follow an acceptance. Recheck access and
        // close only when the conversation is actually gone or no longer visible.
        $awaitedAnswer = $this->canRespondToMessageRequest;
        $this->refreshConversationContext();

        // Accepted on another device: rows drawn while pending hide their files.
        if ($awaitedAnswer && ! $this->canRespondToMessageRequest) {
            $this->windowChanged = true;
        }
    }

    private function isCurrentRequestUpdate(mixed $event): bool
    {
        $id = is_array($event) ? ($event['conversation_id'] ?? null) : null;

        return $this->panel()->hasMessageRequests()
            && (is_string($id) || is_int($id)) && (string) $id === (string) $this->conversationId
            && ($event['panel'] ?? $event['panel_id'] ?? $this->panel) === $this->panel;
    }

    /** An acceptance in another tab can arrive without a broadcast. */
    private function recheckPendingRequest(?array $call): void
    {
        $method = $call['method'] ?? null;
        // A stale decision still goes through its transactional pending-row check.
        if (in_array($method, ['acceptMessageRequest', 'dismissMessageRequest'], true)) {
            return;
        }

        // Both components receive this Echo event. Let the matching handler
        // reload the participants and requests once, from the database.
        $event = $call['params'][0] ?? null;
        $broadcast = $method === '__dispatch' && is_string($event)
            && ($this->getListeners()[$event] ?? null) === 'handleMessageRequestUpdated';
        if ($broadcast && $this->isCurrentRequestUpdate(data_get($call, 'params.1.0'))) {
            return;
        }

        $this->syncMessageRequestState();
        if ($this->canRespondToMessageRequest || $this->hasPendingOutgoingMessageRequest) {
            return;
        }

        $this->windowChanged = true;
        if ($method !== 'resyncConversation') {
            $this->initializeParticipants();
        }
        if (! $broadcast) {
            $this->refreshConversationList();
        }
    }
}
