<?php

namespace Wirechat\Wirechat\Ui;

/**
 * Who a Vue screen is drawn for. A stage is committed with the screen: opening it
 * to more people, or going back, is a change of one line.
 */
enum ScreenStage: string
{
    /** Nobody, unless a preview account asks for it with its cookie. */
    case Off = 'off';

    /** The panel's preview accounts. */
    case Staff = 'staff';

    case All = 'all';
}
