<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;

class HostUnreadConversation extends Conversation
{
    public static function unreadCountSubqueryFor(Model|Authenticatable $user): Builder
    {
        return Message::query()->withoutGlobalScopes()->selectRaw('count(*) + 37');
    }

    public static function unreadExistsSubqueryFor(Model|Authenticatable $user): Builder
    {
        return Message::query()->withoutGlobalScopes()->selectRaw('count(*) + 42');
    }
}

it('seeks to the read marker for list counts and indicators and preserves null timestamps', function () {
    expect(DB::getDriverName())->toBe('sqlite')->and(DB::getDatabaseName())->toBe(':memory:');
    $reader = User::factory()->create();
    $group = $reader->createGroup('Archive');
    $author = $group->addParticipant(Admin::factory()->create(['id' => $reader->getKey()]));
    $this->actingAs($reader);
    PerformanceFixtures::messages($author, 2000);
    $messages = Wirechat::messageModelTable();
    DB::table($messages)->where('id', 1)->update(['created_at' => null]);
    $participant = $group->participant($reader);
    $view = fn () => Conversation::query()->select('id')->whereKey($group->getKey())
        ->withUnreadCountFor($reader, 'n')->withUnreadExistsFor($reader, 'flag')
        ->addSelect(['reference' => Conversation::unreadCountSubqueryFor($reader), 'indicator' => Conversation::unreadExistsSubqueryFor($reader)])
        ->firstOrFail();

    foreach (['never' => 2000, 'tail' => 2, 'complete' => 0, 'exited' => 0] as $stage => $expected) {
        if ($stage === 'tail' || $stage === 'complete') {
            $participant->update(['conversation_read_at' => DB::table($messages)->where('id', 2000 - $expected)->value('created_at')]);
        } elseif ($stage === 'exited') {
            $participant->update(['conversation_read_at' => null, 'exited_at' => now()]);
        }

        $listed = $view();
        expect($listed->n)->toBe($expected)->toBe($listed->reference)
            ->and($listed->flag)->toBe($expected > 0 ? 1 : null)->toBe($listed->indicator);
    }

    foreach ([false, true] as $statistics) {
        if ($statistics) {
            DB::statement('analyze');
        }
        foreach (['withUnreadCountFor', 'withUnreadExistsFor'] as $scope) {
            $query = Conversation::query()->whereKey($group->getKey())->{$scope}($reader)->toBase();
            $plan = DB::select('explain query plan '.$query->toSql(), $query->getBindings());
            $seeks = array_filter(array_column($plan, 'detail'), fn ($detail) => str_contains($detail, 'SEARCH '.$messages.' ')
                && str_contains($detail, 'conversation_id=? AND created_at>?'));
            expect($seeks)->not->toBeEmpty();
        }
    }
});

it('keeps host unread subqueries and custom aliases on the conversation list', function () {
    $reader = User::factory()->create();
    $group = $reader->createGroup('Override');
    $this->actingAs($reader);
    $listed = HostUnreadConversation::query()->whereKey($group->getKey())
        ->withUnreadCountFor($reader, 'counter')->withUnreadExistsFor($reader, 'indicator')->firstOrFail();
    expect($listed->counter)->toBe(37)->and($listed->indicator)->toBe(42);
});

it('retains the aggregate semantics of a host scope which adds rows to the participant relation', function () {
    $reader = User::factory()->create();
    $group = $reader->createGroup('Scope');
    PerformanceFixtures::messages($group->addParticipant(User::factory()->create()), 1);
    $this->actingAs($reader);
    $scopes = Participant::getAllGlobalScopes();
    try {
        Participant::addGlobalScope('host', function (Builder $builder) {
            $categories = DB::query()->selectRaw('1 as n')->unionAll(DB::query()->selectRaw('2 as n'));
            $builder->crossJoinSub($categories, 'host_categories');
        });
        $row = Conversation::query()->withUnreadCountFor($reader, 'counter')
            ->addSelect(['reference' => Conversation::unreadCountSubqueryFor($reader)])
            ->findOrFail($group->getKey());
        expect($row->reference)->toBe(2)->and($row->counter)->toBe($row->reference);
    } finally {
        Participant::setAllGlobalScopes($scopes);
    }
});
