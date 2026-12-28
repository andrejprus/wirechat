<?php

use App\Providers\AppServiceProvider;
use App\Providers\LiveDatabaseServiceProvider;
use App\Providers\SignInAlertServiceProvider;
use App\Providers\Wirechat\ChatPanelProvider;
use Wirechat\Wirechat\WirechatServiceProvider;

// The package is the root project here, so its provider is not discovered.
return [
    WirechatServiceProvider::class,
    AppServiceProvider::class,
    LiveDatabaseServiceProvider::class,
    SignInAlertServiceProvider::class,
    ChatPanelProvider::class,
];
