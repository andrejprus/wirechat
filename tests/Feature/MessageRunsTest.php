<?php

use App\Models\User;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;

/**
 * Whether each rendered message opens a run: it gets the gap above it, and the sender's name.
 */
function runStarts(string $html, iterable $messages): array
{
    $starts = [];

    foreach ($messages as $message) {
        preg_match('/<div\s+class="(flex gap-2[^"]*)"\s+data-message-id="'.$message->getKey().'"/', $html, $row);
        $after = substr($html, strpos($html, 'data-message-id="'.$message->getKey().'"'));
        preg_match('/<div\s+dusk="message-sender-name"\s+class="([^"]*)"/', $after, $name);

        expect(preg_match('/(^| )hidden( |$)/', $name[1]))->toBe(str_contains($row[1], 'mt-2.5') ? 0 : 1);

        $starts[] = str_contains($row[1], 'mt-2.5');
    }

    return $starts;
}

it('groups only neighbouring messages of one sender into a run', function () {
    $auth = User::factory()->create();
    $anna = User::factory()->create();
    $ben = User::factory()->create();
    $conversation = $auth->createGroup('Test');
    $conversation->addParticipant($anna);
    $conversation->addParticipant($ben);

    $messages = collect([
        [$anna, 'one'], [$anna, 'two'], [$ben, 'three'], [$anna, 'four'], [$anna, 'five'],
    ])->map(fn (array $row) => $row[0]->sendMessageTo($conversation, $row[1]));

    $html = Livewire::actingAs($auth)->test(Chat::class, ['conversation' => $conversation->id])->html();

    expect(runStarts($html, $messages))->toBe([true, false, true, true, false]);
});

it('never joins messages whose sender no longer exists', function () {
    $auth = User::factory()->create();
    $gone = User::factory()->create();
    $conversation = $auth->createGroup('Test');
    $conversation->addParticipant($gone);

    $messages = collect(['one', 'two'])->map(fn (string $body) => $gone->sendMessageTo($conversation, $body));
    User::query()->whereKey($gone->getKey())->delete();

    $html = Livewire::actingAs($auth)->test(Chat::class, ['conversation' => $conversation->id])->html();

    expect(runStarts($html, $messages))->toBe([true, true]);
});
