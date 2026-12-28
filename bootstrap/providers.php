<?php

use App\Providers\AppServiceProvider;
use App\Providers\LegacyPathServiceProvider;
use App\Providers\Wirechat\ChatPanelProvider;
use Wirechat\Wirechat\WirechatServiceProvider;

// The package is the root project here, so its provider is not discovered.
return [
    WirechatServiceProvider::class,
    AppServiceProvider::class,
    ChatPanelProvider::class,
    LegacyPathServiceProvider::class,
];
