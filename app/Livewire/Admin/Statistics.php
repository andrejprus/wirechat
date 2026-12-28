<?php

namespace App\Livewire\Admin;

use App\Admin\Approval;
use App\Admin\Chart;
use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Models\User;
use App\Moderation\Appeal;
use App\Moderation\Csv;
use App\Moderation\Reasons;
use App\Moderation\Report;
use App\Services\Admin\PeriodStatistics;
use App\Services\Admin\Settings;
use App\Services\Admin\SiteStatistics;
use App\Services\Admin\SystemReport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Number;
use Illuminate\View\View;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

class Statistics extends Component
{
    use AuthorizesAdministrator;

    #[FlatInput]
    public string $from = '';

    #[FlatInput]
    public string $to = '';

    #[FlatInput]
    public string $language = '';

    #[FlatInput]
    public string $country = '';

    public function mount(): void
    {
        $this->to = now()->toDateString();
        $this->from = now()->subDays(29)->toDateString();
    }

    public function export(PeriodStatistics $period): StreamedResponse
    {
        $this->administrator();
        [$from, $to] = $this->range();
        $days = $period->daily($from, $to, $this->language, $this->country);
        $header = [__('account::statistics.day'), ...array_map(static fn (string $name): string => __('account::statistics.figures.'.$name), array_keys((array) reset($days)))];

        return Csv::download('statistics.csv', $header, array_map(static fn (string $day, array $counts): array => [$day, ...array_values($counts)], array_keys($days), $days));
    }

    protected function ability(): string
    {
        return 'statistics.view';
    }

    public function render(SiteStatistics $statistics, PeriodStatistics $period, SystemReport $system): View
    {
        $administrator = $this->administrator();
        $tiles = [];

        foreach ($statistics->totals() as $name => $total) {
            $icon = ['users' => 'users', 'blocked' => 'ban', 'conversations' => 'chat', 'groups' => 'users', 'messages' => 'send', 'attachments' => 'file'][$name];
            $tiles[$name] = ['label' => __('account::admin.statistics.'.$name), 'value' => number_format($total, 0, '.', ' '), 'icon' => $icon,
                // What was written is never listed.
                'url' => match ($name) {
                    'users' => $this->listed($administrator, 'users'),
                    'blocked' => $this->listed($administrator, 'users', ['status' => 'blocked']),
                    'conversations' => $this->listed($administrator, 'conversations'),
                    'groups' => $this->listed($administrator, 'groups'),
                    'attachments' => $this->listed($administrator, 'files'),
                    default => null,
                }];
        }

        [$from, $to] = $this->range();
        // The period of the same length just before, to compare with.
        $length = (int) $from->diffInDays($to) + 1;
        $now = $period->figures($from, $to, $this->language, $this->country);
        $before = $period->figures($from->copy()->subDays($length), $to->copy()->subDays($length), $this->language, $this->country);
        $format = static fn (string $name, int|float $value): string => $name === 'bytes' ? (string) Number::fileSize((int) $value, 1) : (string) $value;
        $figures = [];
        $narrowed = $this->language !== '' || $this->country !== '';
        $dates = ['from' => $from->toDateString(), 'to' => $to->toDateString()];

        foreach ($now as $name => $value) {
            $figures[] = ['label' => __('account::statistics.figures.'.$name), 'value' => $format($name, $value), 'before' => $format($name, $before[$name]),
                'url' => match ($name) {
                    'new_users' => $this->listed($administrator, 'users', $dates + array_filter(['language' => $this->language, 'country' => $this->country])),
                    // These lists cannot narrow by language or country: no link rather than another number.
                    'files', 'bytes' => $narrowed ? null : $this->listed($administrator, 'files', $dates),
                    'reports' => $narrowed ? null : $this->listed($administrator, 'reports', $dates),
                    'restrictions' => $narrowed ? null : $this->listed($administrator, 'cases', $dates),
                    'appeals' => $narrowed ? null : $this->listed($administrator, 'appeals', $dates),
                    default => null,
                }];
        }

        $days = $period->daily($from, $to, $this->language, $this->country);
        $chats = $period->chats();
        $breakdowns = [
            'by_reason' => collect($period->byReason($from, $to, $this->language, $this->country))->map(fn (int $total, string $code): array => [
                'name' => Reasons::has($code) ? Reasons::label($code) : $code, 'total' => $total,
                'url' => Reasons::has($code) && $administrator->canAdminister('reasons.manage') ? Refs::url('reason', $code) : null])->values()->all(),
            'by_language' => collect($period->byProfile('locale'))->map(fn (int $total, string $code): array => [
                'name' => $code, 'total' => $total, 'url' => $this->listed($administrator, 'users', ['language' => $code])])->values()->all(),
            'by_country' => collect($period->byProfile('country_code'))->map(fn (int $total, string $code): array => [
                'name' => $code, 'total' => $total, 'url' => $this->listed($administrator, 'users', ['country' => $code])])->values()->all(),
        ];
        $charts = [];

        foreach (['new_users', 'messages', 'reports', 'restrictions', 'appeals'] as $name) {
            $charts[] = Chart::of(__('account::statistics.figures.'.$name), array_map(static fn (array $counts): int => $counts[$name], $days));
        }

        $charts[] = Chart::of(__('account::admin.statistics.conversations'), [
            __('account::statistics.private_chats') => $chats['private'],
            __('account::statistics.group_chats') => $chats['groups'],
        ], 'bar');

        foreach ($breakdowns as $title => $rows) {
            $charts[] = Chart::of(__('account::statistics.'.$title), array_column($rows, 'total', 'name'), 'bar');
        }

        return view('app::admin.statistics', [
            'attention' => $this->attention($administrator, $system),
            'tiles' => $tiles,
            'chats' => $chats,
            'chatLinks' => ['private' => $this->listed($administrator, 'conversations', ['type' => 'private']), 'groups' => $this->listed($administrator, 'conversations', ['type' => 'group'])],
            'figures' => $figures,
            'days' => array_reverse($days, true),
            'charts' => $charts,
            'breakdowns' => $breakdowns,
        ]);
    }

