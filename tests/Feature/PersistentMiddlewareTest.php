<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

class PanelGate
{
    public static array $allowed = [];

    public static array $seen = [];

    public function handle(Request $request, Closure $next, string $name = 'gate')
    {
        self::$seen[] = $name.':'.$request->route()?->getName();

        abort_unless(self::$allowed[$name] ?? true, 418);

        return $next($request);
    }
}

beforeEach(function () {
    PanelGate::$allowed = PanelGate::$seen = [];
    testPanelProvider()->registerRoutes(true);

    app(Router::class)->aliasMiddleware('panel.gate', PanelGate::class);
    app(Router::class)->middlewareGroup('panel.group', ['panel.gate:grouped', 'throttle:1,1', 'signed']);
});

/** Loads a page as the browser does and returns a callback that sends a $refresh of one of its components. */
function pageUpdate($test, string $url, string $component): Closure
{
    $html = $test->get($url)->assertOk()->getContent();
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);

    $snapshot = collect($matches[1])
        ->map(fn (string $raw): string => htmlspecialchars_decode($raw, ENT_QUOTES))
        ->first(fn (string $raw): bool => json_decode($raw, true)['memo']['name'] === $component);

    PanelGate::$seen = [];

    return function () use ($test, $snapshot) {
        // Each update is a request of its own; Livewire remembers the middleware it ran for one.
        Livewire::flushState();

        return $test->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot,
            'updates' => [],
            'calls' => [['method' => '$refresh', 'params' => [], 'metadata' => (object) []]],
        ]]], ['X-Livewire' => 'true']);
    };
}

it('runs the panel middleware again for updates of its pages', function () {
    $auth = User::factory()->create();
    $this->actingAs($auth);
    $panel = testPanelProvider();

    $send = pageUpdate($this, $panel->chatsRoute(), 'wirechat.chats');
    // Added after the page was served, as a plan that ran out would be.
    $panel->middleware(['panel.gate']);

    $send()->assertOk();
    expect(PanelGate::$seen)->toBe(['gate:wirechat.test.chats']);

    PanelGate::$allowed['gate'] = false;
    $send()->assertStatus(418);
});

it('resolves groups, and leaves throttles and signatures to the page', function () {
    $this->actingAs(User::factory()->create());
    $panel = testPanelProvider();

    $send = pageUpdate($this, $panel->chatsRoute(), 'wirechat.chats');
    $panel->middleware(['panel.group']);

    $send()->assertOk();
    $send()->assertOk();

    expect(PanelGate::$seen)->toBe(['grouped:wirechat.test.chats', 'grouped:wirechat.test.chats']);
});

it('adds the chat middleware on the chat page only', function () {
    $auth = User::factory()->create();
    $conversation = $auth->createConversationWith(User::factory()->create(), 'hello');
    $this->actingAs($auth);
    $panel = testPanelProvider();

    $onList = pageUpdate($this, $panel->chatsRoute(), 'wirechat.chats');
    $onChat = pageUpdate($this, $panel->chatRoute($conversation->id), 'wirechat.chat');
    $panel->chatMiddleware(['panel.gate:chat']);
    PanelGate::$allowed['chat'] = false;

    $onChat()->assertStatus(418);
    $onList()->assertOk();
});

it('uses the current panel guard for the initial page and its subsequent requests', function (bool $alsoWeb) {
    config([
        'auth.guards.admin' => ['driver' => 'session', 'provider' => 'admins'],
        'auth.providers.admins' => ['driver' => 'eloquent', 'model' => Admin::class],
    ]);
    $admin = Admin::factory()->create();
    $room = $admin->createConversationWith(User::factory()->create(), 'In the admin panel');
    testPanelProvider()->guards(fn () => ['admin', 'web']);
    Auth::guard('admin')->setUser($admin);
    if ($alsoWeb) {
        Auth::guard('web')->setUser(User::factory()->create());
    }

    Auth::shouldUse('web');
    $send = pageUpdate($this, testPanelProvider()->chatRoute($room->id), 'wirechat.chat');
    Auth::shouldUse('web');
    $send()->assertOk()->assertSee('In the admin panel');
})->with([false, true]);
