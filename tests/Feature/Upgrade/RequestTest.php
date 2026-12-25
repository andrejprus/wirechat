<?php

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

// Request forgery protection (Laravel 13 guide) and route precedence (Laravel 12 guide).

beforeEach(fn () => testPanelProvider()->groupInvitations());

function joinInviteWithoutToken(string $site): TestResponse
{
    $owner = User::factory()->create();
    $invite = primaryInviteFor($owner);

    // The middleware lets every request through while the unit tests run.
    app()['env'] = 'production';

    $response = test()->actingAs(User::factory()->create())
        ->post(testPanelProvider()->inviteJoinRoute($invite->token), [], ['Sec-Fetch-Site' => $site]);

    // Tearing the database down asks for confirmation in production.
    app()['env'] = 'testing';

    return $response;
}

test('a cross site invite join without a token is refused', function () {
    joinInviteWithoutToken('cross-site')->assertStatus(419);

    expect(session()->has('wirechat_pending_invite_token'))->toBeFalse();
});

test('a same origin invite join passes by its origin', function () {
    joinInviteWithoutToken('same-origin')->assertStatus(Response::HTTP_FOUND);
});

test('the invite join route is covered by the request forgery middleware', function () {
    $route = Route::getRoutes()->getByName('wirechat.'.testPanelProvider()->getPath().'.invite.join');

    expect(app('router')->gatherRouteMiddleware($route))->toContain(PreventRequestForgery::class);
});

test('a route name shared with the demo application leads to one address', function () {
    $addresses = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'wirechat.'))
        ->groupBy(fn ($route) => $route->getName())
        ->map(fn ($routes) => $routes->map(fn ($route) => $route->getDomain().$route->uri())->unique()->count());

    expect($addresses)->not->toBeEmpty()
        ->and($addresses->filter(fn (int $count) => $count > 1)->all())->toBe([]);
});

test('the chat route keeps its access checks whichever definition wins', function () {
    $route = Route::getRoutes()->getByName('wirechat.'.testPanelProvider()->getPath().'.chat');

    expect($route->gatherMiddleware())->toContain(
        'wirechat.panelAccess:'.testPanelProvider()->getId(),
        'belongsToConversation',
    );
});
