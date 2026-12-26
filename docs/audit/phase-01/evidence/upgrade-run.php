<?php

/**
 * Audit evidence (Phase 01): upgrade from the published v0.6.0 to this checkout,
 * and rollback, on a file SQLite database. The old release seeds the data with its
 * own code. Writes metrics/upgrade.json.
 *
 *   WIRECHAT_ROOT=<checkout with vendor> php upgrade-run.php <scratch dir> <unpacked v0.6.0> [out.json]
 *
 * v0.6.0: the Composer dist of wirechat/wirechat (3d85a450ae0af010e343eac59ffe7d73badde26e).
 */

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info as GroupInfo;
use Wirechat\Wirechat\Livewire\Chat\Info;
use Wirechat\Wirechat\Livewire\Chats\Chats;

require __DIR__.'/harness-boot.php';

function boot_step(string $work, string $db): void
{
    audit_boot("$work/$db", [], ['filesystems.disks.public.root' => "$work/files", 'filesystems.disks.public.url' => '/storage'], "$work/appdb");
    // The application keeps the config file published by v0.6.0; mergeConfigFrom() is shallow.
    config()->set('wirechat', array_merge(config('wirechat'), require "$work/wirechat.php"));
}

function checksums(): array
{
    $out = [];
    foreach (DB::select("select name from sqlite_master where type = 'table' and name like 'wirechat_%' order by name") as $t) {
        $rows = DB::table($t->name)->orderBy('id')->get();
        $out[$t->name] = ['rows' => $rows->count(), 'md5' => md5($rows->toJson())];
    }

    return $out;
}

function schema_objects(): array
{
    return array_map(fn ($r) => "$r->type $r->name", DB::select("select type, name from sqlite_master where name like '%wirechat%' and name not like 'sqlite_%' order by type, name"));
}

