<?php

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Tests\Support\ChatWorkloads;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\Support\QueryProbe;

afterEach(function () {
    Carbon::setTestNow();
    fake()->seed();
});

// Observed upper bounds for SQLite Testbench with the panel configured below.
// Pairs are [executed statements, retrieved Eloquent models]. See Phase 06, report 28.
const WIRECHAT_REQUEST_BUDGETS = [
    'small/chat list: open' => [10, 24],
    'small/chat list: refresh' => [9, 24],
    'small/chat list: search' => [13, 15],
    'small/chat list: load more' => [9, 24],
    'small/private chat: open' => [11, 16],
    'small/private chat: refresh' => [10, 17],
    'small/group chat: open' => [16, 33],
    'small/group chat: refresh' => [11, 31],
    'small/group chat: send message' => [15, 32],
    'small/group chat: load older' => [14, 45],
    'small/group chat, 40 messages: refresh' => [11, 70],
    'small/group chat: download attachment' => [7, 14],
    'small/group info: open' => [6, 4],
    'small/members: open' => [5, 22],
    'small/members: refresh' => [5, 22],
    'small/members: search' => [9, 5],
    'small/members: load more' => [5, 22],
    'small/past members: open' => [9, 14],
    'small/past members: refresh' => [10, 15],
    'small/add members, 5 selected: refresh' => [11, 10],
    'small/invite dialog (lobby): open' => [8, 15],
    'small/invite page: GET' => [9, 14],
    'page/chat list: open' => [10, 49],
    'page/chat list: refresh' => [9, 49],
    'page/chat list: search' => [13, 34],
    'page/chat list: load more' => [10, 73],
    'page/private chat: open' => [11, 16],
    'page/private chat: refresh' => [10, 17],
    'page/group chat: open' => [16, 33],
    'page/group chat: refresh' => [11, 31],
    'page/group chat: send message' => [15, 32],
    'page/group chat: load older' => [14, 45],
    'page/group chat, 40 messages: refresh' => [11, 70],
    'page/group chat: download attachment' => [7, 14],
    'page/group info: open' => [6, 4],
    'page/members: open' => [5, 23],
    'page/members: refresh' => [5, 22],
    'page/members: search' => [9, 24],
    'page/members: load more' => [6, 43],
    'page/past members: open' => [9, 36],
    'page/past members: refresh' => [10, 36],
    'page/add members, 5 selected: refresh' => [11, 10],
    'page/invite dialog (lobby): open' => [8, 15],
    'page/invite page: GET' => [9, 14],
    'reactions' => [17, 29],
    'load newer' => [15, 70],
    'invite preview' => [4, 3],
    'attachment preview' => [4, 3],
];

function assertChatBudget(string $workflow, array $metrics): void
{
    if ($out = getenv('WIRECHAT_BUDGET_OUT')) {
        file_put_contents($out, json_encode([$workflow, $metrics['queries'], $metrics['models']], JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
    }
    [$queries, $models] = WIRECHAT_REQUEST_BUDGETS[$workflow];
    expect($metrics['queries'])->toBeLessThanOrEqual($queries, "$workflow SQL")
        ->and($metrics['models'])->toBeLessThanOrEqual($models, "$workflow hydration");
}

// A single pass over two short fixtures. The 200-member timing run stays opt-in.
it('bounds queries and model hydration for the main requests', function (string $fixture) {
    $size = ChatWorkloads::DATASETS['small'];
    if ($fixture === 'page') {
        $size = array_replace($size, ['privateChats' => 12, 'groups' => 2, 'mainMembers' => 21, 'pastMembers' => 12]);
    }

    $data = ChatWorkloads::seed($size);
    foreach (ChatWorkloads::scenarios($data) as $name => $steps) {
        cache()->flush();
        $memberSearch = $name === 'members: search';
        [$result, $metrics] = ChatWorkloads::once($steps[0], $steps[1], $steps[2], profile: $memberSearch);
        $result->assertOk();
        if ($memberSearch) {
            // The search excludes the viewer. Rechecking the two management
            // policies now requires one group, shared by both checks.
            expect($metrics['hydration'][Group::class]['count'])->toBe(1)
                ->and($metrics['hydration'][Conversation::class]['count'])->toBe(1)
                ->and($metrics['hydration'][Participant::class]['repeated'])->toBe(0);
        }
        if (isset($steps[3])) {
            $steps[3]();
        }
        assertChatBudget("$fixture/$name", $metrics);
        unset($result);
    }
})->with(['small', 'page']);

it('bounds newer messages, reaction rendering, invitation and attachment previews', function () {
    PerformanceFixtures::guard();
    Queue::fake();
    Storage::fake(Wirechat::storage()->disk());
    testPanelProvider()->groupInvitations()->attachments()->imageThumbnails()->messageReactions()->registerRoutes(true);
    $me = User::factory()->create();
    $group = $me->createGroup('Reactions');
    $peer = $group->addParticipant(User::factory()->create());
    PerformanceFixtures::messages($peer, 50);
    $this->actingAs($me);
    foreach ($group->messages()->get() as $message) {
        $message->reactions()->create(['participant_id' => $peer->id, 'emoji' => '👍']);
    }
    $probe = app(QueryProbe::class);
    [$chat, $metrics] = $probe->measure(fn () => Livewire::test(Chat::class, ['conversation' => $group->id]));
    $chat->assertSee('👍');
    assertChatBudget('reactions', $metrics);
    $chat->call('jumpToMessage', 21)->assertSet('canLoadNewer', true);
    [, $metrics] = $probe->measure(fn () => $chat->call('loadNewer'));
    $chat->assertSee('Sample 40')->assertSet('canLoadNewer', true);
    assertChatBudget('load newer', $metrics);

    PerformanceFixtures::invites($me, $group, 1);
    $link = $group->messages()->latest('id')->firstOrFail();
    [$preview, $metrics] = $probe->measure(fn () => $link->groupInvitePreview(testPanelProvider()));
    expect($preview['members_count'])->toBe(2);
    assertChatBudget('invite preview', $metrics);
    [, $metrics] = $probe->measure(fn () => $link->groupInvitePreview(testPanelProvider()));
    expect($metrics['queries'])->toBe(0);

    Storage::disk(Wirechat::storage()->disk())->put('attachments/sample.png', 'synthetic');
    $attachment = $message->attachment()->create([
        'file_path' => 'attachments/sample.png', 'file_name' => 'sample.png', 'original_name' => 'sample.png',
        'mime_type' => 'image/png', 'url' => '/sample.png',
    ]);
    $url = $attachment->thumbnailUrl('small', testPanelProvider())
        ?? route('wirechat.attachment', ['attachment' => $attachment->id, 'panel' => testPanelProvider()->getId()]);
    [$response, $metrics] = $probe->measure(fn () => $this->get($url));
    $response->assertOk();
    assertChatBudget('attachment preview', $metrics);
});

it('uses one statement to read all counters or all indicators without hydrating messages', function (string $mode) {
    $me = User::factory()->create();
    PerformanceFixtures::dialogs($me, 50);
    $this->actingAs($me);
    $this->expectsDatabaseQueryCount(1);
    [$rows, $metrics] = app(QueryProbe::class)->measure(fn () => $mode === 'count'
        ? Conversation::withUnreadCountFor($me)->get()
        : Conversation::withUnreadExistsFor($me)->get());
    expect($rows)->toHaveCount(50)
        ->and($metrics['models'])->toBe(50)
        ->and($rows->pluck($mode === 'count' ? 'unread_messages_count' : 'has_unread_messages')->unique()->all())->toBe([1]);
})->with(['count', 'exists']);
