<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\PanelRegistry;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Needed for testing purposes
Route::get('/', function () {
    if (env('WIRECHAT_DEMO')) {
        return redirect('/test');
    }

    return 'welcome';
});

// Needed for testing purposes. The local demo has real pages (demo-auth.php).
if (! env('WIRECHAT_DEMO')) {
    Route::middleware('guest')->get('/login', fn () => 'login page')->name('login');
}

Route::name('wirechat.')
    ->group(function () {
        $panels = app(PanelRegistry::class)->all();
        if (empty($panels)) {
            Log::warning('No panels registered in wirechatPanelRegistry');

            return;
        }
        foreach ($panels as $panel) {
            Route::prefix($panel->getRoutePrefix())
                ->name("{$panel->getPath()}.")
                ->middleware(array_merge(
                    $panel->getMiddleware(),
                    [
                        "wirechat.setPanel:{$panel->getId()}",
                        "wirechat.panelAccess:{$panel->getId()}",
                    ]
                ))
                ->group(function () use ($panel) {

                    Route::view('/', 'wirechat::pages.chats', ['panel' => $panel->getId()])
                        ->name('chats');
                    Route::view('/{conversation}', 'wirechat::pages.chat', ['panel' => $panel->getId()])
                        ->middleware($panel->getChatMiddleware())
                        ->name('chat');

                });
        }
    });

Route::middleware(['web', 'auth'])->get('/_smoke-widget', fn () => view('wirechat::layouts.app', ['slot' => new \Illuminate\Support\HtmlString(\Illuminate\Support\Facades\Blade::render('<div style="height:90vh"><livewire:wirechat panel="test" /></div>'))]));
