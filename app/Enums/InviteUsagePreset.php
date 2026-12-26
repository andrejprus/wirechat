<?php

namespace Wirechat\Wirechat\Enums;

/**
 * Usage limit choices offered when creating a group invite link.
 */
enum InviteUsagePreset: string
{
    case ONE = '1';
    case TEN = '10';
    case FIFTY = '50';
    case HUNDRED = '100';
    case UNLIMITED = 'unlimited';

    public function limit(): ?int
    {
        return $this === self::UNLIMITED ? null : (int) $this->value;
    }
}
