<?php

namespace App\Services\Admin;

use App\Admin\Person;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\FileName;

/** Space, jobs and services of the installation. */
class SystemReport
{
    public const array KINDS = ['images', 'videos', 'audio', 'documents'];

    private const string CACHE = 'admin-system-report';

    /** Bytes of the files of a query on "file". */
    public const string SIZE = "coalesce(sum(json_extract(file.meta, '$.size')), 0)";

    /** Which of KINDS a row of "file" is. */
    public const string KIND = "case when file.mime_type like 'image/%' then 'images' when file.mime_type like 'video/%' then 'videos' when file.mime_type like 'audio/%' then 'audio' else 'documents' end";

    /** @return array{database: int, free: int, total: int} bytes */
    public function disk(): array
    {
        $path = (string) config('database.connections.'.config('database.default').'.database');
        $folder = storage_path();

        return [
            'database' => is_file($path) ? (int) filesize($path) + (is_file($path.'-wal') ? (int) filesize($path.'-wal') : 0) : 0,
            'free' => (int) disk_free_space($folder),
            'total' => (int) disk_total_space($folder),
        ];
    }

    public function usedPercent(): int
    {
        $disk = $this->disk();

        return $disk['total'] === 0 ? 0 : (int) round(100 - $disk['free'] * 100 / $disk['total']);
    }

    /**
     * What goes through every file and probes the socket, kept for a minute: the
     * page asks again on every click.
     *
     * @return array{byKind: array<string, array{int, int}>, byUser: list<array{name: ?string, bytes: int}>, byGroup: list<array{group: ?string, bytes: int}>, largest: list<array{name: string, bytes: int, type: string}>, reverb: ?string}
     */
    public function overview(): array
    {
        return Cache::remember(self::CACHE, 60, fn (): array => [
            'byKind' => $this->byKind(), 'byUser' => $this->byUser(), 'byGroup' => $this->byGroup(), 'largest' => $this->largest(), 'reverb' => $this->reverb(),
        ]);
    }

    public function forgetOverview(): void
    {
        Cache::forget(self::CACHE);
    }

    /** @return array<string, array{int, int}> kind => files and bytes */
    public function byKind(): array
    {
        return $this->files()->selectRaw(self::KIND.' as kind, count(*) as total, '.self::SIZE.' as bytes')->groupBy('kind')->get()
            ->mapWithKeys(static fn (object $row): array => [$row->kind => [(int) $row->total, (int) $row->bytes]])->all();
    }

    /** @return list<array{name: ?string, bytes: int}> */
    public function byUser(): array
    {
        $message = new (Wirechat::messageModelClass());
        $participant = new (Wirechat::participantModelClass());
        $rows = $this->files()->join($message->getTable().' as message', 'message.id', '=', 'file.attachable_id')
            ->join($participant->getTable().' as member', 'member.id', '=', 'message.participant_id')
            ->where('file.attachable_type', $message->getMorphClass())->where('member.participantable_type', (new User)->getMorphClass())
            ->groupBy('member.participantable_id')->selectRaw('member.participantable_id as id, '.self::SIZE.' as bytes')->orderByDesc('bytes')->limit(10)->get();
        $accounts = User::query()->whereKey($rows->pluck('id')->all())->get()->keyBy(static fn (User $user): int => (int) $user->getKey());

        return $rows->map(static fn (object $row): array => ['name' => Person::name($accounts->get((int) $row->id)), 'bytes' => (int) $row->bytes])->all();
    }

    /** @return list<array{group: ?string, bytes: int}> */
    public function byGroup(): array
    {
        $message = new (Wirechat::messageModelClass());
        $group = new (Wirechat::groupModelClass());

        return $this->files()->join($message->getTable().' as message', 'message.id', '=', 'file.attachable_id')
            ->join($group->getTable().' as grp', 'grp.conversation_id', '=', 'message.conversation_id')
            ->where('file.attachable_type', $message->getMorphClass())->groupBy('grp.id', 'grp.name')
            ->selectRaw('grp.name as name, '.self::SIZE.' as bytes')->orderByDesc('bytes')->limit(10)->get()
            ->map(static fn (object $row): array => ['group' => $row->name, 'bytes' => (int) $row->bytes])->all();
    }

