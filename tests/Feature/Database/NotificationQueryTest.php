<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Tests\Support\QueryProbe;

it('routes pending messages directly using one request read at the time of the broadcast', function () {
    Queue::fake();
    Event::fake([NotifyParticipant::class]);
    testPanelProvider()->messageRequests()->deleteMessageActions();
    [$sender, $recipient] = User::factory(2)->create()->all();
    $conversation = $sender->sendMessageRequestTo($recipient);
    $dialog = Livewire::actingAs($sender)->test(Chat::class, ['conversation' => $conversation->id])->set('body', 'Hello');
    $probe = app(QueryProbe::class);
    [, $sent] = $probe->measure(fn () => $dialog->call('sendMessage'), profile: true);
    $id = $conversation->messages()->sole()->id;
    [, $deleted] = $probe->measure(fn () => $dialog->call('deleteForEveryone', encrypt($id)), profile: true);
    Queue::assertNotPushed(NotifyParticipants::class);
    Event::assertDispatchedTimes(NotifyParticipant::class, 2);
    Event::assertDispatched(NotifyParticipant::class, fn ($event) => $event->participantId === $recipient->getKey());
    foreach ([$sent, $deleted] as $metrics) {
        $table = '"'.Wirechat::messageRequestModelTable().'"';
        $reads = collect($metrics['statements'])->filter(fn ($row) => str_starts_with($row['origin'] ?? '', 'app/Livewire/Chat/Chat.php')
            && str_starts_with($row['sql'], "select * from $table"));
        expect($reads)->toHaveCount(1);
        $probes = collect($metrics['statements'])->filter(fn ($row) => str_starts_with($row['origin'] ?? '', 'app/Models/Conversation.php')
            && str_starts_with($row['sql'], "select exists(select * from $table")
            && $row['bindings'] === 2);
        // The separate visibility check must still run.
        expect($probes->count())->toBeLessThanOrEqual(1);
    }
});

it('counts only pending requests with a conversation and the exact sender or recipient identity once', function () {
    Queue::fake();
    testPanelProvider()->messageRequests();
    $me = User::factory()->create();
    $this->actingAs($me);
    $other = Admin::factory()->create(['id' => $me->id]);
    $contacts = User::factory(4)->create();
    $outgoing = $me->sendMessageRequestTo($contacts[0]);
    $incoming = $contacts[1]->sendMessageRequestTo($me);
    $contacts[2]->sendMessageRequestTo($other);
    $component = new Chats;
    $component->initializePanel(testPanelProvider()->getId());
    $read = fn () => $component->pendingMessageRequestsCount();
    expect($read())->toBe(2);
    $outgoing->acceptMessageRequestFor($contacts[0], $contacts[0]);
    expect($read())->toBe(1);
    $incoming->dismissMessageRequestFor($me, $me);
    expect($read())->toBe(0);
    $request = $me->sendMessageRequestTo($contacts[3])->pendingMessageRequests()->sole();
    $request->forceFill(['recipient_id' => $me->id, 'recipient_type' => $me->getMorphClass()])->save();
    expect($read())->toBe(1);
    $request->forceFill(['conversation_id' => null])->save();
    expect($read())->toBe(0);
    testPanelProvider()->messageRequests(false);
    [$count, $stats] = app(QueryProbe::class)->measure($read);
    expect($count)->toBe(0)->and($stats['queries'])->toBe(0);
});
