<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\WirechatServiceProvider;

it('uses the panel guard for the participant channel with and without a separate host login', function () {
    config([
        'auth.guards.admin' => ['driver' => 'session', 'provider' => 'admins'],
        'auth.providers.admins' => ['driver' => 'eloquent', 'model' => Admin::class],
    ]);
    $panel = testPanelProvider()->guards(['admin'])->webPushNotifications();
    $web = User::factory()->create();
    $admin = Admin::factory()->create(['id' => $web->id]);
    $this->actingAs($web);
    $channel = 'test.participant.'.MorphClassResolver::encode($admin->getMorphClass()).'.'.$admin->getKey();

    expect(WirechatServiceProvider::renderAssets($panel))->toBe('');
    Auth::guard('admin')->setUser($admin);
    expect(WirechatServiceProvider::renderAssets('test'))->toContain($channel)
        ->not->toContain('test.participant.'.MorphClassResolver::encode($web->getMorphClass()))
        ->and(Auth::user()->is($web))->toBeTrue();
    Auth::guard('web')->logout();
    expect(WirechatServiceProvider::renderAssets())->toContain($channel);
});

it('does not prepare a notification channel for a user denied by the panel', function () {
    $this->actingAs(User::factory()->unverified()->create());
    expect(WirechatServiceProvider::renderAssets(testPanelProvider()->webPushNotifications()))->toBe('');
});

it('keeps the modal and toast without Echo assets on a non-broadcasting panel', function () {
    $this->actingAs(User::factory()->create());
    $html = WirechatServiceProvider::renderAssets(testPanelProvider()->webPushNotifications()->broadcasting(false));
    expect($html)->toContain('wirechat.modal', 'wirechat-toast')
        ->not->toContain('Echo.private', 'serviceWorker.register');
});

it('serializes the worker location safely in the notification script', function () {
    $this->actingAs(User::factory()->create());
    $panel = testPanelProvider()->webPushNotifications()->serviceWorkerPath('/sw.js?note="a&b"');
    expect(WirechatServiceProvider::renderAssets($panel))->not->toContain('/sw.js?note="a&b"')
        ->toContain('\u0022a\u0026b\u0022');
});

it('detaches only its own notification listener on navigation and keeps host refresh events', function () {
    $node = (new ExecutableFinder)->find('node');
    if ($node === null) {
        $this->markTestSkipped('node is needed to run the rendered script');
    }

    $this->actingAs(User::factory()->create());
    $html = WirechatServiceProvider::renderAssets(testPanelProvider()->webPushNotifications()->serviceWorkerPath('/sw.js'));
    preg_match_all('#<script>(.*?)</script>#s', $html, $scripts);
    $script = collect($scripts[1])->first(fn (string $code): bool => str_contains($code, 'wirechatNotificationListeners'));
    expect($script)->not->toBeNull();

    $exercise = <<<'JS'
        const assert = require('node:assert/strict');
        const vm = require('node:vm');
        const window = new EventTarget();
        const document = Object.assign(new EventTarget(), { readyState: 'complete' });
        const listeners = new Set(), calls = [], notifications = [], workers = [];
        const channel = {
            listen(event, callback) { listeners.add(callback); return this; },
            stopListening(event, callback) { assert.ok(listeners.delete(callback)); },
        };
        window.location = {href: '/here'};
        window.Livewire = { dispatch: (event) => calls.push(event) };
        const navigator = { serviceWorker: { register: async path => workers.push(path) } };
        const scope = vm.createContext({ window, document, navigator, console });
        const source = require('node:fs').readFileSync(0, 'utf8');
        const render = () => vm.runInContext(source, scope);
        const navigate = () => document.dispatchEvent(new Event('livewire:navigating'));
        render(); // Echo unavailable
        assert.equal(listeners.size, 0);
        scope.Echo = window.Echo = { private: () => channel };
        render();
        render();
        assert.equal(listeners.size, 1);
        assert.deepEqual(workers, ['/sw.js']);
        const [receive] = listeners;
        const payload = {
            message: { conversation: {type: 'private'}, conversation_id: 8, body: 'synthetic' },
            redirect_url: '/elsewhere', notification: { show_preview: false, sound: false }
        };
        receive(payload); // Notification unavailable
        receive({is_request: true});
        assert.deepEqual(calls, ['refresh-chats', 'refresh-requests']);
        scope.Notification = window.Notification = class {
            static permission = 'granted';
            constructor(title, options) { notifications.push(options); }
        };
        receive(payload);
        assert.equal(notifications.length, 1);
        assert.notEqual(notifications[0].body, payload.message.body);
        assert.equal(notifications[0].silent, true);
        assert.equal(notifications[0].vibrate, undefined);
        navigate();
        assert.equal(listeners.size, 0);
        document.readyState = 'loading';
        render();
        navigate();
        document.dispatchEvent(new Event('DOMContentLoaded'));
        assert.equal(listeners.size, 0);
        document.readyState = 'complete';
        render();
        assert.equal(listeners.size, 1);
        navigate();
        assert.equal(listeners.size, 0);
        JS;
    $process = new Process([$node, '-e', $exercise]);
    $process->setInput($script);
    $process->run();
    expect($process->getExitCode())->toBe(0, $process->getErrorOutput());
});
