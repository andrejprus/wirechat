<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\WriteTransaction;

/** Fail closed if removing a row could remove, detach or strand somebody else's work. */
final readonly class Ownership
{
    /** Direct keys and polymorphic keys, including the ones without foreign keys. */
    private const array REFERENCES = [
        'profile' => ['user_id' => 'user'],
        'participant' => ['conversation_id' => 'conversation', 'participantable' => ['user']],
        'group' => ['conversation_id' => 'conversation'],
        'message' => ['conversation_id' => 'conversation', 'participant_id' => 'participant', 'reply_id' => 'message'],
        'reaction' => ['message_id' => 'message', 'participant_id' => 'participant'],
        'attachment' => ['attachable' => ['group', 'message', 'user']],
        'setting' => ['owner' => ['user']],
        'presence' => ['owner' => ['user']],
        'presence_exception' => ['owner' => ['user'], 'peer' => ['user']],
        'action' => ['actor' => ['participant', 'user'], 'actionable' => ['message', 'participant', 'conversation', 'group', 'user']],
        'invite' => ['inviteable' => ['group'], 'created_by' => ['user']],
        'join_request' => ['joinable' => ['group'], 'invite_id' => 'invite', 'requester' => ['user'], 'reviewed_by' => ['user']],
        'message_request' => ['conversation_id' => 'conversation', 'sender' => ['user'], 'recipient' => ['user'], 'reviewed_by' => ['user']],
    ];

    /**
     * Host tables without ownership rows whose rows only record what happened to
     * an owned record (column => kind). Those rows are removed with it.
     */
    private const array BY_PRODUCTS = [
        'group_member_adds' => ['participant_id' => 'participant'],
        'group_member_invites' => ['participant_id' => 'participant'],
        'sign_ins' => ['user_id' => 'user'],
        'sign_in_alerts' => ['user_id' => 'user'],
        'sign_in_baseline' => ['user_id' => 'user'],
        'sign_in_locks' => ['user_id' => 'user'],
        'trusted_devices' => ['user_id' => 'user'],
        'user_sessions' => ['user_id' => 'user'],
        'announcement_reads' => ['user_id' => 'user'],
        'announcement_messages' => ['user_id' => 'user'],
        'account_discovery' => ['user_id' => 'user'],
        'wirechat_contact_lists' => ['owner_id' => 'user'],
        'wirechat_statuses' => ['owner_id' => 'user'],
        'wirechat_status_choices' => ['owner_id' => 'user'],
        'wirechat_contact_list_members' => ['peer_id' => 'user'],
        'wirechat_contact_list_chats' => ['conversation_id' => 'conversation'],
        'occasion_settings' => ['user_id' => 'user'],
        'occasion_marks' => ['user_id' => 'user', 'peer_id' => 'user'],
    ];

    /**
     * Deliberate work in host tables, pointing here without a foreign key or a
     * morph type. Cases, appeals, the journal and the bin are history that is
     * meant to outlive its subject, so they are not listed.
     */
    private const array HOST_KEYS = [
        'account_requests' => ['user_id' => 'user'],
        'admin_notes' => ['user_id' => 'user'],
        'admin_saved_views' => ['user_id' => 'user'],
        'group_member_adds' => ['added_by' => 'user'],
        'group_member_limits' => ['conversation_id' => 'conversation', 'user_id' => 'user'],
        'group_settings' => ['group_id' => 'group', 'conversation_id' => 'conversation'],
        'reports' => ['reporter_id' => 'user', 'reported_user_id' => 'user', 'reported_group_id' => 'group'],
        'role_user' => ['user_id' => 'user'],
        'two_factor' => ['user_id' => 'user'],
    ];

    public function __construct(private Manifest $m) {}

    /** Compare actual persisted values using a streaming cursor, including soft-deleted messages. */
    public function checkRows(bool $allowMissing = false): array
    {
        $absent = [];
        foreach (Manifest::KINDS as $kind) {
            $count = 0;
            $query = $this->m->joined($kind)->select('item.*', 'ownership.fixture as wc_fixture', 'ownership.digest as wc_digest');
            foreach ($query->cursor() as $row) {
                $fixture = $row->wc_fixture;
                $expected = $row->wc_digest;
                unset($row->wc_fixture, $row->wc_digest);
                Dataset::ensure(Manifest::unchanged($kind, $row, $expected),
                    "Changed {$kind} #{$row->id} at {$fixture}. Preserving the dataset.");
                $count++;
            }
            $difference = $this->m->records($kind)->count() - $count;
            if ($difference !== 0) {
                if (! $allowMissing) {
                    $missing = $this->m->missing($kind)->first();
                    Dataset::ensure(false, "Missing {$kind} #{$missing->record_id} at {$missing->fixture}.");
                }
                $absent[$kind] = $difference;
            }
        }

        return $absent;
    }

    public function checkReferences(): void
    {
        $m = $this->m;
        foreach (self::REFERENCES as $source => $fields) {
            $foreign = DB::table($m->table($source))->whereNotIn('id', $m->ids($source));
            foreach ($fields as $field => $targets) {
                foreach ((array) $targets as $target) {
                    $query = clone $foreign;
                    $column = $field;
                    if (is_array($targets)) {
                        $model = $m->models[$target];
                        $query->whereIn($field.'_type', [$model->getMorphClass(), $model::class]);
                        $column .= '_id';
                    }
                    $external = $query->whereIn($column, $m->ids($target))->first(['id', $column]);
                    if ($external) {
                        $fixture = $m->records($target)->where('record_id', $external->$column)->value('fixture');
                        Dataset::ensure(false, "Unowned {$source} #{$external->id} references {$target} #{$external->$column} at {$fixture}. Preserving both.");
                    }
                }
            }
        }

        // Keys of secret chats name their owner as one text, "type:id".
        $users = $m->models['user'];
        $owners = [];

        foreach ($m->ids('user')->pluck('record_id') as $id) {
            $owners[] = $users->getMorphClass().':'.$id;
        }

        foreach (['secret_identities' => 'owner', 'secret_devices' => 'owner', 'secret_keys' => 'signer', 'secret_epochs' => 'signer'] as $name => $column) {
            $table = Wirechat::formatTableName($name);

            if ($owners !== [] && Schema::hasTable($table)) {
                $owner = DB::table($table)->whereIn($column, $owners)->value($column);
                Dataset::ensure($owner === null, "Secret chat keys in {$table} belong to {$owner}. Preserving the dataset.");
            }
        }

        // Include host extensions and optional features. Laravel morphs (e.g.
        // presence preferences) have no SQL foreign key or cascade to inspect.
        $tables = [];
        foreach (Manifest::KINDS as $kind) {
            $tables[$m->table($kind)] = $kind;
        }
        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            // Read times are a by-product of reading and go with their participant.
            // A mark asking for a reply goes with its message, a PIN and send tokens with their participant.
            if (isset($tables[$table]) || in_array($table, ['demo_datasets', 'demo_records', 'demo_files', 'demo_checkpoints', Wirechat::formatTableName('reads'), Wirechat::formatTableName('reply_marks'), Wirechat::formatTableName('chat_locks'), Wirechat::formatTableName('send_tokens')], true)) {
                continue;
            }
            $columns = Schema::getColumnListing($table);
            foreach ($columns as $type) {
                if (! str_ends_with($type, '_type')) {
                    continue;
                }
                $id = substr($type, 0, -5).'_id';
                if (! in_array($id, $columns, true)) {
                    continue;
                }
                $types = DB::table($table)->distinct()->whereNotNull($type)->pluck($type)->all();
                foreach ($m->models as $kind => $model) {
                    $names = [$model->getMorphClass(), $model::class];
                    if (! array_intersect($names, $types)) {
                        continue;
                    }
                    $ref = $this->hostRows($table)->whereIn($type, $names)
                        ->whereIn($id, $m->ids($kind))->value($id);
                    if ($ref !== null) {
                        $fixture = $m->records($kind)->where('record_id', $ref)->value('fixture');
                        Dataset::ensure(false, "Host table {$table}.{$id} references {$kind} #{$ref} at {$fixture}. Preserving the dataset.");
                    }
                }
            }
            foreach (self::HOST_KEYS[$table] ?? [] as $column => $kind) {
                $ref = $this->hostRows($table)->whereIn($column, $m->ids($kind))->value($column);
                Dataset::ensure($ref === null, "Host table {$table}.{$column} references {$kind} #{$ref}. Preserving the dataset.");
            }
            foreach (Schema::getForeignKeys($table) as $fk) {
                $target = $tables[$fk['foreign_table']] ?? null;
                if ($target && $fk['foreign_columns'] === ['id']) {
                    $ref = $this->hostRows($table)->whereIn($fk['columns'][0], $m->ids($target))->value($fk['columns'][0]);
                    Dataset::ensure($ref === null, "Host table {$table} references {$target} #{$ref}. Preserving the dataset.");
                }
            }
        }
        if (Schema::hasTable('password_reset_tokens')) {
            Dataset::ensure(! DB::table('password_reset_tokens')->whereIn('email', $m->rows('user')->select('email'))->exists(),
                'An active password reset references a demo account.');
        }
    }

    /** Rows of a host table that are not merely a by-product of an owned record. */
    private function hostRows(string $table): Builder
    {
        $query = DB::table($table);
        foreach (self::BY_PRODUCTS[$table] ?? [] as $column => $kind) {
            $query->whereNotIn($column, $this->m->ids($kind));
        }

        return $query;
    }

    public function checkSharedFiles(): void
    {
        $m = $this->m;
        $owned = $m->files()->select('path');
        foreach (['user' => 'avatar_url', 'attachment' => 'file_path'] as $kind => $column) {
            $shared = DB::table($m->table($kind))->whereNotIn('id', $m->ids($kind))->whereIn($column, $owned)->value('id');
            Dataset::ensure($shared === null, "An unowned {$kind} #{$shared} still uses an owned file.");
        }
    }

    /** Do not trust a stale, moved, linked, or unexpectedly repurposed disk path. */
    public function path(object $file): string
    {
        $fixture = $file->fixture;
        $directory = $this->m->directory().'/';
        $disk = 'local';
        if (str_starts_with($fixture, 'portrait/')) {
            $valid = preg_match('~\Aprofile-photos/[1-9][0-9]*/[a-f0-9]{40}\.(?:jpg|webp)\z~', $file->path);
        } elseif ($fixture === 'access') {
            $valid = $file->path === $directory.'login.enc';
        } elseif (str_starts_with($fixture, 'report/')) {
            $name = substr($fixture, 7);
            $valid = in_array($name, Reports::NAMES, true) && $file->path === $directory.$name;
        } else {
            $disk = str_starts_with($fixture, 'cover/') ? Wirechat::storage()->disk() : Wirechat::storage()->messageDisk();
            $prefix = trim(Wirechat::storage()->attachmentsDirectory(), '/').'/';
            if (! str_starts_with($fixture, 'cover/')) {
                $prefix .= $directory;
            }
            $valid = str_starts_with($file->path, $prefix)
                && preg_match('~\A[a-zA-Z0-9]{40}\.(?:jpg|jpeg|webp|mp3|mp4|txt|pdf)\z~', substr($file->path, strlen($prefix)));
        }

        $config = config("filesystems.disks.{$disk}");
        Dataset::ensure($valid && $file->disk === $disk && ($config['driver'] ?? null) === 'local'
            && ! str_contains($file->path, '..'), "Invalid or changed storage location at {$fixture}.");
        $path = rtrim($config['root'], '/');
        foreach (explode('/', $file->path) as $part) {
            $path .= '/'.$part;
            Dataset::ensure(! is_link($path), "Refusing a symbolic link at {$fixture}.");
        }

        return $path;
    }

    public function checkFiles(bool $allowMissing = false, bool $writingReports = false): void
    {
        foreach ($this->m->files()->cursor() as $file) {
            $path = $this->path($file);
            if (($allowMissing || ($writingReports && str_starts_with($file->fixture, 'report/'))) && ! file_exists($path)) {
                continue;
            }
            Dataset::ensure(is_file($path) && filesize($path) === $file->bytes && hash_file('sha256', $path) === $file->sha256,
                "Missing or modified file at {$file->fixture}.");
        }
    }

    public function preflight(): void
    {
        $this->checkRows(allowMissing: true);
        $online = $this->m->rows('presence')->where('online_until', '>', now())->value('owner_id');
        Dataset::ensure($online === null, "Demo user #{$online} is online. Close the active tabs before refresh or cleanup.");
        $this->checkReferences();
        $this->checkSharedFiles();
        $this->checkFiles(allowMissing: true);
    }

    /** The file ledger survives an interrupted unlink, and can be retried safely. */
    public function remove(): void
    {
        $m = $this->m;
        $dataset = fn () => DB::table('demo_datasets')->where('name', $m->spec->name)->where('instance', $m->instance);
        WriteTransaction::run($m->models['user'], function () use ($m, $dataset): void {
            $state = $dataset()->value('state');
            Dataset::ensure($state !== null, 'The dataset changed. Retry with a fresh manifest.');
            if ($state === 'deleting') {
                return;
            }
            $this->preflight();
            foreach (self::BY_PRODUCTS as $table => $keys) {
                foreach ($keys as $column => $kind) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->whereIn($column, $m->ids($kind))->delete();
                    }
                }
            }
            foreach (Manifest::KINDS as $kind) {
                $m->rows($kind)->delete();
            }
            $m->records()->delete();
            $dataset()->update(['state' => 'deleting']);
        }, attempts: 1);

        WriteTransaction::run($m->models['user'], function () use ($m, $dataset): void {
            $this->checkSharedFiles();
            foreach ($m->files()->cursor() as $file) {
                $path = $this->path($file);
                clearstatcache(true, $path);
                if (file_exists($path)) {
                    Dataset::ensure(is_file($path) && hash_file('sha256', $path) === $file->sha256
                        && Storage::disk($file->disk)->delete($file->path), "Could not safely remove {$file->fixture}. Retry cleanup.");
                }
            }
            $m->files()->delete();
            $m->checkpoints()->delete();
            Dataset::ensure($dataset()->where('state', 'deleting')->delete() === 1, 'The manifest changed during cleanup.');
        }, attempts: 1);
    }
}
