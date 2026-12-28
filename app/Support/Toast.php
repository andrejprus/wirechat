<?php

namespace Wirechat\Wirechat\Support;

use Wirechat\Wirechat\Support\Enums\ToastType;

/** A toast for the page that a plain form post leads back to. Components use Concerns\SendsToasts. */
class Toast
{
    public const string FLASH = 'wirechat.toast';

    public static function flash(string $message, ToastType $type = ToastType::Success): void
    {
        session()->flash(self::FLASH, ['type' => $type->value, 'message' => $message]);
    }
}
