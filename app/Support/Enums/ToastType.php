<?php

namespace Wirechat\Wirechat\Support\Enums;

/**
 * The `type` of a `wirechat-toast` browser event.
 */
enum ToastType: string
{
    case Success = 'success';

    case Error = 'error';

    case Warning = 'warning';

    case Info = 'info';

    case Danger = 'danger';
}
