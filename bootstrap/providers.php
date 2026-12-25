<?php

use App\Providers\AppServiceProvider;
use App\Providers\Wirechat\AdminPanelProvider;
use App\Providers\Wirechat\ChatPanelProvider;
use Wirechat\Wirechat\WirechatServiceProvider;

// The package is the root project here, so its provider is not discovered.
return [
    WirechatServiceProvider::class,
    AppServiceProvider::class,
    AdminPanelProvider::class,
    ChatPanelProvider::class,
];
