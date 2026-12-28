<?php

namespace App\Providers;

use App\Admin\SettingsCatalogue;
use App\Services\Admin\Settings;
use App\View\Composers\Brand;
use App\View\Composers\SignInOptions;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * Puts what an administrator saved in force, once the chat panel exists. With
 * nothing saved, nothing changes. Registered by AdminServiceProvider.
 */
class SettingsServiceProvider extends ServiceProvider
{
    /** @var array<string, mixed> the values the installation has by itself */
    public static array $defaults = [];

    public function boot(): void
    {
        View::composer(['app::auth.layout', 'app::layouts.app-shell', 'app::banner'], Brand::class);
        View::composer(['app::auth.login', 'app::auth.register'], SignInOptions::class);

        $this->app->booted(function (): void {
            $panel = Wirechat::getDefaultPanel();

            if ($panel === null) {
                return;
            }

            $stored = $this->app->make(Settings::class)->all();
            self::$defaults = [];

            foreach (array_keys($stored) as $key) {
                if (isset(SettingsCatalogue::all()[$key])) {
                    self::$defaults[$key] = SettingsCatalogue::current($key, $panel);
                    SettingsCatalogue::apply($key, $stored[$key], $panel);
                }
            }
        });
    }
}
