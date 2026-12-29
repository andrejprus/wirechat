<?php

namespace App\Livewire\Admin;

use App\Admin\Chart;
use App\Admin\Icons;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ConfirmsPassword;
use App\Livewire\Admin\Concerns\HoldsPassword;
use App\Livewire\Admin\Concerns\NotifiesAdmin;
use App\Models\User;
use App\Moderation\Journal;
use App\Services\Admin\Settings;
use App\Services\Admin\SystemReport;
use Illuminate\Support\Carbon;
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
    use AuthorizesAdministrator, ConfirmsPassword, HoldsPassword;
    use NotifiesAdmin;

    #[FlatInput]
    public string $days = '365';

    #[FlatInput]
    public string $kind = 'videos';

    /** @var array{int, int}|null files and bytes the chosen cleanup would delete */
    #[Locked]
    public ?array $preview = null;

    #[Locked]
    public ?int $orphanCount = null;

    /** @var list<string> the first of the files without a record */
    #[Locked]
    public array $orphanFiles = [];

    #[Locked]
    public ?int $missingCount = null;

    /** @var list<string> the first of the records without a file */
    #[Locked]
    public array $missingFiles = [];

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
        $this->notifyRecorded('storage_cleared');
    }

    public function findOrphans(SystemReport $report): void
    {
        $this->administrator('storage.manage');
        $orphans = $report->orphans();
        $this->orphanCount = count($orphans);
        $this->orphanFiles = array_slice($orphans, 0, 100);
        $missing = $report->missing();
        $this->missingCount = count($missing);
        $this->missingFiles = array_slice($missing, 0, 100);
    }

    /** A job still waiting is dropped. One a worker has taken is left to it. */
    public function dropJob(mixed $id, Journal $journal): void
    {
        $administrator = $this->administrator('jobs.manage');

        if (DB::table('jobs')->where('id', $this->recordId($id))->whereNull('reserved_at')->delete() > 0) {
            $journal->record($administrator, 'job_deleted', null, null, ['job' => (int) $id]);
            $this->notifyRecorded('job_deleted');
        }
    }

    public function deleteOrphans(SystemReport $report, Journal $journal): void
    {
        $administrator = $this->administrator('storage.manage');
        $this->confirmPassword($administrator, $this->password, 'password', 'storage_cleared');
        $orphans = $report->orphans();
        foreach (Wirechat::storage()->disks() as $disk) {
            Storage::disk($disk)->delete($orphans);
        }
        $report->forgetOverview();
        $journal->record($administrator, 'storage_cleared', null, null, ['lost_files' => count($orphans)]);
        $this->orphanCount = null;
        $this->orphanFiles = [];
        $this->notifyRecorded('storage_cleared');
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
        $overview = $report->overview();
        $kinds = collect($overview['byKind'])->mapWithKeys(static fn (array $kind, string $name): array => [__('account::users.file_kinds.'.$name) => $kind])->all();
        $written = array_map(static fn (array $kind): string => $kind[0].' · '.$size($kind[1]), $kinds);
        $bytes = array_map(static fn (array $kind): int => $kind[1], $kinds);

        return view('app::admin.system', [
            'space' => [
                __('account::system.database') => $size($disk['database']),
                __('account::system.free') => $size($disk['free']).' / '.$size($disk['total']),
                __('account::system.all_files') => $size(array_sum($bytes)),
            ] + $written,
            // The figures above are named in words, so their pictures go by the same words.
            'spaceGlyphs' => collect(['database', 'free', 'all_files'])->mapWithKeys(static fn (string $name): array => [__('account::system.'.$name) => Icons::field($name)])
                ->merge(collect(SystemReport::KINDS)->mapWithKeys(static fn (string $name): array => [__('account::users.file_kinds.'.$name) => Icons::field($name)]))->all(),
            'filesChart' => Chart::of(__('account::system.all_files'), $bytes, 'bar', $written, Icons::field('all_files')),
            'used' => $report->usedPercent(),
            // The same limit as the warning of the statistics page.
            'diskTone' => $report->usedPercent() >= (int) app(Settings::class)->get('storage.warn_disk_percent', 90) ? 'warning' : 'accent',
            'byUser' => array_map(static fn (array $row): array => [$row['name'] ?? '—', $size($row['bytes'])], $overview['byUser']),
            'byGroup' => array_map(static fn (array $row): array => [$row['group'] ?? '—', $size($row['bytes'])], $overview['byGroup']),
            'largest' => array_map(static fn (array $row): array => [$row['name'], $row['type'].' · '.$size($row['bytes'])], $overview['largest']),
            'kinds' => SystemReport::KINDS,
            'found' => $this->preview === null ? null : __('account::system.would_delete', ['count' => $this->preview[0], 'size' => $size($this->preview[1])]),
            'services' => $report->services($overview['reverb']),
            'waiting' => $report->waitingJobs(),
            'canJobs' => $canJobs,
            'pending' => $canJobs ? array_map(static fn (object $job): array => [
                'id' => $job->id,
                'queue' => $job->queue,
                'class' => class_basename((string) (json_decode($job->payload, true)['displayName'] ?? '')),
                'attempts' => $job->attempts,
                'created' => Carbon::createFromTimestamp($job->created_at)->diffForHumans(),
            ], $report->pendingJobs()) : [],
            'canStorage' => $canStorage,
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
