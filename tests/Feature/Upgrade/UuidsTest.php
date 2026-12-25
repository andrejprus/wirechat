<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;
use Wirechat\Wirechat\Models\Conversation;

// "Models and UUIDv7" (Laravel 12 guide). The package has its own trait and does
// not use HasUuids, so these pin what it generates and which keys it accepts.

beforeEach(fn () => config(['wirechat.uses_uuid_for_conversations' => true]));

test('new conversation keys are ordered version 7 UUIDs', function () {
    $first = (new Conversation)->newUniqueId();
    $this->travel(1)->seconds();
    $second = (new Conversation)->newUniqueId();

    expect(Uuid::fromString($first)->getFields()->getVersion())->toBe(7)
        ->and(strcmp($first, $second))->toBeLessThan(0);
});

test('version 4 keys stored before the change still resolve', function (string $key) {
    $conversation = new Conversation;

    expect($conversation->resolveRouteBindingQuery($conversation->newQuery(), $key)->getBindings())->toBe([$key]);
})->with([
    'version 4' => fn () => (string) Str::uuid(),
    'version 7' => fn () => (string) Str::uuid7(),
]);

test('a key that is not a UUID is not looked up', function () {
    $conversation = new Conversation;

    $conversation->resolveRouteBindingQuery($conversation->newQuery(), '1');
})->throws(ModelNotFoundException::class);
