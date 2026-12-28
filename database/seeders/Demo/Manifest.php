<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Models\UserProfile;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;
use RuntimeException;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Presence;
use Wirechat\Wirechat\Models\PresenceException;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * An ownership row points to exactly one physical row, for one logical event.
 * Never adopt records discovered by name, by domain, or by an ID interval.
 */
final class Manifest
{
    /** Delete children first, including polymorphic relationships without foreign keys. */
    public const array KINDS = [
        'action', 'reaction', 'attachment', 'join_request', 'invite', 'message_request',
        'message', 'participant', 'group', 'conversation', 'setting', 'presence_exception', 'presence', 'profile', 'user',
    ];

    private array $pending = [];

    public readonly array $models;

    public function __construct(
        public readonly Dataset $spec,
        public readonly string $instance,
    ) {
        Dataset::ensure((bool) preg_match('/\A[a-f0-9]{32}\z/', $instance), 'Invalid dataset instance.');
        $this->models = [
            'user' => new User,
            'profile' => new UserProfile,
            'conversation' => Wirechat::conversationModel(),
            'group' => Wirechat::groupModel(),
            'participant' => Wirechat::participantModel(),
            'message' => Wirechat::messageModel(),
            'setting' => Wirechat::settingModel(),
            'presence' => new Presence,
            'presence_exception' => new PresenceException,
            'invite' => Wirechat::inviteModel(),
            'join_request' => Wirechat::joinRequestModel(),
            'message_request' => Wirechat::messageRequestModel(),
            'attachment' => Wirechat::attachmentModel(),
            'reaction' => Wirechat::messageReactionModel(),
            'action' => Wirechat::actionModel(),
        ];
    }

    public function table(string $kind): string
    {
        return $this->models[$kind]->getTable();
    }

    public function records(?string $kind = null): Builder
    {
        return DB::table('demo_records')->where('dataset', $this->spec->name)
            ->when($kind, fn ($query) => $query->where('kind', $kind));
    }

    public function ids(string $kind): Builder
    {
        return $this->records($kind)->select('record_id');
    }

    public function missing(string $kind): Builder
    {
        return $this->records($kind)->whereNotExists(
            DB::table($this->table($kind).' as target')->selectRaw('1')->whereColumn('target.id', 'demo_records.record_id')
        );
    }

    public function rows(string $kind): Builder
    {
        return DB::table($this->table($kind))->whereIn('id', $this->ids($kind));
    }

    /** Bind fixture identifiers without exposing them as model attributes to Livewire. */
    public function joined(string $kind): Builder
    {
        return DB::table('demo_records as ownership')
            ->join($this->table($kind).' as item', 'item.id', '=', 'ownership.record_id')
            ->where('ownership.dataset', $this->spec->name)
            ->where('ownership.kind', $kind);
    }

    public function files(): Builder
    {
        return DB::table('demo_files')->where('dataset', $this->spec->name);
    }

    public function checkpoints(): Builder
    {
        return DB::table('demo_checkpoints')->where('dataset', $this->spec->name);
    }

    public function file(string $fixture, string $disk, string $path, string $source, string $mime, ?int $width = null, ?int $height = null): void
    {
        $local = Storage::disk($disk)->path($path);
        Dataset::ensure(is_file($local) && ! is_link($local), "Storage failed at {$fixture}.");
        DB::table('demo_files')->insert([
            'dataset' => $this->spec->name, 'fixture' => $fixture, 'disk' => $disk, 'path' => $path,
            'source' => $source, 'sha256' => hash_file('sha256', $local), 'bytes' => filesize($local),
            'mime' => $mime, 'width' => $width, 'height' => $height,
        ]);
    }

    public function directory(): string
    {
        return 'wirechat-demo/'.$this->instance;
    }

    public function checkpoint(string $step, Closure $operation): array
    {
        $done = $this->checkpoints()->where('step', $step)->value('result');
        if ($done !== null) {
            return json_decode($done, true, flags: JSON_THROW_ON_ERROR);
        }

        $clock = Carbon::getTestNow();
        try {
            return WriteTransaction::run($this->models['user'], function () use ($step, $operation): array {
                $result = $operation() ?? [];
                $this->flush();
                DB::table('demo_checkpoints')->insert([
                    'dataset' => $this->spec->name, 'step' => $step,
                    'result' => json_encode($result, JSON_THROW_ON_ERROR),
                ]);

                return $result;
            }, attempts: 1);
        } finally {
            $this->pending = [];
            Carbon::setTestNow($clock);
        }
    }

