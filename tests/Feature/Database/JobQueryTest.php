<?php

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\DeleteExpiredMessagesJob;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\Support\QueryProbe;

it('expires only eligible messages across chunks while running individual attachment and model hooks', function () {
    Queue::fake();
    $disk = Storage::fake(Wirechat::storage()->disk());
    $this->travelTo(now()->startOfSecond());
    $owner = User::factory()->create();
    $chat = $owner->createGroup('Expiry');
    $chat->forceFill(['disappearing_started_at' => now()->subDays(3), 'disappearing_duration' => 60])->save();
    PerformanceFixtures::messages($chat->participant($owner), 261);
    $chat->messages()->where('id', '>', 205)->update(['created_at' => now()]);
    $chat->messages()->whereKey(206)->update(['created_at' => now()->subMinute()]);
    $chat->messages()->whereKey(207)->update(['created_at' => now()->addHour()]);
    $chat->messages()->whereKey(208)->update(['created_at' => $chat->disappearing_started_at]);
    $chat->messages()->whereKey(2)->update(['kept_at' => now()]);
    $chat->messages()->whereKey(3)->update(['kept_at' => now(), 'deleted_at' => now()]);
    foreach ([1, 202, 206] as $id) {
        $path = "attachments/$id.txt";
        $disk->put($path, 'fixture');
        $chat->messages()->findOrFail($id)->attachment()->create([
            'file_name' => "$id.txt", 'original_name' => "$id.txt", 'mime_type' => 'text/plain',
            'file_path' => $path, 'url' => '/storage/'.$path,
        ]);
    }

    $table = Wirechat::attachmentModelTable();
    $deleted = $attachmentReads = 0;
    Message::forceDeleted(function () use (&$deleted) {
        $deleted++;
    });
    DB::listen(function (QueryExecuted $query) use (&$attachmentReads, $table) {
        if (str_starts_with($query->sql, 'select') && str_contains($query->sql, '"'.$table.'"')) {
            $attachmentReads++;
        }
    });
    [, $stats] = app(QueryProbe::class)->measure(fn () => (new DeleteExpiredMessagesJob)->handle());
    expect($chat->messages()->withoutGlobalScopes()->orderBy('id')->pluck('id')->all())->toBe([2, ...range(206, 261)])
        ->and($deleted)->toBe(204)
        ->and($attachmentReads)->toBe(3)
        ->and($stats['models'])->toBe(209); // Conversation, 204 expired, one boundary and three attachments.
    $disk->assertMissing(['attachments/1.txt', 'attachments/202.txt']);
    $disk->assertExists('attachments/206.txt');
});

it('loads notification recipients once per batch in addition to fresh per-recipient authorization', function () {
    Queue::fake();
    Event::fake([NotifyParticipant::class]);
    $owner = User::factory()->create();
    $chat = $owner->createGroup('Delivery');
    PerformanceFixtures::members($chat, 100);
    $message = $owner->sendMessageTo($chat, 'Ready');
    $job = new NotifyParticipants($chat, $message->fresh(), testPanelProvider()->getId());
    $batchReads = $authReads = 0;
    DB::listen(function (QueryExecuted $query) use (&$batchReads, &$authReads) {
        if (str_starts_with($query->sql, 'select * from "users"')) {
            if (str_contains($query->sql, ' in (')) {
                $batchReads++;
            } else {
                $authReads++;
            }
        }
    });
    $job->handle();
    Event::assertDispatchedTimes(NotifyParticipant::class, 99);
    $ids = Event::dispatched(NotifyParticipant::class)->map(fn ($args) => $args[0]->participantId);
    expect($ids->unique())->toHaveCount(99)
        ->and($ids)->not->toContain($owner->id)
        ->and($authReads)->toBe(99)
        ->and($batchReads)->toBe(2);
});

it('deletes a group cover with the model hook without checking unrelated attachments', function () {
    Queue::fake();
    $disk = Storage::fake(Wirechat::storage()->disk());
    $group = User::factory()->create()->createGroup('Cover')->group;
    $cover = $group->cover()->create([
        'file_path' => 'attachments/cover.png', 'file_name' => 'cover.png', 'original_name' => 'cover.png',
        'mime_type' => 'image/png', 'url' => '/cover.png',
    ]);
    $disk->put($cover->file_path, 'fixture');
    $group->load('cover');
    $table = Wirechat::attachmentModelTable();
    $reads = 0;
    DB::listen(function (QueryExecuted $query) use (&$reads, $table) {
        if (str_starts_with($query->sql, 'select') && str_contains($query->sql, '"'.$table.'"')) {
            $reads++;
        }
    });
    $group->delete();
    $disk->assertMissing($cover->file_path);
    expect($reads)->toBe(0);
    $this->assertModelMissing($cover);
});
