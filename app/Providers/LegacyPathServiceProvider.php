<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;

/** The chat moved from /test to /chats: bookmarks and invite links still arrive. */
class LegacyPathServiceProvider extends ServiceProvider
{
    private const string OLD = 'test';

    private const string NEW = 'chats';

    public function boot(): void
    {
        $this->app->booted(function (): void {
            $paths = array_map(static fn (Panel $panel): string => trim($panel->getPath(), '/'), $this->app->make(PanelRegistry::class)->all());

            // Only once a panel serves the new address and none the old one.
            if (in_array(self::OLD, $paths, true) || ! in_array(self::NEW, $paths, true)) {
                return;
            }

            Route::get('/'.self::OLD.'/{any?}', static function (Request $request) {
                $rest = substr($request->getPathInfo(), strlen('/'.self::OLD));
                $query = $request->getQueryString();

                return redirect()->to($request->getBaseUrl().'/'.self::NEW.$rest.($query === null ? '' : '?'.$query), 301);
            })->where('any', '.*');
        });
    }
}