function seed(): array
{
    $u = [];
    foreach (range(1, 8) as $i) {
        $u[$i] = audit_user("u$i");
    }
    $labels = [];

    Auth::login($u[1]);
    $private = $u[1]->createConversationWith($u[2]);
    $messages = [];
    foreach (range(1, 20) as $i) {
        $sender = $i % 2 ? $u[1] : $u[2];
        Auth::login($sender);
        $messages[$i] = $sender->sendMessageTo($private, "private $i");
    }
    Auth::login($u[1]);
    foreach (['unicode' => "Zoë ß 中文 👩‍👩‍👧 \u{202E}rtl", 'looks_encrypted' => 'wcenc:v1:not-a-real-envelope', 'html' => '<script>x</script> % _ \\', 'long' => str_repeat('long ', 600)] as $label => $body) {
        $labels[$u[1]->sendMessageTo($private, $body)->getKey()] = $label;
    }
    Wirechat::messageModelClass()::create(['conversation_id' => $private->id, 'participant_id' => $private->participant($u[1])->id, 'body' => 'a reply', 'reply_id' => $messages[2]->id]);
    $messages[4]->deleteFor($u[1]);
    $messages[5]->deleteForEveryone($u[1]);
    $messages[2]->deleteForEveryone($u[2]); // has a reply: soft delete
    $private->markAsRead($u[1]);

    $meta = $u[1]->sendMessageTo($private, 'with meta');
    DB::table(Wirechat::messageModelTable())->where('id', $meta->id)->update(['meta' => '{"custom":"x","n":1}']);
    $labels[$meta->id] = 'host_meta';
    $meta = $u[1]->sendMessageTo($private, 'with scalar meta');
    DB::table(Wirechat::messageModelTable())->where('id', $meta->id)->update(['meta' => '5']);
    $labels[$meta->id] = 'scalar_meta';

    config()->set('wirechat.encryption.enabled', true);
    foreach (['encrypted_short' => 'secret', 'encrypted_compressed' => str_repeat('secret ', 200), 'encrypted_meta_replaced' => 'secret with replaced meta'] as $label => $body) {
        $labels[$u[1]->sendMessageTo($private, $body)->getKey()] = $label;
    }
    config()->set('wirechat.encryption.enabled', false);
    // Code of the application that overwrote `meta` of an encrypted message.
    DB::table(Wirechat::messageModelTable())->where('id', array_search('encrypted_meta_replaced', $labels))->update(['meta' => '{"custom":true}']);

    $self = $u[1]->createConversationWith($u[1]);
    $u[1]->sendMessageTo($self, 'note to self');

    $deletedChat = $u[1]->createConversationWith($u[3]);
    $u[1]->sendMessageTo($deletedChat, 'before delete for me');
    $deletedChat->deleteFor($u[1]);
    $cleared = $u[1]->createConversationWith($u[4]);
    $u[1]->sendMessageTo($cleared, 'before clear');
    $cleared->clearFor($u[1]);

    $group = $u[1]->createGroup('Team Zoë', 'description');
    foreach ([2, 3, 4, 5] as $i) {
        $group->addParticipant($u[$i]);
        Auth::login($u[$i]);
        $u[$i]->sendMessageTo($group, "group from $i");
    }
    Auth::login($u[1]);
    $group->participant($u[2])->update(['role' => ParticipantRole::ADMIN]);
    $group->participant($u[4])->exitConversation();
    $group->participant($u[5])->removeByAdmin($u[1]);

    $file = $u[1]->sendMessageTo($group, 'attachment placeholder');
    DB::table(Wirechat::messageModelTable())->where('id', $file->id)->update(['type' => 'attachment', 'body' => null]);
    Storage::disk('public')->put('attachments/a.txt', 'file');
    $file->attachment()->create(['file_path' => 'attachments/a.txt', 'file_name' => 'a.txt', 'original_name' => 'a.txt', 'mime_type' => 'text/plain', 'url' => '/storage/attachments/a.txt']);

    $record = $group->group;
    $record->forceFill(['admins_must_approve_new_members' => true])->save();
    $invite = $record->inviteLinks()->make()->forceFill(['panel_id' => 'test', 'token' => Str::random(40), 'is_primary' => true, 'created_by_id' => $u[1]->id, 'created_by_type' => $u[1]->getMorphClass()]);
    $invite->save();
    $record->requestToJoin($u[6], $invite);

    Auth::login($u[6]);
    $u[6]->sendMessageTo($u[6]->sendMessageRequestTo($u[2]), 'pending request');
    $accepted = $u[7]->sendMessageRequestTo($u[2]);
    $accepted->acceptMessageRequestFor($u[2], $u[2]);
    $u[8]->sendMessageRequestTo($u[2])?->dismissMessageRequestFor($u[2], $u[2]);
    DB::table(Wirechat::settingModelTable())->insert(['owner_type' => $u[1]->getMorphClass(), 'owner_id' => $u[1]->id, 'data' => '{"notifications":false}']);

    return ['labels' => $labels, 'private' => $private->id, 'group' => $group->id];
}

/** What the models of the running release return. */
function snapshot(): array
{
    $messages = [];
    foreach (Wirechat::messageModelClass()::withoutGlobalScopes()->orderBy('id')->get() as $m) {
        try {
            $messages[$m->id] = ['body' => $m->body, 'type' => $m->type?->value, 'reply' => $m->reply_id, 'deleted' => $m->deleted_at !== null];
        } catch (Throwable $e) {
            $messages[$m->id] = ['error' => class_basename($e)];
        }
    }
    $users = [];
    foreach (User::query()->orderBy('id')->get() as $user) {
        Auth::login($user);
        $list = [];
        foreach ($user->conversations()->get()->sortBy('id') as $c) {
            $list[$c->id] = [
                'visible_messages' => $c->messages()->pluck('id')->sort()->values()->all(),
                'unread' => $c->unreadMessages($user)->count(),
            ];
        }
        $users[$user->id] = $list;
    }

    return ['messages' => $messages, 'users' => $users];
}

function attempt(array &$log, string $name, Closure $act): void
{
    try {
        $result = $act();
        $log[$name] = is_string($result) ? $result : 'ok';
    } catch (Throwable $e) {
        $log[$name] = class_basename($e).': '.substr(preg_replace('#/\S+#', '<path>', $e->getMessage()), 0, 160);
    }
}

function render(int $user, string $component, array $params, ?Closure $then = null): string
{
    $user = User::query()->findOrFail($user);
    Auth::login($user);
    $test = Livewire::actingAs($user)->test($component, $params + ['panel' => 'test']);
    $then && $then($test);
    $response = \Livewire\invade($test)->lastState->getResponse();
    if ($response->getStatusCode() >= 400) {
        throw $response->exception ?? new RuntimeException('HTTP '.$response->getStatusCode());
    }

    return 'ok';
}

