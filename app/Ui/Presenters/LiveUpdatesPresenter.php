<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Events\ConversationStateChanged;
use Wirechat\Wirechat\Events\ParticipantStateChanged;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\ParticipantChannel;

/**
 * What a page listens to so that it can read again what somebody else changed:
 * the private channels of what it shows and the names of those parts.
 */
class LiveUpdatesPresenter
{
    /**
     * @param  array<string, list<string>>  $scopes  what is shown, under 'conversation' and 'participant'
     * @param  int  $factor  multiplies the panel's throttle for lists that are costly to read
     * @return array{channels: list<array{name: string, event: string}>, scopes: list<string>, conversation: ?string, throttle: int, holdWhileTyping: bool, reconnect: bool}|null
     */
    public function present(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        array $scopes,
        int|string|null $conversationId = null,
        int $factor = 1,
        bool $holdWhileTyping = false,
        bool $reconnect = true,
    ): ?array {
        if (! $panel->hasLiveUpdates() || $viewer === null || $scopes === []) {
            return null;
        }

        $channels = [];

        if (isset($scopes['conversation']) && $conversationId !== null) {
            $channels[] = [
                'name' => "{$panel->getId()}.conversation.{$conversationId}",
                'event' => '.'.ConversationStateChanged::class,
            ];
        }

        if (isset($scopes['participant'])) {
            $channels[] = [
                'name' => ParticipantChannel::for($panel->getId(), $viewer),
                'event' => '.'.ParticipantStateChanged::class,
            ];
        }

        return [
            'channels' => $channels,
            'scopes' => array_values(array_unique(array_merge(...array_values($scopes)))),
            'conversation' => $conversationId === null ? null : (string) $conversationId,
            'throttle' => $panel->getLiveUpdatesThrottle() * $factor,
            'holdWhileTyping' => $holdWhileTyping,
            'reconnect' => $reconnect,
        ];
    }
}
