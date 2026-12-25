<?php

use App\Providers\DemoServiceProvider;
use App\Providers\Wirechat\AdminPanelProvider;
use App\Providers\Wirechat\TestPanelProvider;
use Wirechat\Wirechat\WirechatServiceProvider;

// The package is the root project here, so its provider is not discovered.
return [
    WirechatServiceProvider::class,
    DemoServiceProvider::class,
    AdminPanelProvider::class,
    TestPanelProvider::class,
];
