<?php

/*
 * Phase 01 probes (agent B). Not part of the suite: copy to tests/Feature/ of a
 * disposable clone and run `php vendor/bin/pest tests/Feature/<name>.php`.
 * Each probe prints what it observed; assertions are deliberately empty.
 * Observed at b7e36f4 (PHP 8.6.0, SQLite in memory) — see 04/05 documents.
 */

use App\Models\Admin;
use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Services\ColorService;

function auditBLoadRoutes(): void
{
    require __DIR__.'/../../routes/web.php';
    Route::getRoutes()->refreshNameLookups();
}

function auditBSay(string $line): void
{
    fwrite(STDERR, "\n".$line."\n");
    expect(true)->toBeTrue();
}

it('E1 getPanel() without argument', function () {
    try {
        Wirechat::getPanel();
        $r = 'returned';
    } catch (Throwable $e) {
        $r = $e::class;
    }
    auditBSay("E1 $r"); // TypeError
});

it('E2 unknown ids fall back to the default panel', function () {
    $got = Wirechat::getPanel('no-such-panel')->getId();
    app(PanelRegistry::class)->setCurrent('typo');
    auditBSay("E2 get=$got current=".Wirechat::currentPanel()->getId()); // test, test
});

it('E3 two panels with the same path', function () {
    app(PanelRegistry::class)->register(Panel::make()->id('e3a')->path('dup'));
    app(PanelRegistry::class)->register(Panel::make()->id('e3b')->path('dup'));
    auditBLoadRoutes();
    auditBSay('E3 '.json_encode(Route::getRoutes()->getByName('wirechat.dup.chats')?->gatherMiddleware())); // only e3b
});

it('E4 panel colors and current panel persist after switching', function () {
    $registry = app(PanelRegistry::class);
    $registry->register(Panel::make()->id('e4a')->path('e4a')->colors(['primary' => [500 => 'A-ONLY']]));
    $registry->register(Panel::make()->id('e4b')->path('e4b'));
    $registry->setCurrent('e4a');
    $registry->setCurrent('e4b');
    auditBSay('E4 current=e4b primary='.app(ColorService::class)->get('primary')); // A-ONLY
});

it('E5 middleware() only appends', function () {
    auditBSay('E5 '.json_encode(Panel::make()->id('e5')->middleware(['web'])->getMiddleware())); // ["auth","web"]
});

it('E6 panel for a non-default guard', function () {
    config([
        'auth.guards.admin' => ['driver' => 'session', 'provider' => 'admins'],
        'auth.providers.admins' => ['driver' => 'eloquent', 'model' => Admin::class],
    ]);
    Route::get('/login', fn () => 'login')->name('login');
    app(PanelRegistry::class)->register(Panel::make()->id('e6')->path('e6')->guards(['admin'])->middleware(['auth:admin']));
    auditBLoadRoutes();
    auth('admin')->login(Admin::forceCreate(['name' => 'a', 'email' => 'a@example.test', 'password' => 'x']));
    auth()->shouldUse('web');
    $response = $this->get('/e6');
    auditBSay("E6 {$response->status()} {$response->headers->get('Location')}"); // 302 /login
});

it('E7 public $panel property on the user model', function () {
    $user = (new App\Models\User)->forceFill(['panel' => 'blue']);
    try {
        $r = var_export($user->panel, true);
    } catch (Throwable $e) {
        $r = $e->getMessage();
    }
    $other = new App\Models\User;
    $other->panel = 'green';
    auditBSay("E7 $r | attributes=".json_encode($other->getAttributes())); // uninitialized-property Error | []
});

it('E8 default empty path', function () {
    app(PanelRegistry::class)->register(Panel::make()->id('e8'));
    auditBLoadRoutes();
    Route::get('/dashboard', fn () => 'app-dashboard');
    $response = $this->get('/dashboard');
    auditBSay("E8 {$response->status()} ".Route::current()?->getName()); // 302 wirechat..chat
});

it('E9 attachments(false) after attachments()', function () {
    auditBSay('E9 '.var_export(Panel::make()->id('e9')->attachments()->attachments(false)->hasAttachments(), true)); // true
});
