<?php

/**
 * Controlled profiles, run by path. WIRECHAT_SCALE_OUT points to the result
 * file. Fixture inserts, login and assertions are outside the measured calls.
 */

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Livewire;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\DeleteExpiredMessagesJob;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\New\Group;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;
use Wirechat\Wirechat\Support\InviteLookups;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures as Fixtures;
use Wirechat\Wirechat\Tests\Support\QueryProbe;
use Wirechat\Wirechat\Tests\TestCase;

uses(TestCase::class);

class ScaledConversations extends Chats
{
    public function mount(int $depth = 10): void
    {
        parent::mount();
        $this->reloadDepth = $depth;
    }
}

beforeEach(function () {
    Fixtures::guard();
    Carbon::setTestNow('2026-06-30 12:00:00');
    Storage::fake(Wirechat::storage()->disk());
    Queue::fake();
    testPanelProvider()->attachments()->maxGroupMembers(1000)->groupInvitations()->registerRoutes(true);
    $this->me = User::factory()->create();
    $this->actingAs($this->me);
    $this->measurements = new ArrayObject;
});

afterEach(function () {
    Carbon::setTestNow();
    if ($out = getenv('WIRECHAT_SCALE_OUT')) {
        $data = is_file($out) ? json_decode(file_get_contents($out), true, flags: JSON_THROW_ON_ERROR) : [];
        file_put_contents($out, json_encode(array_replace_recursive($data, $this->measurements->getArrayCopy()), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");
    }
});

/** Scale profiles are single observations for growth, separate from the timing benchmark. */
function scaleRead(string $case, int|string $size, Closure $operation, bool $plan = false): mixed
{
    $probe = app(QueryProbe::class);
    [$value, $metrics] = $probe->measure($operation);
    if ($plan) {
        [, $diagnostic] = $probe->measure($operation, profile: true);
        $metrics['statements'] = $diagnostic['statements'];
    }
    test()->measurements[$case][$size] = $metrics;

    return $value;
}

function scaleHistory(Conversation $group, int $depth)
{
    return Livewire::test(Chat::class, ['conversation' => $group->id, 'chunk' => $depth]);
}

it('varies available conversations with a fixed first page, then varies loaded rows at fixed cardinality', function () {
    foreach ([1, 10, 25, 50, 100, 250, 500, 1000] as $n) {
        Fixtures::dialogs($this->me, $n);
        $page = scaleRead('conversations', $n, fn () => Livewire::test(Chats::class));
        expect($page->get('conversationIds'))->toBe(range($n, max(1, $n - 9)));
    }
    foreach ([10, 20, 50, 100, 250, 500] as $n) {
        $page = scaleRead('loaded conversations', $n, fn () => Livewire::test(ScaledConversations::class, ['depth' => $n]));
        expect($page->get('conversationIds'))->toBe(range(1000, 1001 - $n));
    }
});

it('varies history length, read position and message visibility', function () {
    $group = $this->me->createGroup('History');
    $peer = $group->addParticipant(User::factory()->create());
    $me = $group->participant($this->me);
    $previous = 0;
    foreach ([10, 50, 100, 500, 1000, 10000, 100000] as $n) {
        Fixtures::messages($peer, $n - $previous, $previous, ties: false);
        $previous = $n;
        $query = fn () => $group->messages()->latest()->latest('id')->limit(10)->get();
        $read = scaleRead('messages', $n, $query, $n === 100000);
        expect($read->modelKeys())->toBe(range($n, $n - 9));
        if ($n === 10000) {
            foreach (['visible' => true, 'without viewer filter (diagnostic)' => false] as $label => $filter) {
                $count = scaleRead('visibility', $label, fn () => $group->messages()
                    ->when(! $filter, fn ($q) => $q->withoutGlobalScope(WithoutRemovedMessages::class))->count(), true);
                expect($count)->toBe($n);
            }
        }
        foreach (['none' => 0, 'one' => 1, 'half' => intdiv($n, 2), 'all' => $n] as $kind => $unread) {
            $marker = $unread === $n ? null : $group->messages()->whereKey($n - $unread)->value('created_at');
            $me->update(['conversation_read_at' => $marker]);
            $plan = $n === 1000 && $kind === 'all';
            $list = fn () => Conversation::query()->whereKey($group->id);
            $count = scaleRead("count $kind", $n, fn () => $list()->withUnreadCountFor($this->me)->first()->unread_messages_count, $plan);
            $exists = scaleRead("exists $kind", $n, fn () => $list()->withUnreadExistsFor($this->me)->first()->has_unread_messages, $plan);
            $scalar = scaleRead("single $kind", $n, fn () => $group->getUnreadCountFor($this->me), $plan);
            $total = scaleRead("total $kind", $n, fn () => Conversation::getTotalUnreadCountFor($this->me), $plan);
            $message = $read->first()->setRelation('conversation', $group);
            $readBy = scaleRead("read by $kind", $n, fn () => $message->readBy($this->me), $plan);
            expect((int) $count)->toBe($unread)->and((bool) $exists)->toBe($unread > 0)
                ->and($scalar)->toBe($unread)->and($total)->toBe($unread)->and($readBy)->toBe($unread === 0);

            if ($n === 100000) {
                // Compare both predicates on the same connection, alternating
                // order after the warm calls above to reduce timing drift.
                $checks = [
                    'count' => fn () => $group->getUnreadCountFor($this->me) <= 0,
                    'exists' => fn () => $message->readBy($this->me),
                ];
                foreach (range(1, 7) as $run) {
                    $checks = array_reverse($checks, true);
                    foreach ($checks as $method => $check) {
                        $answer = scaleRead("paired $kind $method", $run, $check);
                        expect($answer)->toBe($unread === 0);
                    }
                }
            }
        }
    }
});

it('varies loaded history at a fixed day count', function () {
    $group = $this->me->createGroup('Window');
    $group->participant($this->me)->update(['conversation_read_at' => now(), 'last_active_at' => now()]);
    Fixtures::messages($group->addParticipant(User::factory()->create()), 500);
    foreach ([1, 10, 20, 40, 50, 80, 100, 160, 250, 320, 500] as $n) {
        $chat = scaleRead('loaded messages open', $n, fn () => scaleHistory($group, $n));
        expect($chat->get('loadedMessages')->collapse())->toHaveCount($n);
        scaleRead('loaded messages refresh', $n, fn () => $chat->call('$refresh'))->assertSee('Sample 499');
        expect($chat->get('loadedMessages')->collapse())->toHaveCount($n);
    }
});

it('isolates date groups at a fixed number of loaded messages', function (int $days) {
    $group = $this->me->createGroup('Dates');
    $group->participant($this->me)->update(['conversation_read_at' => now(), 'last_active_at' => now()]);
    Fixtures::messages($group->addParticipant(User::factory()->create()), 100, days: $days);
    $chat = scaleHistory($group, 100);
    scaleRead('days', $days, fn () => $chat->call('$refresh'));
    expect($chat->get('loadedMessages'))->toHaveCount($days)
        ->and($chat->get('loadedMessages')->collapse())->toHaveCount(100);
})->with([1, 10, 30, 90]);

it('varies members and measures notification fan-out with fresh access checks', function () {
    Event::fake([NotifyParticipant::class]);
    $group = $this->me->createGroup('Members');
    $message = $this->me->sendMessageTo($group, 'sample');
    foreach ([2, 10, 25, 50, 100, 200, 500, 1000] as $n) {
        Fixtures::members($group, $n);
        $page = scaleRead('members', $n, fn () => Livewire::test(Members::class, ['conversation' => $group]));
        $page->assertCount('participants', min(10, $n));
        if ($n <= 100) {
            $job = new NotifyParticipants($group, $message->fresh(), testPanelProvider()->getId());
            scaleRead('notify recipients', $n - 1, fn () => $job->handle());
        }
    }
});

it('varies former members independently of active members', function (int $size) {
    $group = $this->me->createGroup('Alumni');
    Fixtures::members($group, $size + 1);
    $group->participants()->withoutParticipantable($this->me)->update(['exited_at' => now()]);
    $page = scaleRead('former members', $size, fn () => Livewire::test(PastMembers::class, ['conversation' => $group]));
    $page->assertCount('pastMembers', 10);
    scaleRead('former members next', $size, fn () => $page->call('loadMore'))->assertCount('pastMembers', min($size, 20));
})->with([10, 100, 500, 1000]);

it('varies reactions per message', function () {
    testPanelProvider()->messageReactions();
    $group = $this->me->createGroup('Reactions');
    $group->participant($this->me)->update(['conversation_read_at' => now(), 'last_active_at' => now()]);
    Fixtures::members($group, 26);
    Fixtures::messages($group->participant($this->me), 10);
    $messages = $group->messages()->get();
    $actors = $group->participants()->orderBy('id')->pluck('id');
    $previous = 0;
    foreach ([0, 1, 5, 10, 25] as $n) {
        foreach ($messages as $message) {
            foreach ($actors->slice($previous, $n - $previous) as $actor) {
                $message->reactions()->create(['participant_id' => $actor, 'emoji' => '👍']);
            }
        }
        $previous = $n;
        $chat = scaleRead('reactions', $n, fn () => scaleHistory($group, 10));
        expect($chat->get('loadedMessages')->first()->first()->reactions)->toHaveCount($n);
    }
});

it('varies attachments across ten messages', function () {
    $group = $this->me->createGroup('Attachments');
    $group->participant($this->me)->update(['conversation_read_at' => now(), 'last_active_at' => now()]);
    Fixtures::messages($group->participant($this->me), 10);
    $messages = $group->messages()->orderBy('id')->get();
    $previous = 0;
    foreach ([0, 1, 5, 10] as $n) {
        foreach ($messages->slice($previous, $n - $previous) as $message) {
            $message->update(['type' => 'attachment', 'body' => null]);
            $message->attachment()->create([
                'file_name' => 'sample.txt', 'original_name' => 'sample.txt', 'mime_type' => 'text/plain',
                'file_path' => 'attachments/sample.txt', 'url' => '/storage/attachments/sample.txt',
            ]);
        }
        $previous = $n;
        $chat = scaleRead('attachments', $n, fn () => scaleHistory($group, 10));
        expect($chat->get('loadedMessages')->collapse()->pluck('attachment')->filter())->toHaveCount($n);
    }
});

it('measures a cold window of distinct group invite links', function () {
    $group = $this->me->createGroup('Preview target');
    $group->participant($this->me)->update(['conversation_read_at' => now(), 'last_active_at' => now()]);
    Fixtures::invites($this->me, $group, 100);
    foreach ([1, 10, 50, 100] as $n) {
        app()->forgetInstance(InviteLookups::class);
        $chat = scaleRead('invite links', $n, fn () => scaleHistory($group, $n));
        $chat->assertSee('Preview target');
        expect(app(InviteLookups::class)->previews)->toHaveCount($n);
    }
});

it('compares explicit, lazy and collection-local loading of polymorphic accounts', function (bool $mixed) {
    $group = $this->me->createGroup('Authors');
    Fixtures::members($group, $mixed ? 49 : 50);
    if ($mixed) {
        $group->addParticipant(Admin::factory()->create());
    }
    $types = $mixed ? 2 : 1;
    $ids = null;
    foreach (['lazy', 'explicit', 'automatic'] as $mode) {
        $rows = scaleRead("morph $mode", $types, function () use ($group, $mode) {
            $query = $group->participants()->orderBy('id');
            $rows = $mode === 'explicit' ? $query->with('participantable')->get() : $query->get();
            if ($mode === 'automatic') {
                $rows->withRelationshipAutoloading();
            }
            $rows->each(fn ($row) => $row->participantable);

            return $rows;
        });
        expect($rows)->toHaveCount(50);
        $accounts = $rows->map(fn ($row) => $row->participantable->getMorphClass().'/'.$row->participantable->getKey())->all();
        expect(array_unique($accounts))->toHaveCount(50)->and($accounts)->toBe($ids ?? $accounts);
        $ids = $accounts;
        $this->measurements["morph $mode"][$types]['json_bytes'] = strlen($rows->toJson());
    }
})->with([true, false]);

it('compares inverse loading, identity and serialization', function () {
    $group = $this->me->createGroup('Inverse');
    Fixtures::messages($group->participant($this->me), 50);
    foreach (['lazy', 'explicit', 'chaperone'] as $mode) {
        $parent = $group->fresh();
        $children = scaleRead('inverse', $mode, function () use ($parent, $mode) {
            $children = match ($mode) {
                'chaperone' => $parent->messages()->chaperone('conversation')->get(),
                'explicit' => $parent->messages()->with('conversation')->get(),
                default => $parent->messages()->get(),
            };
            $children->each(fn ($message) => $message->conversation);

            return $children;
        });
        expect($children->every(fn (Message $m) => $m->conversation->is($parent)))->toBeTrue();
        $this->measurements['inverse'][$mode]['same_instance'] = $children->first()->conversation === $parent;
        $this->measurements['inverse'][$mode]['json_bytes'] = strlen($children->toJson());
    }
});

it('measures expiry with fixed live history', function (int $expired) {
    $group = $this->me->createGroup('Expiry');
    $group->forceFill(['disappearing_started_at' => now()->subDays(3), 'disappearing_duration' => 60])->save();
    $author = $group->participant($this->me);
    Fixtures::messages($author, $expired + 100);
    $group->messages()->where('id', '>', $expired)->update(['created_at' => now()]);
    scaleRead('expired', $expired, fn () => (new DeleteExpiredMessagesJob)->handle());
    expect($group->messages()->withoutGlobalScopes()->count())->toBe(100);
})->with([1, 10, 50, 100]);

it('measures a jump into history, newer messages and a reconnect', function () {
    testPanelProvider()->messageReactions();
    $group = $this->me->createGroup('Navigate');
    Fixtures::messages($group->addParticipant(User::factory()->create()), 100);
    $group->messages()->whereKey(range(28, 52))->update(['reply_id' => 2]);
    $chat = scaleHistory($group, 10);
    scaleRead('history actions', 'jump', fn () => $chat->call('jumpToMessage', 40));
    expect($chat->get('loadedMessages')->collapse()->pluck('id')->all())->toBe(range(30, 50));
    scaleRead('history actions', 'newer', fn () => $chat->call('loadNewer'));
    expect($chat->get('loadedMessages')->collapse()->pluck('id')->all())->toBe(range(30, 60));
    scaleRead('history actions', 'resync', fn () => $chat->call('resyncConversation'));
    expect($chat->get('loadedMessages')->collapse()->isNotEmpty())->toBeTrue();
});

it('varies pending join requests independently of group membership', function (int $size) {
    $group = $this->me->createGroup('Approvals');
    $group->group->forceFill(['admins_must_approve_new_members' => true])->save();
    foreach (User::factory($size)->create() as $requester) {
        $group->group->requestToJoin($requester);
    }
    $group->participant($this->me)->update(['conversation_read_at' => now(), 'last_active_at' => now()]);
    $chat = scaleRead('approval banner', $size, fn () => scaleHistory($group, 10));
    $chat->assertOk();
    $info = scaleRead('group info with requests', $size, fn () => Livewire::test(
        Info::class, ['conversation' => $group->fresh()]));
    $info->assertSet('pendingJoinRequestsCount', $size);
    $dialog = scaleRead('join requests', $size, fn () => Livewire::test(
        Requests::class, ['conversation' => $group->fresh()]));
    $dialog->assertSet('hasMoreRequests', $size > 5)->assertCount('loadedRequestIds', min(5, $size));
    scaleRead('join requests next', $size, fn () => $dialog->call('loadMore'))
        ->assertSet('hasMoreRequests', $size > 10)->assertCount('loadedRequestIds', min(10, $size));
})->with([1, 5, 10, 50, 100]);

it('measures message request existence separately from reading the request', function () {
    testPanelProvider()->messageRequests();
    $recipient = User::factory()->create();
    $chat = $this->me->sendMessageRequestTo($recipient);
    $fresh = $chat->fresh();
    expect(scaleRead('message requests', 'recipient', fn () => $fresh->hasPendingMessageRequestFor($recipient), true))->toBeTrue();
    expect(scaleRead('message requests', 'sender', fn () => $fresh->hasPendingMessageRequestFrom($this->me), true))->toBeTrue();
    expect(scaleRead('message requests', 'active', fn () => $fresh->hasActiveMessageRequest(), true))->toBeTrue();
});

it('varies files in one group send with a caption', function (int $n) {
    testPanelProvider()->fileAttachments()->maxUploads(10);
    $group = $this->me->createGroup('Uploads');
    $files = array_map(fn ($i) => UploadedFile::fake()->create("file$i.pdf", 1, 'application/pdf'), range(1, $n));
    $chat = scaleHistory($group, 10)->set('files', $files)->set('body', 'caption');
    scaleRead('send files', $n, fn () => $chat->call('sendMessage'))->assertHasNoErrors();
    expect($chat->get('loadedMessages')->collapse()->pluck('id')->all())->toBe(range(max(1, $n - 8), $n + 1));
    expect($group->messages()->whereHas('attachment')->count())->toBe($n);
})->with([1, 5, 10]);

it('varies members submitted after selection and before the locking write', function (string $dialog, int $n) {
    testPanelProvider()->createChatAction()->createGroupAction()->messageRequests();
    $peers = User::factory()->count($n)->create(['name' => 'Candidate']);
    foreach ($peers as $peer) {
        $this->me->createConversationWith($peer);
    }
    $form = $dialog === 'new'
        ? Livewire::test(Group::class)->set('name', 'Submit')
        : Livewire::test(AddMembers::class, ['conversation' => $this->me->createGroup('Submit')]);
    $form->set('search', 'Candidate');
    foreach ($peers as $peer) {
        $form->call('toggleMember', $peer->getKey(), $peer->getMorphClass());
    }
    $form->assertCount('selectedMembers', $n);
    scaleRead("submit $dialog", $n, fn () => $form->call($dialog === 'new' ? 'create' : 'save'))->assertHasNoErrors();
    expect(Conversation::latest('id')->firstOrFail()->participants()->count())->toBe($n + 1);
})->with(['new', 'add'])->with([1, 5, 10]);

/** Test component for the collection autoload experiment. The package never enables autoload globally. */
class LoadingExperiment extends Component
{
    public Collection $members;

    public string $strategy;

    public function mount(int $conversation, string $strategy): void
    {
        $this->strategy = $strategy;
        $this->members = Conversation::findOrFail($conversation)->participants()->orderBy('id')->get();
    }

    public function render(): string
    {
        if ($this->strategy === 'automatic') {
            $this->members->withRelationshipAutoloading();
        } elseif ($this->strategy === 'explicit') {
            $this->members->loadMissing('participantable');
        }
        $ids = $this->members->map(fn ($row) => $row->participantable->getMorphClass().'/'.$row->participantable->getKey());

        return '<div>'.e($ids->implode(',')).'</div>';
    }
}

it('compares collection strategies across initial rendering and restoration with the same account identities', function (int $types) {
    $group = $this->me->createGroup('Autoload');
    Fixtures::members($group, $types === 1 ? 50 : 49);
    if ($types === 2) {
        $group->addParticipant(Admin::factory()->create(['id' => $this->me->getKey()]));
    }
    $expected = $group->participants()->orderBy('id')->get()->map(fn ($p) => $p->participantable_type.'/'.$p->participantable_id)->implode(',');
    foreach (['lazy', 'explicit', 'automatic'] as $mode) {
        $initial = "Livewire $mode open";
        $restore = "Livewire $mode refresh";
        $component = scaleRead($initial, $types, fn () => Livewire::test(LoadingExperiment::class, [
            'conversation' => $group->id, 'strategy' => $mode,
        ]));
        foreach ([$initial, $restore] as $request) {
            if ($request === $restore) {
                scaleRead($request, $types, fn () => $component->call('$refresh'));
            }
            $component->assertSee($expected);
            $state = (fn () => $this->lastState->getSnapshot())->call($component);
            $this->measurements[$request][$types]['snapshot'] = strlen(json_encode($state, JSON_THROW_ON_ERROR));
            $this->measurements[$request][$types]['html_bytes'] = strlen($component->html(false));
        }
    }
})->with([1, 2]);

it('profiles notification routing for a private message', function (bool $pending) {
    testPanelProvider()->messageRequests()->deleteMessageActions();
    $recipient = User::factory()->create();
    $conversation = $pending
        ? $this->me->sendMessageRequestTo($recipient)
        : $this->me->createConversationWith($recipient);
    $dialog = scaleHistory($conversation, 10)->set('body', 'Hello');
    $mode = $pending ? 'pending' : 'active';
    scaleRead('private send', $mode, fn () => $dialog->call('sendMessage'))->assertHasNoErrors();
    $id = $conversation->messages()->sole()->getKey();
    scaleRead('private delete', $mode, fn () => $dialog->call('deleteForEveryone', encrypt($id)))->assertHasNoErrors();
    expect($conversation->messages()->exists())->toBeFalse();
})->with([true, false]);
