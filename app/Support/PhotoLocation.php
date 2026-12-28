<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;

/**
 * What a person chose about the place stored in their photos. Read from their
 * settings, never from what the browser says. Both answers are false where no
 * panel offers the choice.
 */
class PhotoLocation
{
    public static function removedFor(mixed $sender): bool
    {
        return self::offeredTo($sender) && Wirechat::settings($sender)->remove_photo_location;
    }

    public static function keptFor(mixed $sender): bool
    {
        return self::offeredTo($sender) && ! Wirechat::settings($sender)->remove_photo_location;
    }

    /** @phpstan-assert-if-true Model $sender */
    private static function offeredTo(mixed $sender): bool
    {
        return $sender instanceof Model
            && array_any(app(PanelRegistry::class)->all(), static fn (Panel $panel): bool => $panel->hasPhotoLocationSetting());
    }
}