function exercise(array $seed): array
{
    $log = [];
    foreach ([1, 2, 6] as $user) {
        attempt($log, "chat list of user $user", fn () => render($user, Chats::class, []));
    }
    attempt($log, 'open private chat', fn () => render(1, Chat::class, ['conversation' => $seed['private']]));
    attempt($log, 'open group chat', fn () => render(2, Chat::class, ['conversation' => $seed['group']]));
    attempt($log, 'private chat info', fn () => render(1, Info::class, ['conversation' => Wirechat::conversationModelClass()::find($seed['private'])]));
    attempt($log, 'group info', fn () => render(1, GroupInfo::class, ['conversation' => Wirechat::conversationModelClass()::find($seed['group'])]));
    attempt($log, 'send from chat', fn () => render(1, Chat::class, ['conversation' => $seed['private']], fn ($t) => $t->set('body', 'after upgrade')->call('sendMessage')));
    attempt($log, 'sent message stored', function () {
        return Wirechat::messageModelClass()::withoutGlobalScopes()->where('body', 'after upgrade')->exists() ? 'ok' : 'missing';
    });
    attempt($log, 'delete message for everyone', function () use ($seed) {
        Auth::login($user = User::find(1));
        $user->sendMessageTo(Wirechat::conversationModelClass()::find($seed['private']), 'to delete')->deleteForEveryone($user);
    });
    attempt($log, 'delete group conversation', function () use ($seed) {
        Auth::login(User::find(1));
        Wirechat::conversationModelClass()::find($seed['group'])->delete();
    });
    attempt($log, 'foreign keys after writes', fn () => DB::select('pragma foreign_key_check') === [] ? 'ok' : 'violations');

    return $log;
}

/** @return array{string, array<string, mixed>} */
function step(string $name, string $work, string $db): mixed
{
    boot_step($work, $db);
    $seed = is_file("$work/seed.json") ? json_decode(file_get_contents("$work/seed.json"), true) : null;

    switch ($name) {
        case 'seed':
            Artisan::call('vendor:publish', ['--tag' => 'wirechat-migrations']);
            audit_users_table();
            audit_migrate("$work/appdb/migrations");
            $seed = seed();
            file_put_contents("$work/seed.json", json_encode($seed));

            return ['migrations_published_by_v060' => count(glob("$work/appdb/migrations/*.php"))];
        case 'read':
            return ['snapshot' => snapshot(), 'checksums' => checksums(), 'objects' => schema_objects()];
        case 'exercise':
            return exercise($seed);
        case 'migrate':
            Artisan::call('vendor:publish', ['--tag' => 'wirechat-migrations']);
            $published = array_map('basename', glob("$work/appdb/migrations/*.php"));
            $ran = DB::table('migrations')->pluck('migration')->all();
            $output = audit_migrate("$work/appdb/migrations");

            return [
                'published_files' => count($published),
                'ran' => array_values(array_diff(DB::table('migrations')->pluck('migration')->all(), $ran)),
                'duplicate_migration_names' => count($published) - count(array_unique(array_map(fn ($f) => substr($f, 18), $published))),
                'output_has_error' => str_contains($output, 'FAIL'),
            ];
        case 'published_views':
            app('view')->prependNamespace('wirechat', getenv('AUDIT_OLD_VIEWS'));
            app('blade.compiler')->anonymousComponentPath(getenv('AUDIT_OLD_VIEWS').'/components', 'wirechat');
            Artisan::call('view:clear');
            $old = str_starts_with(app('view')->getFinder()->find('wirechat::livewire.chat.chat'), getenv('AUDIT_OLD_VIEWS'));

            return ['old_chat_view_used' => $old] + exercise($seed);
        case 'morph':
            $out = [];
            foreach (['dry_run' => ['--dry-run' => true], 'run' => []] as $label => $options) {
                $before = checksums();
                try {
                    $code = Artisan::call('wirechat:upgrade-morph-columns', $options);
                    $out[$label] = ['exit_code' => $code, 'data_unchanged' => checksums() === $before, 'last_lines' => array_slice(array_values(array_filter(array_map('trim', explode("\n", Artisan::output())))), -4)];
                } catch (Throwable $e) {
                    $out[$label] = ['error' => class_basename($e)];
                }
            }

            return $out;
        case 'add_new_data':
            Auth::login($user = User::find(1));
            $conversation = Wirechat::conversationModelClass()::find($seed['private']);
            foreach (range(1, 5) as $i) {
                $message = $user->sendMessageTo($conversation, "new data $i");
                Wirechat::messageReactionModelClass()::create(['message_id' => $message->id, 'participant_id' => $conversation->participant($user)->id, 'emoji' => '👍']);
            }

            return ['reactions' => DB::table(Wirechat::messageReactionModelTable())->count()];
        case 'rollback':
            $before = checksums();
            $objects = schema_objects();
            Artisan::call('migrate:rollback', ['--path' => "$work/appdb/migrations", '--realpath' => true, '--step' => (int) getenv('AUDIT_STEPS'), '--force' => true]);
            $after = checksums();

            return [
                'output_has_error' => str_contains(Artisan::output(), 'FAIL'),
                'objects_removed' => array_values(array_diff($objects, schema_objects())),
                'objects_added' => array_values(array_diff(schema_objects(), $objects)),
                'tables_removed_with_rows' => array_map(fn ($t) => $t['rows'], array_diff_key($before, $after)),
                'remaining_tables_unchanged' => array_intersect_key($before, $after) === $after,
                'foreign_key_violations' => count(DB::select('pragma foreign_key_check')),
            ];
    }

    throw new InvalidArgumentException($name);
}

