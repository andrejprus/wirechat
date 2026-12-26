<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Queries\ParticipantSearch;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\Support\QueryProbe;

it('advances all three cursor values through ties, a moved row and a missing membership', function () {
    $me = User::factory()->create();
    PerformanceFixtures::dialogs($me, 31);
    $this->actingAs($me);
    $list = Livewire::test(Chats::class)->assertSet('conversationIds', range(31, 22))->assertSet('canLoadMore', true);
    Conversation::query()->whereKey(3)->update(['updated_at' => now()->addHour()]);
    $list->call('loadMore')->assertSet('conversationIds', range(31, 12));
    $list->call('loadMore')->assertSet('canLoadMore', false);
    expect($list->get('conversationIds'))->toBe([...range(31, 4), 2, 1]);
    $list->call('refreshLoadedChats')->assertSet('canLoadMore', true)
        ->assertSet('conversationIds', [3, ...range(31, 4), 2]);
    $list->call('loadMore')->assertSet('canLoadMore', false)
        ->assertSet('conversationIds', [3, ...range(31, 4), 2, 1]);
    Conversation::findOrFail(31)->participant($me)->update(['exited_at' => now()]);
    $list->call('$refresh')->assertDontSee('Peer 32')->call('refreshChats')->assertDontSee('Sample 31');
    expect($list->get('conversationIds'))->toHaveCount(30)->not->toContain(31);
    $list->set('search', 'NoSuchAccount')->assertSet('conversationIds', [])->assertSet('canLoadMore', false)
        ->set('search', '')->assertSet('conversationIds', [3, ...range(30, 22)]);
});

it('keeps projected columns, extra filters, eager loads and ordering on a panel join', function () {
    $me = User::factory()->create();
    $first = $me->createGroup('B group');
    $second = $me->createGroup('A group');
    $hidden = $me->createGroup('C group');
    foreach ([$first, $second, $hidden] as $group) {
        PerformanceFixtures::messages($group->participant($me), 1);
    }
    $table = Wirechat::conversationModelTable();
    $groups = Wirechat::groupModelTable();
    $projection = [];
    testPanelProvider()->modifyConversationsQuery(function (Builder $query, User $auth) use ($table, $groups, $hidden, &$projection) {
        return $query->join($groups, "$table.id", '=', "$groups.conversation_id")
            ->where("$table.id", '<>', $hidden->id)
            ->with('group')
            ->select("$groups.name as label")
            ->orderBy("$groups.name")
            ->afterQuery(function ($rows) use (&$projection) {
                $projection = $rows->map(fn ($row) => [$row->label, $row->relationLoaded('group')])->all();

                return $rows;
            });
    });
    try {
        $this->actingAs($me);
        $list = Livewire::test(Chats::class)->assertSet('conversationIds', [$second->id, $first->id]);
        expect($projection)->toBe([['A group', true], ['B group', true]]);
        $list->set('search', 'group')->assertSet('conversationIds', [$second->id, $first->id]);
    } finally {
        testPanelProvider()->modifyConversationsQuery(null);
    }
});

it('skips duplicate morph discovery for self search and keeps zero, Unicode and punctuation literal', function () {
    testPanelProvider()->searchableAttributes(['invalid', 'name']);
    $me = User::factory()->create(['name' => 'Self 0']);
    $peer = Admin::factory()->create(['name' => 'Ä_100%!', 'id' => $me->id]);
    $me->createConversationWith($peer, 'admin chat');
    $me->createConversationWith(User::factory()->create(['name' => 'ÄB1000!']), 'other chat');
    $me->createConversationWith($me, 'saved text');
    $this->actingAs($me);
    $list = Livewire::test(Chats::class);
    [, $profile] = app(QueryProbe::class)->measure(fn () => $list->set('search', 'ä_100%!'), profile: true);
    $list->assertSee('admin chat')->assertDontSee('other chat');
    $list->set('search', '0')->assertSee('admin chat')->assertSee('saved text');
    $list->set('search', 'Self')->assertSee('saved text')->assertDontSee('other chat');
    $types = array_filter($profile['statements'], fn ($row) => str_contains($row['sql'], 'select distinct') && str_contains($row['sql'], 'participantable_type'));
    expect($types)->toHaveCount(1);
});

it('resolves searchable columns on the actual connection for identical table names', function () {
    PerformanceFixtures::guard();
    config(['database.connections.directory' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => 'tenant_']]);
    $directory = DB::connection('directory');
    $directory->getSchemaBuilder()->create('users', function (Blueprint $table) {
        $table->id();
        $table->string('handle');
    });
    $directory->table('users')->insert(['handle' => 'Zoë']);
    User::factory()->create(['name' => 'Zoë']);
    $search = new ParticipantSearch(['name', 'handle'], 'zoë');
    $local = User::query();
    $remote = User::on('directory');
    $search->apply($local);
    $search->apply($remote);
    expect($local->count())->toBe(1)->and($remote->count())->toBe(1);

    $this->expectsDatabaseQueryCount(0);
    $search->apply(User::on('directory'));
    $search->apply(User::query());
});

it('seeds the unfiltered list from active memberships and rechecks just the loaded page', function () {
    $me = User::factory()->create();
    PerformanceFixtures::dialogs($me, 12);
    $this->actingAs($me);
    $inactive = Conversation::findOrFail(12)->participant($me);
    $inactive->update(['exited_at' => now()]);
    $removed = Conversation::findOrFail(11)->participant($me);
    $removed->actions()->create([
        'type' => Actions::REMOVED_BY_ADMIN,
        'actor_type' => $me->getMorphClass(), 'actor_id' => $me->getKey(),
    ]);

    $component = new Chats;
    $component->initializePanel(testPanelProvider()->getId());
    [$rows, $trace] = app(QueryProbe::class)->measure(fn () => $component->conversations(), profile: true);
    expect($rows->modelKeys())->toBe(range(10, 1));
    $discover = implode(' ', $trace['statements'][0]['plan']);
    $check = implode(' ', $trace['statements'][1]['plan']);
    expect($discover)->toContain(Wirechat::formatTableName('participants_morph_idx'))
        ->and($check)->not->toContain(Wirechat::formatTableName('participants_morph_idx'));
    $expected = Conversation::whereHas('participants', fn ($query) => $query->whereParticipantable($me))
        ->orderBy('id')->pluck('id')->all();
    expect(Conversation::whereHasParticipant($me->id, $me->getMorphClass())->orderBy('id')->pluck('id')->all())->toBe($expected)
        ->and(Conversation::whereKey(range(4, 12))->whereHasParticipant($me->id, $me->getMorphClass())
            ->orderBy('id')->pluck('id')->all())->toBe(range(4, 10));
});
