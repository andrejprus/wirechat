<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Queue;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\InviteLookups;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\Support\QueryProbe;
use Wirechat\Wirechat\Tests\TestCase;

uses(TestCase::class);

function wirechatRelationInventory(Model $model, ReflectionMethod $method): array
{
    /** @var Relation $relation */
    $relation = $model->{$method->name}();
    expect($relation)->toBeInstanceOf(Relation::class);
    $inverse = $relation instanceof BelongsTo;
    $pivot = $relation instanceof BelongsToMany;
    $morph = $relation instanceof MorphTo;
    $modelName = $model::class;
    $target = $morph ? null : $relation->getRelated();
    $foreign = $pivot ? $relation->getForeignPivotKeyName() : $relation->getForeignKeyName();
    $table = match (true) {
        $pivot => $relation->getTable(),
        $inverse => $model->getTable(),
        default => $target->getTable(),
    };
    $type = method_exists($relation, 'getMorphType') ? $relation->getMorphType() : null;
    $columns = $model->getConnection()->getSchemaBuilder()->getColumnListing($table);
    expect($columns)->toContain($foreign);
    if ($type) {
        expect($columns)->toContain($type);
    }
    if ($pivot) {
        expect($columns)->toContain($relation->getRelatedPivotKeyName());
    }

    return [
        'model' => $modelName, 'name' => $method->name, 'kind' => class_basename($relation),
        'source' => str_replace(dirname(__DIR__, 2).'/', '', $method->getFileName()).':'.$method->getStartLine(),
        'target' => $target ? $target::class : 'morph map or stored type',
        'foreign_table' => $table, 'foreign_key' => $foreign, 'morph_type' => $type,
        'local_key' => $relation instanceof HasOneOrMany ? $relation->getLocalKeyName() : ($pivot ? $relation->getParentKeyName() : null),
        'owner_key' => $inverse ? $relation->getOwnerKeyName() : null,
        'related_pivot_key' => $pivot ? $relation->getRelatedPivotKeyName() : null,
        'connection' => $relation->getQuery()->getModel()->getConnection()->getName(),
        'removed_scopes' => $relation->getQuery()->removedScopes(),
        'eager' => array_keys($relation->getQuery()->getEagerLoads()),
    ];
}