if (($argv[1] ?? null) === '--step') {
    file_put_contents("$argv[3]/step.json", json_encode(step($argv[2], $argv[3], $argv[4]), JSON_INVALID_UTF8_SUBSTITUTE));
    exit(0);
}

[, $scratch, $old] = $argv + [null, null, null];
$old or exit("usage: upgrade-run.php <scratch dir> <unpacked v0.6.0> [out.json]\n");
$out = $argv[3] ?? dirname(__DIR__).'/metrics/upgrade.json';
$root = audit_root();
$work = "$scratch/upgrade";
exec('rm -rf '.escapeshellarg($work));
mkdir("$work/appdb/migrations", 0700, true);
mkdir("$work/files");
copy("$old/config/wirechat.php", "$work/wirechat.php");

$run = function (string $name, string $db, bool $oldCode = false, array $env = []) use ($work, $old) {
    @unlink("$work/step.json");
    $env += $oldCode ? ['AUDIT_SRC' => "$old/src"] : [];
    $p = proc_open([PHP_BINARY, __FILE__, '--step', $name, $work, $db], [1 => STDOUT, 2 => STDERR], $pipes, null, $env + getenv());
    if (proc_close($p) !== 0 || ! is_file("$work/step.json")) {
        exit("step $name failed\n");
    }
    fwrite(STDERR, "done: $name ($db)\n");

    return json_decode(file_get_contents("$work/step.json"), true);
};
$fork = function (string $from, string $to) use ($work) {
    copy("$work/$from", "$work/$to");

    return $to;
};
$compare = function (array $a, array $b) {
    $labels = json_decode(file_get_contents($GLOBALS['work'].'/seed.json'), true)['labels'];
    $changed = [];
    foreach ($a['messages'] + $b['messages'] as $id => $_) {
        if (($a['messages'][$id] ?? null) !== ($b['messages'][$id] ?? null)) {
            $changed[] = ['message' => $id, 'case' => $labels[$id] ?? null, 'v060' => substr(json_encode($a['messages'][$id] ?? null), 0, 90), 'new' => substr(json_encode($b['messages'][$id] ?? null), 0, 90)];
        }
    }

    return ['messages_compared' => count($a['messages']), 'messages_read_differently' => $changed, 'users_compared' => count($a['users']), 'users_with_different_chat_list_visibility_or_unread' => array_keys(array_filter($a['users'], fn ($list, $id) => $list !== ($b['users'][$id] ?? null), ARRAY_FILTER_USE_BOTH))];
};

touch("$work/v060.sqlite");
$results = [];
$results[] = ['check' => 'seed with v0.6.0 code'] + $run('seed', 'v060.sqlite', true);
$before = $run('read', 'v060.sqlite', true);
$results[] = ['check' => 'seeded rows', 'rows' => array_map(fn ($t) => $t['rows'], $before['checksums'])];