    /** Call only for newly created rows or the known children of a newly created aggregate. */
    public function own(string $kind, string $fixture, Model $model, ?string $language = null): void
    {
        if (! $model->exists || $model->getTable() !== $this->table($kind) || $model->getKey() === null) {
            throw new LogicException("Unsaved {$kind} at {$fixture}.");
        }
        $this->pending[$kind][$model->getKey()] = [$fixture, $language];
    }

    public function refreshDigest(string $kind, Model $model): void
    {
        $row = DB::table($this->table($kind))->where('id', $model->getKey())->first();
        if (! $row || ! $this->records($kind)->where('record_id', (string) $model->getKey())->update(['digest' => self::digest($kind, $row)])) {
            throw new LogicException("Missing ownership for {$kind} #{$model->getKey()}.");
        }
    }

    /** Reading a conversation and signing in are ordinary QA operations. */
    public static function digest(string $kind, object|array $row): string
    {
        $fields = (array) $row;
        unset($fields['updated_at']);
        // Signatures follow the other columns, and rows recorded before them were signed later.
        unset($fields['uid'], $fields['signature'], $fields['signature_key'], $fields['signed_facts'], $fields['content_hash']);
        if ($kind === 'user') {
            unset($fields['remember_token']);
        } elseif ($kind === 'participant') {
            unset($fields['conversation_read_at'], $fields['last_active_at']);
        } elseif ($kind === 'presence') {
            unset($fields['last_seen_at'], $fields['online_until'], $fields['leases'], $fields['delivered_at']);
        } elseif ($kind === 'profile') {
            // Ciphertext differs at every write, so the value itself is compared.
            foreach (['bio', 'occupation', 'city', 'interests', 'birth_date', 'education', 'workplaces', 'social_links', 'marital_status'] as $column) {
                if (is_string($fields[$column] ?? null)) {
                    $fields[$column] = rescue(static fn (): string => Crypt::decryptString($fields[$column]), $fields[$column], false);
                }
            }
        }
        ksort($fields);

        return hash('sha256', json_encode($fields, JSON_THROW_ON_ERROR));
    }

    /**
     * Whether a row still is what was recorded. Accounts and memberships gained
     * columns after datasets were already stored, so a digest may predate any of
     * them. Such a column is left out only at its default; the language of the
     * last sign-in is ordinary use, whatever it holds.
     */
    public static function unchanged(string $kind, object $row, string $recorded): bool
    {
        $fields = (array) $row;
        $atDefault = static fn (string $column): ?array => empty($fields[$column]) ? [] : null;
        $optional = match ($kind) {
            'user' => [
                'last_locale' => [null],
                'blocked_at' => $atDefault('blocked_at'),
                'has_cases' => $atDefault('has_cases'),
                'is_staff' => $atDefault('is_staff'),
            ],
            'participant' => [
                'marked_unread_at' => $atDefault('marked_unread_at'),
                'archived_at' => $atDefault('archived_at'),
                'reply_dismissed_id' => $atDefault('reply_dismissed_id'),
                'unarchived_at' => $atDefault('unarchived_at'),
                'drafted_at' => $atDefault('drafted_at'),
            ],
            'group' => ['minimum_age' => $atDefault('minimum_age')],
            'profile' => [
                'birth_date' => $atDefault('birth_date'),
                'education' => $atDefault('education'),
                'workplaces' => $atDefault('workplaces'),
                'social_links' => $atDefault('social_links'),
                'marital_status' => $atDefault('marital_status'),
            ],
            default => [],
        };
        $candidates = [$fields];
        foreach ($optional as $column => $values) {
            if ($values === null || ! array_key_exists($column, $fields)) {
                continue;
            }
            foreach ($candidates as $candidate) {
                foreach ($values as $value) {
                    $candidates[] = [$column => $value] + $candidate;
                }
                unset($candidate[$column]);
                $candidates[] = $candidate;
            }
        }

        return array_any($candidates, fn (array $candidate): bool => hash_equals($recorded, self::digest($kind, $candidate)));
    }

    /** Read actual storage values (including defaults and ciphertext) once per chunk. */
    private function flush(): void
    {
        foreach ($this->pending as $kind => $fixtures) {
            foreach (array_chunk($fixtures, 300, true) as $chunk) {
                $rows = [];
                foreach (DB::table($this->table($kind))->whereIn('id', array_keys($chunk))->get() as $row) {
                    [$fixture, $language] = $chunk[$row->id];
                    $rows[] = [
                        'dataset' => $this->spec->name, 'kind' => $kind, 'fixture' => $fixture,
                        'record_id' => (string) $row->id, 'digest' => self::digest($kind, $row), 'language' => $language,
                    ];
                }
                if (count($rows) !== count($chunk)) {
                    throw new RuntimeException("A new {$kind} disappeared during its transaction.");
                }
                DB::table('demo_records')->insert($rows);
            }
        }
        $this->pending = [];
    }
}