it('records effective first-party models, keys and relationships on the test connection', function () {
    PerformanceFixtures::guard();
    $this->actingAs(User::factory()->create());
    $models = $relationships = $indexes = [];
    $overrides = array_flip(config('wirechat.models'));
    $classes = array_values(config('wirechat.models'));
    $classes[] = Admin::class;
    sort($classes);
    foreach ($classes as $class) {
        $ref = new ReflectionClass($class);
        [$model, $setup] = app(QueryProbe::class)->measure(fn () => new $class);
        $source = str_replace(dirname(__DIR__, 2).'/', '', $ref->getFileName());
        $table = $model->getTable();
        $connection = $model->getConnection();
        $schema = $connection->getSchemaBuilder();
        $indexes[$table] = $schema->getIndexes($table);
        $methods = $events = $scopes = $attributes = $hooks = [];
        foreach ($ref->getMethods() as $method) {
            if (! str_starts_with((string) $method->getFileName(), dirname(__DIR__, 2).'/app/')) {
                continue;
            }
            $name = $method->name;
            $declared = (string) $method->getReturnType();
            if (str_starts_with($name, 'scope')) {
                $scopes[] = $name;
            }
            if (preg_match('/^(boot|initialize)/', $name)) {
                $hooks[] = $name;
            }
            if ($declared === Attribute::class || preg_match('/^(get|set).+Attribute$/', $name)) {
                $attributes[] = $name;
            }
            if ($method->isPublic() && $method->getNumberOfParameters() === 0 &&
                (is_subclass_of($declared, Relation::class) || preg_match('/@return (?:Morph|HasOne|HasMany|BelongsTo)/', (string) $method->getDocComment()))) {
                $relationships[] = wirechatRelationInventory($model, $method);
                $methods[] = $name;
            }
        }
        $listeners = app('events')->getRawListeners();
        foreach ($model->getObservableEvents() as $event) {
            if (! empty($listeners["eloquent.$event: $class"])) {
                $events[] = $event;
            }
        }
        $globals = [];
        foreach ($model->getGlobalScopes() as $key => $scope) {
            $globals[] = $scope instanceof Closure ? (strlen($key) === 32 ? 'closure' : $key) : $scope::class;
        }
        $traits = class_uses_recursive($model);
        $models[$class] = [
            'file' => $source, 'base' => get_parent_class($model), 'traits' => array_values($traits),
            'application' => in_array($class, [User::class, Admin::class], true),
            'configured_as' => $overrides[$class] ?? null, 'connection' => $connection->getName(),
            'table' => $table, 'columns' => $schema->getColumnListing($table), 'key' => $model->getKeyName(),
            'key_type' => $model->getKeyType(), 'incrementing' => $model->getIncrementing(),
            'timestamps' => $model->usesTimestamps(), 'soft_deletes' => isset($traits[SoftDeletes::class]),
            'casts' => $model->getCasts(), 'attributes' => $attributes,
            'appends' => $model->getAppends(), 'visible' => $model->getVisible(), 'hidden' => $model->getHidden(),
            'default_eager' => array_keys($model->newQuery()->getEagerLoads()), 'relations' => $methods,
            'events' => $events, 'hooks' => $hooks,
            'global_scopes' => $globals, 'local_scopes' => $scopes,
            'builder' => $model->newQuery()::class, 'collection' => $model->newCollection()::class,
            'factory_trait' => method_exists($model, 'factory'),
            'factory' => $ref->hasMethod('newFactory') && $ref->getMethod('newFactory')->getFileName() === $ref->getFileName()
                ? $model::factory()::class : null,
            'constructor_queries' => $setup['queries'],
        ];
    }
    expect($models)->toHaveCount(13)->and($relationships)->not->toBeEmpty();
    if ($out = getenv('WIRECHAT_INVENTORY_OUT')) {
        foreach (compact('models', 'relationships', 'indexes') as $file => $rows) {
            file_put_contents("$out/$file.json", json_encode($rows, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
        }
    }
});

it('records plans for optional features without logging their values', function () {
    PerformanceFixtures::guard();
    Queue::fake();
    $panel = testPanelProvider()->groupInvitations()->messageReactions()->registerRoutes(true);
    $me = User::factory()->create();
    $this->actingAs($me);
    $chat = $me->createGroup('Features');
    $group = $chat->group;
    $group->forceFill(['admins_must_approve_new_members' => true])->save();
    PerformanceFixtures::members($chat, 100);
    $author = $chat->participants()->withoutParticipantable($me)->firstOrFail();
    PerformanceFixtures::messages($author, 10);
    $message = $chat->messages()->firstOrFail();
    foreach ($chat->participants()->limit(10)->get() as $member) {
        $message->reactions()->create(['participant_id' => $member->id, 'emoji' => '👍']);
    }
    foreach (User::factory(10)->create() as $candidate) {
        $group->requestToJoin($candidate);
    }
    PerformanceFixtures::invites($me, $chat, 10);
    $tokens = $group->inviteLinks()->pluck('token')->all();

    $statements = [];
    foreach ([
        'message_reactions' => fn () => $message->reactions()->with('participant.participantable')->get(),
        'reaction_author' => fn () => Wirechat::messageReactionModelClass()::query()
            ->where('participant_id', $author->id)->get(),
        'author_messages' => fn () => $author->messages()->get(),
        'invitation_previews' => fn () => app(InviteLookups::class)->loadPreviews($panel, $tokens),
        'join_request_banner' => fn () => $group->pendingJoinRequestSummary(),
        'pending_join_requests' => fn () => $group->pendingJoinRequests()->latest()->limit(6)->toBase()->pluck('id'),
    ] as $flow => $read) {
        [$value, $metrics] = app(QueryProbe::class)->measure($read, profile: true);
        $statements[$flow] = $metrics['statements'];
        expect($statements[$flow][0]['plan'])->not->toBeEmpty();
        match ($flow) {
            'message_reactions', 'author_messages' => expect($value)->toHaveCount(10),
            'reaction_author' => expect($value)->toHaveCount(1),
            'invitation_previews' => expect(array_filter(app(InviteLookups::class)->previews))->toHaveCount(10),
            'join_request_banner' => expect($value)->toBe([10, 10]),
            'pending_join_requests' => expect($value)->toHaveCount(6),
        };
    }

    if ($out = getenv('WIRECHAT_INVENTORY_OUT')) {
        file_put_contents("$out/feature-plans.json", json_encode($statements, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    }
});