    /**
     * The list behind a figure, for whoever may open it.
     *
     * @param  array<string, string>  $filters
     */
    private function listed(User $administrator, string $page, array $filters = []): ?string
    {
        $ability = ['groups' => 'groups.view', 'reports' => 'reports.view', 'appeals' => 'appeals.handle'][$page] ?? 'users.view';

        return $administrator->canAdminister($ability) ? route('admin.'.$page, $filters === [] ? [] : ['f' => $filters]) : null;
    }

    /** @return list<array{label: string, count: int, icon: string, url: string}> */
    private function attention(User $administrator, SystemReport $system): array
    {
        $items = [];
        $add = static function (string $name, int $count, string $icon, string $page) use (&$items): void {
            if ($count > 0) {
                $items[] = ['label' => __('account::statistics.attention.'.$name), 'count' => $count, 'icon' => $icon, 'url' => route('admin.'.$page)];
            }
        };

        if ($administrator->canAdminister('reports.view')) {
            $add('reports', Report::query()->scopes(['unhandled'])->count(), 'flag', 'reports');
        }

        if ($administrator->canAdminister('appeals.handle')) {
            $add('appeals', Appeal::query()->whereNull('reviewed_at')->count(), 'document', 'appeals');
        }

        if ($administrator->canAdminister('users.restrict') && Schema::hasTable('admin_approvals')) {
            $add('approvals', Approval::query()->scopes(['pending'])->count(), 'check', 'approvals');
        }

        if ($administrator->canAdminister('jobs.manage')) {
            $add('jobs', count($system->failedJobs()), 'warning', 'jobs');
        }

        if ($administrator->canAdminister('storage.manage') && ($used = $system->usedPercent()) >= (int) app(Settings::class)->get('storage.warn_disk_percent', 90)) {
            $add('disk', $used, 'database', 'system');
        }

        return $items;
    }

    /** @return array{Carbon, Carbon} */
    private function range(): array
    {
        $day = static fn (string $value): ?Carbon => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $part)
            && checkdate((int) $part[2], (int) $part[3], (int) $part[1]) ? Carbon::parse($value) : null;
        $to = ($day($this->to) ?? now())->copy()->endOfDay();
        $from = ($day($this->from) ?? $to->copy()->subDays(29))->copy()->startOfDay();
        // A year at most: the table has a row for every day.
        $earliest = $to->copy()->subDays(365)->startOfDay();

        if ($from < $earliest) {
            $from = $earliest;
        } elseif ($from > $to) {
            $from = $to->copy()->startOfDay();
        }

        return [$from, $to];
    }
}
