<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Events\ConversationStateChanged;
use Wirechat\Wirechat\Events\ParticipantStateChanged;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\Access;

/**
 * A component that renders again when somebody else changes what it shows. The
 * view puts `<x-wirechat::live :config="$this->liveUpdatesConfig()" />` in its
 * root, which listens on the private channels and calls syncLiveState().
 */
trait ReceivesLiveUpdates
{
    use InspectsRequest;

    /** The dialog's user lost access since it opened; see ReauthorizesDialog. */
    protected bool $liveAccessLost = false;

    /**
     * What this component shows.
     *
     * @return array{conversation?: list<string>, participant?: list<string>}
     */
    abstract protected function liveScopes(): array;

    /**
     * Called by the page after a broadcast. The names say what to read again;
     * what may be shown is decided here, for the signed-in user.
     *
     * @param  array<int, mixed>  $scopes
     */
    public function syncLiveState(array $scopes = []): void
    {
        if ($this->liveAccessLost) {
            $this->skipRender();
            $this->closeAfterLiveAccessLoss();

            return;
        }

        $known = array_merge(...array_values($this->liveScopes()));
        $scopes = array_values(array_intersect($known, array_filter($scopes, is_string(...))));

        if ($scopes === [] || ! $this->panel()->hasLiveUpdates()) {
            if ($this->requestIsSingleCall('syncLiveState', $this->liveTypedProperties()) && $this->liveViewIsCurrent()) {
                $this->skipRender();
            }

            return;
        }

        $this->applyLiveState($scopes);
    }

    /** A component can still need a render after an unrelated notification. */
    protected function liveViewIsCurrent(): bool
    {
        return true;
    }

    /**
     * Remembers a failed access check, if this request does nothing but bring the
     * component up to date: then nothing is read or changed and the dialog closes.
     */
    protected function noteAccessLostDuringLiveUpdate(): bool
    {
        return $this->liveAccessLost = $this->requestIsSingleCall('syncLiveState', $this->liveTypedProperties());
    }

    /**
     * @return array{channels: list<array{name: string, event: string}>, scopes: list<string>, conversation: ?string, throttle: int, holdWhileTyping: bool, reconnect: bool}|null
     */
    protected function liveUpdatesConfig(): ?array
    {
        $panel = $this->panel();
        $user = auth()->user();

        $scopes = $this->liveScopes();

        if (! $panel->hasLiveUpdates() || $user === null || $scopes === []) {
            return null;
        }

        $conversationId = $this->liveConversationId();
        $channels = [];

        if (isset($scopes['conversation']) && $conversationId !== null) {
            $channels[] = [
                'name' => "{$panel->getId()}.conversation.{$conversationId}",
                'event' => '.'.ConversationStateChanged::class,
            ];
        }

        if (isset($scopes['participant'])) {
            $channels[] = [
                'name' => "{$panel->getId()}.participant.".MorphClassResolver::encode($user->getMorphClass()).'.'.$user->getKey(),
                'event' => '.'.ParticipantStateChanged::class,
            ];
        }

        return [
            'channels' => $channels,
            'scopes' => array_values(array_unique(array_merge(...array_values($scopes)))),
            'conversation' => $conversationId === null ? null : (string) $conversationId,
            'throttle' => $panel->getLiveUpdatesThrottle() * $this->liveThrottleFactor(),
            'holdWhileTyping' => $this->holdsLiveUpdatesWhileTyping(),
            'reconnect' => $this->syncsAfterReconnect(),
        ];
    }

    /**
     * Reads what changed again. Rendering follows.
     *
     * @param  list<string>  $scopes
     */
    protected function applyLiveState(array $scopes): void {}

    /** Events of other conversations are ignored; null listens to all. */
    protected function liveConversationId(): int|string|null
    {
        return data_get($this, 'conversation')?->getKey();
    }

    /** Multiplies the panel's throttle for lists that are costly to render. */
    protected function liveThrottleFactor(): int
    {
        return 1;
    }

    /** Waits for the field to lose focus, so typing is never replaced. */
    protected function holdsLiveUpdatesWhileTyping(): bool
    {
        return false;
    }

    /** Events sent while the connection was down are lost. */
    protected function syncsAfterReconnect(): bool
    {
        return true;
    }

    /**
     * Join request counts are only news to those who may review them. The user's
     * participant, when the component already has it, saves looking it up.
     */
    protected function reviewsJoinRequests(?Group $group, ?Participant $participant = null): bool
    {
        if (! $this->panel()->hasGroupInvitations()) {
            return false;
        }

        $conversation = data_get($this, 'conversation');

        if ($conversation instanceof Conversation && ! $group?->relationLoaded('conversation')) {
            $group?->setRelation('conversation', $conversation->withoutRelations());
        }

        return Access::group(auth()->user(), 'manageJoinRequests', $group, $participant);
    }

    /**
     * Deferred wire:model properties that may travel with the call. They must
     * not have an update hook: it would run before the access check counts.
     *
     * @return list<string>
     */
    protected function liveTypedProperties(): array
    {
        return [];
    }

    protected function closeAfterLiveAccessLoss(): void
    {
        // The dialog is in one of the two hosts; the other ignores a close it did not open.
        if ($this instanceof ModalComponent) {
            $this->forceClose();
            $this->closeChatDrawer();
            $this->closeWirechatModal();
        }
    }
}
