<?php

declare(strict_types=1);

namespace App\Services\Account;

/** The marital statuses a profile may name. */
enum MaritalStatus: string
{
    case Single = 'single';
    case Relationship = 'relationship';
    case Engaged = 'engaged';
    case Married = 'married';
    case CivilPartnership = 'civil_partnership';
    case Complicated = 'complicated';
    case Separated = 'separated';
    case Divorced = 'divorced';
    case Widowed = 'widowed';

    public function label(): string
    {
        return __('account::background.statuses.'.$this->value);
    }

    /** @return array{string, string} the picture of a dropdown and its colour */
    public function glyph(): array
    {
        return match ($this) {
            self::Single => ['user', 'text-sky-600 dark:text-sky-400'],
            self::Relationship => ['heart', 'text-pink-600 dark:text-pink-400'],
            self::Engaged => ['star', 'text-amber-600 dark:text-amber-400'],
            self::Married => ['heart', 'text-red-600 dark:text-red-400'],
            self::CivilPartnership => ['users', 'text-violet-600 dark:text-violet-400'],
            self::Complicated => ['warning', 'text-orange-600 dark:text-orange-400'],
            self::Separated => ['unpin', 'text-amber-600 dark:text-amber-400'],
            self::Divorced => ['x', 'text-red-600 dark:text-red-400'],
            self::Widowed => ['flag', 'text-violet-600 dark:text-violet-400'],
        };
    }
}
