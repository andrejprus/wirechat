<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Wirechat\Wirechat\Enums\JoinRequestStatus;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Support\WriteTransaction;

/** Local, private evidence for one installation. Never include a password, token, body or ciphertext. */
final readonly class Reports
{
    public const array NAMES = [
        'accounts.csv', 'manifest.json', 'statistics.json', 'validation.json', 'media-manifest.json', 'execution-report.md',
    ];

    public function __construct(private Manifest $m) {}

    public function path(): string
    {
        return Storage::disk('local')->path($this->m->directory());
    }

    /** Infer the account guide from the actual roles and requests in the database. */
    public function accounts(array $statistics): array
    {
        $m = $this->m;
        $ids = $m->records('user')->pluck('fixture', 'record_id');
        $roles = $m->models['participant']->newQuery()->whereIn('id', $m->ids('participant'))
            ->whereIn('conversation_id', $m->rows('group')->select('conversation_id'))
            ->toBase()->get(['participantable_id', 'role', 'conversation_id']);
        $tasks = [];
        foreach ($m->rows('presence')->pluck('visibility', 'owner_id') as $id => $visibility) {
            $tasks[$id]["last seen / {$visibility}"] = true;
        }
        foreach ($m->rows('presence_exception')->get(['owner_id', 'allowed']) as $rule) {
            $tasks[$rule->owner_id][$rule->allowed ? 'always share with Andrey' : 'hide from Andrey'] = true;
        }
        foreach ($roles as $member) {
            $task = match ($member->role) {
                ParticipantRole::OWNER->value => 'owner',
                ParticipantRole::ADMIN->value => 'administrator',
                default => 'member',
            };
            $tasks[$member->participantable_id][$task] = true;
        }

        $groups = $m->rows('group')->pluck('conversation_id', 'id');
        $waiting = $m->rows('join_request')->where('status', JoinRequestStatus::PENDING)->pluck('joinable_id');
        $queue = array_fill_keys($groups->only($waiting->all())->all(), true);
        $visibility = json_decode($m->checkpoints()->where('step', 'visibility')->value('result') ?? '[]', true, flags: JSON_THROW_ON_ERROR);
        $restricted = array_fill_keys($groups->only($visibility['posting_restricted'] ?? [])->all(), true);
        foreach ($roles as $member) {
            if ($member->role === ParticipantRole::PARTICIPANT->value) {
                if (isset($restricted[$member->conversation_id])) {
                    $tasks[$member->participantable_id]['read-only group'] = true;
                }
            } elseif (isset($queue[$member->conversation_id])) {
                $tasks[$member->participantable_id]['review group requests'] = true;
            }
        }
        foreach ($m->rows('message_request')->where('status', MessageRequestStatus::PENDING)->get() as $request) {
            $tasks[$request->recipient_id]['incoming requests'] = true;
            $tasks[$request->sender_id]['outgoing requests'] = true;
        }
        $people = $ids->flip();
        foreach ($statistics['moderation'] as $history) {
            foreach ($history as $event => $person) {
                $tasks[$people["person/{$person}"]][$event] = true;
            }
        }
        $disabled = array_flip(array_keys($statistics['settings']));
        $directory = new Directory($m->spec);
        $rows = [];
        $profiles = $m->rows('profile')->get()->keyBy('user_id');
        $accounts = $m->rows('user')->get(['id', 'name', 'email'])->keyBy('id');
        foreach ($directory->people as $i => $details) {
            $key = "person/{$i}";
            $id = $people[$key] ?? null;
            Dataset::ensure($id && isset($accounts[$id], $profiles[$id]), "Missing identity {$key}.");
            $profile = $profiles[$id];
            $user = $accounts[$id];
            $labels = array_keys($tasks[$id] ?? []);
            $off = array_keys(array_filter(array_intersect_key($directory->settings($i)->toArray(), $disabled), fn ($on) => ! $on));
            if ($i === 1) {
                $labels[] = 'primary';
                if ($statistics['messages']['longest_private'] >= 2000) {
                    $labels[] = 'long history';
                }
                if ($m->spec->read === 72 && $m->spec->originalSize() && $m->spec->profile === 'standard') {
                    $labels[] = 'many unread';
                }
            }
            if ($i === 2) {
                $labels[] = 'maximum privacy';
            }
            if (in_array($i, [1, 5, 14], true) && isset($statistics['groups']['group/2'])) {
                $labels[] = 'technical support';
            }
            if (in_array($i, [1, 16], true) && isset($statistics['groups']['group/10'])) {
                $labels[] = $i === 1 ? 'buyer' : 'seller';
            }
            if ($i <= 2 && $m->spec->media && $m->spec->originalSize()) {
                $labels[] = 'media';
            }
            $rows[] = [
                'fixture' => $key, 'id' => $id, 'name' => $user->name,
                'username' => $profile->username, 'email' => $user->email, 'locale' => $profile->locale,
                'city' => $profile->city, 'occupation' => $profile->occupation, 'scenarios' => implode(', ', $labels),
                'disabled' => implode(', ', $off),
            ];
        }

        return $rows;
    }

    public function verify(): void
    {
        $entries = $this->m->files()->where('fixture', 'like', 'report/%')->get()->keyBy('fixture');
        $ownership = new Ownership($this->m);
        foreach (self::NAMES as $name) {
            $file = $entries->get('report/'.$name);
            Dataset::ensure($file !== null, "Missing ownership at report/{$name}.");
            $path = $ownership->path($file);
            clearstatcache(true, $path);
            Dataset::ensure(is_file($path) && hash_file('sha256', $path) === $file->sha256
                && (DIRECTORY_SEPARATOR !== '/' || (fileperms($path) & 0077) === 0),
                "Missing, changed or overly permissive file at report/{$name}.");
        }
    }

    public function write(array $stats, array $validation, array $performance, array $sources): void
    {
        $m = $this->m;
        $accounts = $this->accounts($stats);
        $manifest = [
            'spec' => $m->spec, 'instance' => $m->instance, 'primary' => $accounts[0]['email'],
            'accounts' => $accounts, 'groups' => $stats['groups'], 'records' => $stats['records'],
            'references' => 'demo_records', 'checkpoints' => $m->checkpoints()->count(),
            'visibility' => json_decode($m->checkpoints()->where('step', 'visibility')->value('result'), true, flags: JSON_THROW_ON_ERROR),
        ];
        $this->save('accounts.csv', 'text/csv', function ($stream) use ($accounts): void {
            fputcsv($stream, array_keys($accounts[0]), escape: '');
            foreach ($accounts as $row) {
                fputcsv($stream, $row, escape: '');
            }
        });
        foreach ([
            'manifest.json' => $manifest, 'statistics.json' => $stats + ['performance' => $performance],
            'validation.json' => $validation,
        ] as $name => $record) {
            $this->save($name, 'application/json', fn ($stream) => fwrite($stream, self::json($record)."\n"));
        }
        $this->save('media-manifest.json', 'application/json', function ($stream) use ($sources, $m): void {
            fwrite($stream, '{"inputs":'.self::json($sources).',"stored":[');
            $separator = '';
            $assets = $m->files()->where('fixture', 'not like', 'report/%')->where('fixture', '<>', 'access');
            foreach ($assets->orderBy('fixture')->cursor() as $file) {
                fwrite($stream, $separator.self::json($file));
                $separator = ",\n";
            }
            fwrite($stream, "]}\n");
        });
        $this->save('execution-report.md', 'text/markdown', function ($stream) use ($manifest, $stats, $performance): void {
            $spec = $manifest['spec'];
            fwrite($stream, "# Wirechat · {$spec->profile}\n\n");
            fwrite($stream, "Проверка пройдена. Опорное время {$spec->reference->toIso8601String()}. Набор \x60{$spec->name}\x60. Seed {$spec->seed}.\n\n");
            fwrite($stream, "Главный аккаунт {$manifest['primary']}. Остальные профили и сценарии перечислены в [accounts.csv](accounts.csv).\n\n");
            fwrite($stream, "| Группа | Участники | Авторы | Сообщения |\n|---|---:|---:|---:|\n");
            foreach ($stats['groups'] as $row) {
                fwrite($stream, "| {$row['name']} | {$row['active']} | {$row['writers']} | {$row['total']} |\n");
            }
            fwrite($stream, "\nЛичных переписок {$stats['conversations']['ordinary_private']}, избранных {$stats['conversations']['self']}. ");
            fwrite($stream, "Всего сообщений {$stats['messages']['total']}, ответов {$stats['messages']['replies']}, реакций {$stats['messages']['reactions']}.\n\n");
            fwrite($stream, "На генерацию и проверку ушло {$performance['seconds']} с. Пиковая память процесса {$performance['peak_bytes']} байт.\n\n");
            fwrite($stream, "Подробные измерения в [statistics.json](statistics.json), результаты проверок в [validation.json](validation.json).\n");
        });
        $this->verify();
    }

    private static function json(mixed $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /** Reports describe the original run. Preserve existing evidence on repeat runs. */
    private function save(string $name, string $mime, callable $writer): void
    {
        $m = $this->m;
        $fixture = 'report/'.$name;
        $relative = $m->directory().'/'.$name;
        $ownership = new Ownership($m);
        $path = $ownership->path((object) ['fixture' => $fixture, 'disk' => 'local', 'path' => $relative]);
        $row = $m->files()->where('fixture', $fixture)->first();
        if (is_file($path)) {
            Dataset::ensure($row && $row->path === $relative && hash_file('sha256', $path) === $row->sha256,
                "Preserving unexpected file at {$fixture}.");

            return;
        }

        WriteTransaction::run($m->models['user'], function () use ($m, $writer, $row, $name, $mime, $path, $relative, $fixture): void {
            Storage::disk('local')->makeDirectory($m->directory());
            $handle = @fopen($path, 'xb');
            Dataset::ensure((bool) $handle, "Could not safely create {$fixture}.");
            DB::afterRollBack(static fn () => Storage::disk('local')->delete($relative));
            try {
                Dataset::ensure(chmod($path, 0600), 'Could not protect local reports.');
                $writer($handle);
                Dataset::ensure(fflush($handle) && ftell($handle) > 0, "Failed writing {$fixture}.");
            } finally {
                fclose($handle);
            }
            if ($row) {
                $m->files()->where('fixture', $fixture)->delete();
            }
            $m->file($fixture, 'local', $relative, 'reports/'.$name, $mime);
        }, attempts: 1);
    }
}