$results[] = ['check' => 'new code before migrating, messageReactions() off (the default)', 'actions' => $run('exercise', $fork('v060.sqlite', 'unmigrated.sqlite'), false, ['AUDIT_NO_REACTIONS' => '1'])];
$results[] = ['check' => 'new code before migrating, messageReactions() on', 'actions' => $run('exercise', $fork('v060.sqlite', 'unmigrated2.sqlite'))];

$results[] = ['check' => 'publish and migrate'] + $run('migrate', $fork('v060.sqlite', 'upgraded.sqlite'));
$after = $run('read', 'upgraded.sqlite');
$results[] = [
    'check' => 'data after upgrade',
    'old_tables_byte_identical' => array_intersect_key($after['checksums'], $before['checksums']) == $before['checksums'],
    'tables_added' => array_keys(array_diff_key($after['checksums'], $before['checksums'])),
    'objects_added' => array_values(array_diff($after['objects'], $before['objects'])),
] + $compare($before['snapshot'], $after['snapshot']);
$results[] = ['check' => 'new code after migrating', 'actions' => $run('exercise', $fork('upgraded.sqlite', 'used.sqlite'))];
$results[] = ['check' => 'views published by v0.6.0 with new code', 'actions' => $run('published_views', $fork('upgraded.sqlite', 'views.sqlite'), false, ['AUDIT_OLD_VIEWS' => "$old/resources/views"])];
$results[] = ['check' => 'wirechat:upgrade-morph-columns'] + $run('morph', $fork('upgraded.sqlite', 'morph.sqlite'));

$results[] = ['check' => 'data of the additive migrations'] + $run('add_new_data', $fork('upgraded.sqlite', 'rollback.sqlite'));
$preRollback = $run('read', 'rollback.sqlite');
$results[] = ['check' => 'rollback of 000001 and 000002'] + $run('rollback', 'rollback.sqlite', false, ['AUDIT_STEPS' => '2']);
$oldRead = $run('read', 'rollback.sqlite', true);
$results[] = ['check' => 'v0.6.0 reads the rolled back database'] + $compare($preRollback['snapshot'], $oldRead['snapshot']);
$results[] = ['check' => 'migrate again after rollback'] + $run('migrate', 'rollback.sqlite');

// 000003 exists only after the baseline commit (b93676d).
$third = 'database/migrations/2026_12_25_000003_add_wirechat_lookup_indexes.php';
$source = shell_exec('git -C '.escapeshellarg($root).' show b93676d:'.$third.' 2>/dev/null');
if ($source) {
    file_put_contents("$work/appdb/migrations/".basename($third), $source);
    $results[] = ['check' => 'migration 000003 of b93676d'] + $run('migrate', 'rollback.sqlite');
    $results[] = ['check' => 'rollback of 000003'] + $run('rollback', 'rollback.sqlite', false, ['AUDIT_STEPS' => '1']);
}
exec('rm -rf '.escapeshellarg($work));

file_put_contents($out, json_encode([
    'status' => 'VERIFIED_WITH_LIMITATIONS',
    'commit' => trim((string) shell_exec('git -C '.escapeshellarg($root).' rev-parse HEAD')),
    'from' => 'wirechat/wirechat v0.6.0 (3d85a450)',
    'results' => $results,
    'reproduce' => ['evidence/upgrade-run.php', 'evidence/harness-boot.php', 'evidence/harness-panel.php'],
    'limitations' => [
        'SQLite only, default table prefix, integer conversation keys, bigint user ids, one participant model.',
        'v0.6.0 ran on this Laravel 13, Livewire 4 and PHP 8.6 install; an upgrade from Laravel 11/12 or PHP below 8.6 was not tested.',
        'Small synthetic data set; index build time and locking on large tables were not measured.',
        'Upgrades from releases older than 0.6.0, the 0.4 participant_id stub and published assets or translations were not tested.',
        'Rollback was verified on a small data set only. A rollback of all migrations (not --step=2) with 200,000 messages did not finish within about 12 minutes; cause not isolated, --step=2 not timed at that size.',
        'Components were driven with Livewire::test, not a browser.',
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
