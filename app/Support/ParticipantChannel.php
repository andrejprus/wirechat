<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Helpers\MorphClassResolver;

/**
 * The name of a participant's private channel in one panel, without the
 * "private-" prefix. routes/channels.php authorizes this shape.
 */
final class ParticipantChannel
{
    public static function for(string $panelId, Model|Authenticatable $participant): string
    {
        return self::name($panelId, $participant->getMorphClass(), $participant->getKey());
    }

    /** For a caller that holds the stored morph type and key and no model. */
    public static function name(string $panelId, string $morphType, int|string|null $key): string
    {
        return "{$panelId}.participant.".MorphClassResolver::encode($morphType).".{$key}";
    }
}
