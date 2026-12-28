<?php

namespace App\Livewire\Admin;

use App\Admin\FailedJob;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Moderation\Journal;
use App\Moderation\ViewerZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Support\Like;

/** The failed jobs, to retry or delete. */
class Jobs extends Component
{
    /** @use ListsRecords<FailedJob> */
    use AuthorizesAdministrator, ListsRecords;

    public function retry(mixed $id, Journal $journal): void
    {
        $administrator = $this->administrator();
        $job = FailedJob::query()->findOrFail($this->recordId($id));
        Artisan::call('queue:retry', ['id' => [$job->uuid]]);
        $journal->record($administrator, 'job_retried', null, null, ['job' => $job->id]);
    }

    public function forget(mixed $id, Journal $journal): void
    {
        $administrator = $this->administrator();
        $job = FailedJob::query()->findOrFail($this->recordId($id));
        $job->delete();
        $journal->record($administrator, 'job_deleted', null, null, ['job' => $job->id]);
    }

    protected function ability(): string
    {
        return 'jobs.manage';
    }

    protected function listKey(): string
    {
        return 'jobs';
    }

    protected function filterFields(): array
    {
        $queues = Schema::hasTable('failed_jobs') ? FailedJob::query()->toBase()->distinct()->pluck('queue', 'queue')->all() : [];

        return ['queue' => ['label' => __('account::system.service.queue'), 'type' => 'select', 'options' => $queues], ...$this->dateFilters()];
    }

    protected function columns(): array
    {
        return ['number' => __('account::moderation.columns.number'), 'queue' => __('account::system.service.queue'),
            'created' => __('account::records.fields.created'), 'failed' => __('account::moderation.columns.time'),
            'attempts' => __('account::system.attempts'), 'error' => __('account::extras.error')];
    }

    protected function bulkActions(): array
    {
        return [
            'retry' => ['label' => __('account::system.retry'), 'icon' => 'reset'],
            'forget' => ['label' => __('account::system.delete'), 'icon' => 'trash', 'danger' => true],
        ];
    }

    /** @param list<int|string> $ids */
    protected function bulkRetry(array $ids): void
    {
        foreach (FailedJob::query()->whereKey($ids)->pluck('id') as $id) {
            $this->retry($id, app(Journal::class));
        }
    }

    /** @param list<int|string> $ids */
    protected function bulkForget(array $ids): void
    {
        foreach (FailedJob::query()->whereKey($ids)->pluck('id') as $id) {
            $this->forget($id, app(Journal::class));
        }
    }

    /** @return Builder<FailedJob> */
    protected function listQuery(): Builder
    {
        $needle = $this->needle();
        $query = $this->betweenFilterDates(FailedJob::query(), 'failed_at')
            ->when($this->filterValue('queue') !== '', fn (Builder $all) => $all->where('queue', $this->filterValue('queue')))
            ->when($needle !== '', static fn (Builder $all) => $all->where(static function (Builder $match) use ($needle): void {
                Like::orWhereContains($match, 'payload->displayName', $needle);
                Like::orWhereContains($match, 'queue', $needle);
            }));

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, FailedJob> $records */
    protected function listRows(Collection $records): array
    {
        $zone = ViewerZone::of($this->administrator());

        return $records->map(static function (FailedJob $job) use ($zone): array {
            $payload = (array) json_decode($job->payload, true);

            return [
                'id' => $job->id,
                'title' => class_basename((string) ($payload['displayName'] ?? '')),
                'icon' => 'warning',
                'badges' => [],
                'cells' => [
                    'number' => $job->id,
                    'queue' => $job->queue,
                    'created' => isset($payload['createdAt']) ? Carbon::createFromTimestamp((int) $payload['createdAt'])->setTimezone($zone)->isoFormat('LLL') : null,
                    'failed' => Carbon::parse($job->failed_at, 'UTC')->setTimezone($zone)->isoFormat('LLL'),
                    'attempts' => $payload['attempts'] ?? null,
                    // The first line only: the rest can quote data.
                    'error' => mb_substr((string) strtok($job->exception, "\n"), 0, 200),
                ],
                'actions' => [
                    ['label' => __('account::system.retry'), 'icon' => 'reset', 'click' => "retry({$job->id})"],
                    ['label' => __('account::system.delete'), 'icon' => 'trash', 'click' => "forget({$job->id})", 'danger' => true, 'confirm' => __('account::system.delete').'?'],
                ],
            ];
        })->all();
    }

    public function render(): View
    {
        $this->administrator();

        return $this->listView();
    }
}
