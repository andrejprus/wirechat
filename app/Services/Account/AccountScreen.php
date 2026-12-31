<?php

declare(strict_types=1);

namespace App\Services\Account;

use Wirechat\Wirechat\Ui\ScreenStage;
use Wirechat\Wirechat\Ui\SwitchableScreen;

/**
 * The application's own Vue screens for the signed-in account. The value is also the
 * name of the component that the chat panel's slots ask for.
 */
enum AccountScreen: string implements SwitchableScreen
{
    /** The account in the top corner of the chat window, with its menu. */
    case AccountMenu = 'app.account-menu';

    /** The reminders of birthdays and anniversaries. */
    case OccasionCards = 'app.occasion-cards';

    public function stage(): ScreenStage
    {
        return ScreenStage::Off;
    }

    public function revision(): int
    {
        return 3;
    }
}
