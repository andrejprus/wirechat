<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ConfirmsPassword;
use App\Models\User;
use App\Moderation\Journal;
use App\Services\Admin\SystemReport;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/** Space taken, cleanup, failed jobs and the services. */
class System extends Component
{
    use AuthorizesAdministrator, ConfirmsPassword;

    #[FlatInput]
    public string $days = '365';

    #[FlatInput]
    public string $kind = 'videos';

    #[FlatInput]
    public string $password = '';

    /** @var array{int, int}|null files and bytes the chosen cleanup would delete */
    #[Locked]
    public ?array $preview = null;

    #[Locked]
    public ?int $orphanCount = null;

    #[Locked]
    public string $notice = '';

    public function dehydrate(): void
    {
        $this->password = '';
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['days', 'kind'], true)) {
            $this->preview = null;
        }
    }

    public function look(SystemReport $report): void
    {
        $this->administrator('storage.manage');
        $this->chosen();
        $this->preview = $report->preview((int) $this->days, $this->kind);
    }

    public function clean(SystemReport $report, Journal $journal): void
    {
        $administrator = $this->administrator('storage.manage');
        $this->chosen();
        // Only what was previewed is deleted.
        abort_if($this->preview === null, 409);
        $this->confirmPassword($administrator, $this->password, 'password', 'storage_cleared');
        $count = $report->clean((int) $this->days, $this->kind);
        $journal->record($administrator, 'storage_cleared', null, null, ['kind' => $this->kind, 'older_than_days' => (int) $this->days, 'files' => $count]);
        $this->preview = null;
        $this->notice = 'cleaned';
    }

    public function findOrphans(SystemReport $report): void
    {
        $this->administrator('storage.manage');
        $this->orphanCount = count($report->orphans());
    }

    public function deleteOrphans(SystemReport $report, Journal $journal): void
    {
        $administrator = $this->administrator('storage.manage');
        $this->confirmPassword($administrator, $this->password, 'password', 'storage_cleared');
        $orphans = $report->orphans();
        Storage::disk(Wirechat::storage()->disk())->delete($orphans);
        $journal->record($administrator, 'storage_cleared', null, null, ['lost_files' => count($orphans)]);
        $this->orphanCount = null;
        $this->notice = 'cleaned';
    }

    public function retry(mixed $id, Journal $journal): void
    {
        $administrator = $this->administrator('jobs.manage');
        $job = DB::table('failed_jobs')->where('id', $this->recordId($id))->first();
        abort_if($job === null, 404);
        Artisan::call('queue:retry', ['id' => [$job->uuid]]);
        $journal->record($administrator, 'job_retried', null, null, ['job' => $job->id]);
    }

    public function forget(mixed $id, Journal $journal): void
    {
        $administrator = $this->administrator('jobs.manage');
        $job = DB::table('failed_jobs')->where('id', $this->recordId($id))->first();
        abort_if($job === null, 404);
        DB::table('failed_jobs')->where('id', $job->id)->delete();
        $journal->record($administrator, 'job_deleted', null, null, ['job' => $job->id]);
    }

    /** Either right opens the page; each part asks for its own. */
    protected function ability(): string
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->canAdminister('storage.manage') ? 'jobs.manage' : 'storage.manage';
    }

    public function render(SystemReport $report): View
    {
        $administrator = $this->administrator();
        $size = static fn (int $bytes): string => Number::fileSize($bytes, 1);
        $disk = $report->disk();
        $canJobs = $administrator->canAdminister('jobs.manage');
        $canStorage = $administrator->canAdminister('storage.manage');

        return view('app::admin.system', [
            'space' => [
                __('account::system.database') => $size($disk['database']),
                __('account::system.free') => $size($disk['free']).' / '.$size($disk['total']),
            ] + collect($report->byKind())->mapWithKeys(static fn (array $kind, string $name): array => [__('account::users.file_kinds.'.$name) => $kind[0].' · '.$size($kind[1])])->all(),
            'used' => $report->usedPercent(),
            'byUser' => array_map(static fn (array $row): array => [$row['user']->name ?? '—', $size($row['bytes'])], $report->byUser()),
            'byGroup' => array_map(static fn (array $row): array => [$row['group'] ?? '—', $size($row['bytes'])], $report->byGroup()),
            'largest' => array_map(static fn (array $row): array => [$row['name'], $row['type'].' · '.$size($row['bytes'])], $report->largest()),
            'kinds' => SystemReport::KINDS,
            'found' => $this->preview === null ? null : __('account::system.would_delete', ['count' => $this->preview[0], 'size' => $size($this->preview[1])]),
            'services' => $report->services(),
            'waiting' => $report->waitingJobs(),
            'canJobs' => $canJobs,
            'canStorage' => $canStorage,
            'jobs' => $canJobs ? array_map(static fn (object $job): array => [
                'id' => $job->id,
                'queue' => $job->queue,
                'class' => class_basename((string) (json_decode($job->payload, true)['displayName'] ?? '')),
                'attempts' => json_decode($job->payload, true)['attempts'] ?? null,
                'failed' => $job->failed_at,
                // The first line only: the rest can quote data.
                'error' => mb_substr((string) strtok((string) $job->exception, "\n"), 0, 200),
            ], $report->failedJobs()) : [],
        ]);
    }

    private function chosen(): void
    {
        $this->validate([
            'days' => ['required', 'integer', 'min:1', 'max:36500'],
            'kind' => ['required', Rule::in(SystemReport::KINDS)],
        ]);
    }
}