    /** @return list<array{name: string, bytes: int, type: string}> */
    public function largest(): array
    {
        return $this->files()->selectRaw("file.original_name, file.mime_type, coalesce(json_extract(file.meta, '$.size'), 0) as bytes")->orderByDesc('bytes')->limit(20)->get()
            ->map(static fn (object $row): array => ['name' => FileName::clean((string) $row->original_name), 'bytes' => (int) $row->bytes, 'type' => (string) $row->mime_type])->all();
    }

    /** @return list<string> files on the disk that no record points to */
    public function orphans(): array
    {
        $known = DB::table((new (Wirechat::attachmentModelClass()))->getTable())->pluck('file_path')->flip();
        $directory = Wirechat::storage()->attachmentsDirectory();
        $orphans = [];

        foreach (Wirechat::storage()->disks() as $name) {
            $disk = Storage::disk($name);

            foreach ($disk->allFiles($directory) as $path) {
                // Resized copies sit next to the file they were made from.
                $original = preg_replace('~\.[a-z]+\.webp$~', '', $path);

                // A file of an upload still running is newer than an hour.
                if (! $known->has($path) && ! $known->has($original) && $disk->lastModified($path) < now()->subHour()->timestamp) {
                    $orphans[] = $path;
                }
            }
        }

        return array_values(array_unique($orphans));
    }

    /** @return list<string> the other way round: records whose file is not on the disk */
    public function missing(): array
    {
        return DB::table((new (Wirechat::attachmentModelClass()))->getTable())->orderBy('id')->pluck('file_path')
            ->reject(static fn (string $path): bool => Storage::disk(Wirechat::storage()->diskOf($path))->exists($path))->values()->all();
    }

    /** Messages whose file is of the kind and older than the days. */
    public function olderThan(int $days, string $kind): Builder
    {
        $message = new (Wirechat::messageModelClass());

        return $this->files()->where('file.attachable_type', $message->getMorphClass())->where('file.created_at', '<', now()->subDays($days))
            ->whereRaw('('.self::KIND.') = ?', [$kind]);
    }

    /** @return array{int, int} how many files a cleanup would delete, and their bytes */
    public function preview(int $days, string $kind): array
    {
        $row = $this->olderThan($days, $kind)->selectRaw('count(*) as total, '.self::SIZE.' as bytes')->first();

        return [(int) ($row->total ?? 0), (int) ($row->bytes ?? 0)];
    }

    /** Deletes those messages with their files. This cannot be undone. */
    public function clean(int $days, string $kind): int
    {
        $ids = $this->olderThan($days, $kind)->pluck('file.attachable_id')->all();
        $count = 0;

        foreach (Wirechat::messageModelClass()::query()->withoutGlobalScopes()->whereKey($ids)->lazyById(200) as $message) {
            $message->forceDelete();
            $count++;
        }

        $this->forgetOverview();

        return $count;
    }

    public function waitingJobs(): ?int
    {
        return rescue(static fn (): int => Queue::size(), null, false);
    }

    /** "up" or "down"; null when broadcasting does not go through Reverb. */
    private function reverb(): ?string
    {
        $reverb = config('broadcasting.connections.reverb.options');

        if (config('broadcasting.default') !== 'reverb' || ! is_array($reverb)) {
            return null;
        }

        $socket = @fsockopen((string) $reverb['host'], (int) $reverb['port'], $code, $error, 1.0);

        if ($socket === false) {
            return 'down';
        }

        fclose($socket);

        return 'up';
    }

    /** @return array<string, string|null> what runs; null when it cannot be told */
    public function services(?string $reverb): array
    {
        $seen = Cache::get('scheduler-seen');

        return [
            'queue' => (string) config('queue.default'),
            'scheduler' => $seen === null ? null : Carbon::createFromTimestamp($seen)->diffForHumans(),
            'worker' => ($worked = Cache::get('worker-seen')) === null ? null : Carbon::createFromTimestamp($worked)->diffForHumans(),
            'reverb' => $reverb,
            'mail' => (string) config('mail.default'),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
        ];
    }

    /** @return list<object> the oldest of the jobs still waiting in the database queue */
    public function pendingJobs(): array
    {
        return Schema::hasTable('jobs') ? DB::table('jobs')->orderBy('id')->limit(50)->get()->all() : [];
    }

    public function failedJobCount(): int
    {
        return Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
    }

    private function files(): Builder
    {
        return DB::table((new (Wirechat::attachmentModelClass()))->getTable().' as file');
    }
}
