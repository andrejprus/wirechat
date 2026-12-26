<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Tests\Performance\Upgrade\Consumer;

function probe(string $action, bool $isRoot): array
{
    Carbon::setTestNow('2026-01-15 12:00:00 UTC');
    $model = $isRoot ? User::class : Consumer::class;
    config(['auth.providers.users.model' => $model, 'wirechat.models.user' => $model]);

    return match ($action) {
        'unmarked' => unmarkedIndexes(),
        'seed' => seedHost($model),
        'read' => logicalResults($model),
        'reaction' => addReaction(),
        'smoke' => ['orm' => smoke($model), 'catalog' => catalog()],
        default => throw new InvalidArgumentException('Unknown fixture probe'),
    };
}

/** A consumer can migrate before it has any account tables. */
function actors(string $model): array
{
    $table = (new $model)->getTable();
    if ($model === Consumer::class && ! Schema::hasTable($table)) {
        Schema::create($table, function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
    }

    // No password authentication is involved. Keep the synthetic accounts inert.
    if (DB::table($table)->doesntExist()) {
        DB::table($table)->insert(array_map(fn ($id) => ['id' => $id, 'name' => "Member $id"] + (
            $model === User::class
                ? ['email' => "user$id@example.test", 'password' => '', 'email_verified_at' => now()]
                : []
        ), range(1, 8)));
    }
    $users = $model::query()->get()->keyBy('id')->all();
    Auth::setUser($users[1]);

    return $users;
}

/** Start all populated upgrade cases with seven conversations and 38 messages. */
function seedHost(string $model): array
{
    $u = actors($model);
    $dialog = $u[1]->createConversationWith($u[2]);
    $messages = [];
    for ($i = 1; $i <= 28; $i++) {
        $sender = $u[$i % 2 ? 1 : 2];
        Auth::setUser($sender);
        config(['wirechat.encryption.enabled' => $i === 17]);
        $messages[$i] = $sender->sendMessageTo($dialog, "Message $i Ąžuolas Привет Łódź العربية 中文 日本語 👩🏽‍💻 e\u{0301}");
    }

    Auth::setUser($u[1]);
    $messages[3]->forceFill(['reply_id' => $messages[2]->getKey(), 'meta' => ['custom' => ['n' => 3]]])->save();
    $messages[4]->deleteFor($u[1]);
    Auth::setUser($u[2]);
    $messages[2]->deleteForEveryone($u[2]); // Parent of a reply remains soft-deleted.
    Auth::setUser($u[1]);
    $dialog->markAsRead($u[1]);

    $self = $u[1]->createConversationWith($u[1]);
    $u[1]->sendMessageTo($self, 'self');
    $deleted = $u[1]->createConversationWith($u[3], 'deleted for one reader');
    $deleted->deleteFor($u[1]);
    $cleared = $u[1]->createConversationWith($u[4], 'cleared for one reader');
    $cleared->clearFor($u[1]);

    $group = $u[1]->createGroup('Support', 'Description');
    foreach ([2, 3, 4, 5] as $i) {
        $group->addParticipant($u[$i]);
        Auth::setUser($u[$i]);
        $u[$i]->sendMessageTo($group, "Group $i");
    }

    Auth::setUser($u[1]);
    $group->participant($u[2])->update(['role' => ParticipantRole::ADMIN]);
    $group->participant($u[4])->exitConversation();
    $group->participant($u[5])->removeByAdmin($u[1]);
    $u[1]->sendMessageTo($group, 'follow-up');
    $file = $u[1]->sendMessageTo($group, 'attachment');
    $file->forceFill(['type' => 'attachment', 'body' => null])->save();
    Storage::disk('public')->put('attachments/note.txt', 'fixture');
    $file->attachment()->create([
        'file_path' => 'attachments/note.txt', 'file_name' => 'note.txt',
        'original_name' => 'note.txt', 'mime_type' => 'text/plain',
        'url' => '/storage/attachments/note.txt', 'meta' => ['fixture' => 1],
    ]);
    $group->group->forceFill(['admins_must_approve_new_members' => true])->save();
    $invite = $group->group->inviteLinks()->create([
        'panel_id' => 'test', 'token' => str_repeat('Q', 40), 'is_primary' => true,
        'created_by_id' => $u[1]->getKey(), 'created_by_type' => $u[1]->getMorphClass(),
    ]);
    $group->group->requestToJoin($u[6], $invite);

    Auth::setUser($u[6]);
    $u[6]->sendMessageTo($u[6]->sendMessageRequestTo($u[2]), 'pending');
    Auth::setUser($u[7]);
    $accepted = $u[7]->sendMessageRequestTo($u[2]);
    Auth::setUser($u[2]);
    $accepted->acceptMessageRequestFor($u[2], $u[2]);
    Auth::setUser($u[8]);
    $dismissed = $u[8]->sendMessageRequestTo($u[2]);
    Auth::setUser($u[2]);
    $failure = null;
    try {
        DB::transaction(fn () => $dismissed->dismissMessageRequestFor($u[2], $u[2]));
    } catch (QueryException $error) {
        // v0.6.0 can issue a UUID comparison against a numeric action column.
        // Keep the entire request pending and try the same action on current code.
        if (getenv('FIXTURE_MODE') !== 'v060-uuid'
            || ! in_array((string) $error->getCode(), ['22P02', '22007'], true)
            || ! str_contains($error->getSql(), 'actionable_id')
            || ! str_starts_with($error->getSql(), 'delete ')) {
            throw $error;
        }
        $failure = (string) $error->getCode();
        // The v0.6.0 deleting callback may already have set exists=false.
        // Verify the database independently from that stale instance.
        ensureFixture(DB::table(Wirechat::messageRequestModelTable())->where('sender_id', $u[8]->getKey())
            ->where('conversation_id', $dismissed->getKey())->where('status', 'pending')->exists()
            && DB::table(Wirechat::conversationModelTable())->where('id', $dismissed->getKey())->exists(),
            'Failed request rollback');
    }
    DB::table(Wirechat::settingModelTable())->insert([
        'owner_type' => $u[1]->getMorphClass(), 'owner_id' => $u[1]->getKey(), 'data' => '{"notifications":false}',
    ]);

    if (getenv('FIXTURE_MODE') === 'v060-custom') {
        customize();
    }
    if (Schema::hasTable(Wirechat::formatTableName('message_reactions'))) {
        addReaction();
    }

    $participants = DB::table(Wirechat::participantModelTable());
    $seed = [
        'people' => count($u),
        'read' => $participants->clone()->whereNotNull('conversation_read_at')->count(),
        'cleared' => $participants->clone()->whereNotNull('conversation_cleared_at')->count(),
        'deleted' => $participants->clone()->whereNotNull('conversation_deleted_at')->count(),
        'soft_deleted' => DB::table(Wirechat::messageModelTable())->whereNotNull('deleted_at')->count(),
        'requests' => DB::table(Wirechat::messageRequestModelTable())->orderBy('status')->pluck('status')->all(),
    ];
    if ($failure !== null) {
        $seed['historical_dismissal_sqlstate'] = $failure;
    }

    return ['seed' => $seed, 'logical' => logicalResults($model), 'catalog' => catalog()];
}

/** Compare user-by-conversation results without printing message contents. */
function logicalResults(string $model): array
{
    $visible = $unread = [];
    foreach ($model::orderBy('id')->get() as $user) {
        Auth::setUser($user);
        foreach ($user->conversations()->get()->sortBy('id') as $chat) {
            $key = $user->getKey().'/'.$chat->getKey();
            $visible[$key] = $chat->messages()->pluck('id')->sort()->values()->all();
            $unread[$key] = $chat->unreadMessages($user)->count();
        }
    }

    $bodies = hash_init('sha256');
    foreach (Wirechat::messageModelClass()::withoutGlobalScopes()->orderBy('id')->cursor() as $message) {
        hash_update($bodies, json_encode([$message->id, $message->body], JSON_THROW_ON_ERROR));
    }

    return [
        'users' => $model::count(), 'chat_memberships' => count($visible),
        'visible_ids_sha256' => hash('sha256', json_encode($visible, JSON_THROW_ON_ERROR)),
        'unread_sha256' => hash('sha256', json_encode($unread, JSON_THROW_ON_ERROR)),
        'total_unread' => array_sum($unread), 'decoded_bodies_sha256' => hash_final($bodies),
        'attachment_accessible' => Storage::disk('public')->get('attachments/note.txt') === 'fixture',
    ];
}

function addReaction(): array
{
    $first = Wirechat::messageModelClass()::withoutGlobalScopes()->firstOrFail();
    $reaction = Wirechat::messageReactionModelClass()::create([
        'participant_id' => $first->participant_id, 'message_id' => $first->id, 'emoji' => '❤️',
    ]);

    ensureFixture($reaction->fresh()->emoji === '❤️', 'Reaction did not round-trip');

    return catalog();
}

function smoke(string $model): array
{
    $u = actors($model);
    $group = $u[1]->createGroup('New group');
    $group->addParticipant($u[2]);
    $message = $u[1]->sendMessageTo($group, 'after migration');
    Auth::setUser($u[2]);
    $chat = $u[2]->conversations()->whereKey($group->getKey())->firstOrFail();
    $result = [
        'new_group_visible' => $chat->group->name === 'New group',
        'message_visible' => $chat->messages()->whereKey($message->getKey())->firstOrFail()->body === 'after migration',
        'unread' => $chat->unreadMessages($u[2])->count(),
        'panel' => Wirechat::getDefaultPanel()->getId(),
    ];
    if (getenv('FIXTURE_MODE') === 'v060-uuid' && DB::getDriverName() !== 'sqlite') {
        $pending = Wirechat::messageRequestModelClass()::query()->where('sender_id', $u[8]->getKey())->where('status', 'pending')->first();
        if ($pending !== null) {
            $conversation = Wirechat::conversationModelClass()::findOrFail($pending->conversation_id);
            $conversation->dismissMessageRequestFor($u[2], $u[2]);
            ensureFixture(! DB::table(Wirechat::conversationModelTable())->where('id', $conversation->getKey())->exists()
                && DB::table(Wirechat::messageRequestModelTable())->where('id', $pending->getKey())->whereNull('conversation_id')
                    ->where('status', 'dismissed')->exists(), 'Current code failed to dismiss the old pending request');
            $result['retried_dismissal'] = true;
        }
    }
    if (is_dir(resource_path('views/vendor/wirechat'))) {
        $view = app('view')->getFinder()->find('wirechat::livewire.chat.chat');
        $result['published_chat_view'] = str_starts_with($view, resource_path('views/vendor/wirechat/'));
        $result['rendered'] = str_contains(Livewire::mount('wirechat.chat', ['conversation' => $group->getKey(), 'panel' => 'test']), 'after migration');
    }

    return $result;
}

/** One checked column, one unique index and two equivalent host lookups. */
function customize(): void
{
    $messages = Wirechat::messageModelTable();
    $wrapped = DB::connection()->getQueryGrammar()->wrapTable($messages);
    DB::statement("alter table $wrapped add column host_ref text check (length(host_ref) <= 24)");
    DB::table($messages)->where('id', 1)->update(['host_ref' => 'imported']);
    Schema::table($messages, function (Blueprint $table) {
        $table->unique('host_ref', 'host_reference');
        $table->index('participant_id', 'host_authors');
    });
    Schema::table(Wirechat::participantModelTable(), fn (Blueprint $table) => $table->index(
        ['conversation_id', 'exited_at', 'id'], 'host_active'
    ));
}

/** Emulate a host with all seven historical unmarked definitions, under their original names. */
function unmarkedIndexes(): array
{
    foreach ([
        [Wirechat::groupModelTable(), ['conversation_id'], 'groups_conv_idx'],
        [Wirechat::participantModelTable(), ['participantable_id', 'participantable_type'], 'participants_morph_idx'],
        [Wirechat::messageModelTable(), ['conversation_id', 'created_at', 'id'], 'messages_conv_date_idx'],
        [Wirechat::messageModelTable(), ['reply_id'], 'messages_reply_idx'],
        [Wirechat::actionModelTable(), ['actionable_id', 'actionable_type', 'type'], 'actions_target_type_idx'],
        [Wirechat::messageModelTable(), ['participant_id'], 'messages_participant_idx'],
        [Wirechat::messageReactionModelTable(), ['participant_id'], 'reactions_participant_idx'],
    ] as [$table, $columns, $name]) {
        Schema::table($table, fn (Blueprint $t) => $t->index($columns, Wirechat::formatTableName($name)));
    }

    return catalog();
}

/** Compare every field in primary-key order, retaining only counts and hashes. */
function catalog(): array
{
    $prefix = config('wirechat.table_prefix');
    $tables = $host = [];
    $engine = DB::getDriverName();
    $sqlite = $engine === 'sqlite';
    $missing = 0;
    foreach (Schema::getTableListing(Schema::getCurrentSchemaName(), false) as $table) {
        if (! str_starts_with($table, $prefix)) {
            $host[] = $table;

            continue;
        }
        $rows = 0;
        $data = hash_init('sha256');
        $keys = hash_init('sha256');
        foreach (DB::table($table)->orderBy('id')->cursor() as $row) {
            hash_update($data, json_encode($row, JSON_THROW_ON_ERROR)."\n");
            hash_update($keys, json_encode($row->id, JSON_THROW_ON_ERROR)."\n");
            $rows++;
        }
        $indexes = Schema::getIndexes($table);
        $columns = Schema::getColumns($table);
        $references = Schema::getForeignKeys($table);
        if (! $sqlite) {
            foreach ($references as $fk) {
                ensureFixture(count($fk['columns']) === 1, 'Review new compound foreign key');
                $missing += DB::table($table, 'child')
                    ->leftJoin($fk['foreign_table'].' as parent', 'parent.'.$fk['foreign_columns'][0], '=', 'child.'.$fk['columns'][0])
                    ->whereNotNull('child.'.$fk['columns'][0])->whereNull('parent.'.$fk['foreign_columns'][0])->count();
            }
        }
        $tables[substr($table, strlen($prefix))] = [
            'rows' => $rows, 'data' => hash_final($data), 'keys' => hash_final($keys),
            'ddl' => hash('sha256', $sqlite
                ? DB::scalar("select sql from sqlite_schema where name = ? and type = 'table'", [$table])
                : json_encode([$columns, $references], JSON_THROW_ON_ERROR)),
            'columns' => count($columns), 'references' => count($references),
            'primary' => count(array_filter($indexes, fn ($index) => $index['primary'])),
            'unique' => count(array_filter($indexes, fn ($index) => $index['unique'] && ! $index['primary'])),
            'indexes' => (object) array_column(array_filter($indexes, fn ($index) => ! $index['primary']), 'columns', 'name'),
        ];
    }
    sort($host);
    ksort($tables);

    return [
        $engine => DB::connection()->getServerVersion(), 'php' => PHP_VERSION, 'laravel' => app()->version(),
        'foreign_keys' => $sqlite ? DB::scalar('pragma foreign_keys') : 1, // Checked in artisan.php before booting the command.
        'foreign_key_violations' => $sqlite ? count(DB::select('pragma foreign_key_check')) : $missing,
        'integrity' => $sqlite ? DB::scalar('pragma integrity_check') : ($missing === 0 ? 'ok' : 'orphans'),
        'prefix' => $prefix,
        'tables' => $tables, 'host_tables' => $host, 'ledger' => DB::table('migrations')->orderBy('id')->get()->all(),
        'conversation_key_type' => Wirechat::conversationModel()->getKeyType(),
        'marked' => match ($engine) {
            'sqlite' => DB::scalar("select count(*) from sqlite_schema where type='index' and sql like '%wirechat:v1:%'"),
            'pgsql' => DB::scalar("select count(*) from pg_class where relkind='i' and obj_description(oid, 'pg_class') like 'wirechat:v1:%'"),
            default => DB::scalar("select count(distinct table_name, index_name) from information_schema.statistics where table_schema=database() and index_comment like 'wirechat:v1:%'"),
        },
    ];
}
