<?php

namespace Wirechat\Wirechat\Support;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;

/**
 * A muted chat keeps arriving and counting, but shows no notification and makes
 * no sound for the member who muted it. A mention of that member still does.
 */
final class Mute
{
    /** What the browser may ask for. */
    public const DURATIONS = ['hour', 'hours', 'week', 'forever'];

    private const FOREVER = '9999-12-31 00:00:00';

    public static function until(string $duration): Carbon
    {
        return match ($duration) {
            'hour' => now()->addHour(),
            'hours' => now()->addHours(8),
            'week' => now()->addWeek(),
            default => Carbon::parse(self::FOREVER),
        };
    }

    public static function active(mixed $until): bool
    {
        if (is_string($until)) {
            $until = Carbon::parse($until);
        }

        return $until instanceof CarbonInterface && $until->isFuture();
    }

    /** Null turns the notifications on again. */
    public static function set(Participant $participant, ?string $duration): void
    {
        $participant->forceFill(['muted_until' => $duration === null ? null : self::until($duration)])->save();
    }

    public static function silences(Participant $participant, Message $message): bool
    {
        if (! self::active($participant->muted_until)) {
            return false;
        }

        foreach ((array) ($message->meta['mentions'] ?? []) as $mention) {
            if (($mention['type'] ?? null) === $participant->participantable_type
                && (string) ($mention['id'] ?? '') === (string) $participant->participantable_id) {
                return false;
            }
        }

        return true;
    }

    /**
     * The viewer's own mute of each listed chat, read along with the list.
     *
     * @return Builder<Participant>
     */
    public static function ofViewer(Model|Authenticatable $viewer): Builder
    {
        return Wirechat::participantModelClass()::query()
            ->select('muted_until')
            ->whereColumn('conversation_id', (new (Wirechat::conversationModelClass()))->getQualifiedKeyName())
            ->where('participantable_id', $viewer->getKey())
            ->where('participantable_type', $viewer->getMorphClass())
            ->limit(1);
    }
}
