<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\FiltersByDate;
use App\Livewire\Admin\Concerns\PagesResults;
use App\Moderation\Csv;
use App\Moderation\JournalEntry;
use App\Moderation\Reasons;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Support\Like;

class Journal extends Component
{
    use AuthorizesAdministrator, FiltersByDate, PagesResults;

    public const array ACTIONS = ['user_blocked', 'user_unblocked', 'user_restricted', 'user_unrestricted', 'group_deleted', 'group_removed', 'group_restored', 'group_blocked', 'group_unblocked', 'appeal_decided', 'user_edited', 'user_verified', 'reset_sent', 'verification_sent', 'account_deactivate', 'account_anonymise', 'account_delete', 'account_restored', 'account_purged', 'request_answered'];

    #[FlatInput]
    public string $action = '';

    public function updatedAction(): void
    {
        $this->page = 1;
    }

    public function export(): StreamedResponse
    {
        $this->administrator();

        $columns = ['number', 'time', 'actor', 'action', 'subject', 'number_of_subject', 'reason', 'before', 'after', 'ip', 'device', 'result'];

        return Csv::download(
            'journal-'.now()->format('Y-m-d').'.csv',
            array_map(fn (string $column): string => __('account::moderation.columns.'.$column), $columns),
            $this->entries()->lazy()->map(fn (JournalEntry $entry): array => [
                $entry->id, $entry->created_at->toIso8601String(), $entry->actor_label, $this->actionLabel($entry->action),
                $entry->subject_label, $entry->subject_id, $this->reasonLabel($entry->reason_code),
                $this->values($entry->before), $this->values($entry->after), $entry->ip, $entry->device, $this->resultLabel($entry->result),
            ]),
        );
    }

    protected function ability(): string
    {
        return 'journal.view';
    }

    public function render(): View
    {
        $this->administrator();

        ['rows' => $entries, 'pager' => $pager] = $this->pageOf($this->entries());

        return view('app::admin.journal', [
            'pager' => $pager,
            'actions' => collect(self::ACTIONS)->mapWithKeys(fn (string $action): array => [$action => $this->actionLabel($action)])->all(),
            'entries' => $entries->map(fn (JournalEntry $entry): array => [
                'id' => $entry->id,
                'time' => $entry->created_at->isoFormat('LL LTS'),
                'actor' => $entry->actor_label,
                'action' => $this->actionLabel($entry->action),
                'subject' => $entry->subject_label,
                'subjectId' => $entry->subject_id,
                'reason' => $this->reasonLabel($entry->reason_code),
                'before' => $this->values($entry->before),
                'after' => $this->values($entry->after),
                'origin' => trim($entry->ip.' · '.$entry->device, ' ·'),
                'result' => $this->resultLabel($entry->result),
                'refused' => $entry->result !== 'success',
            ])->all(),
        ]);
    }

    /** @return Builder<JournalEntry> */
    private function entries(): Builder
    {
        $needle = $this->needle();

        return $this->betweenDates(JournalEntry::query())
            ->when(in_array($this->action, self::ACTIONS, true), fn (Builder $query) => $query->where('action', $this->action))
            ->when($needle !== '', fn (Builder $query) => $query->where(function (Builder $match) use ($needle): void {
                Like::orWhereContains($match, 'actor_label', $needle);
                Like::orWhereContains($match, 'subject_label', $needle);
                Like::orWhereContains($match, 'ip', $needle);
            }))
            ->latest('id');
    }

    private function resultLabel(string $result): string
    {
        return __('account::journal.results.'.($result === 'success' ? 'success' : 'refused'));
    }

    private function actionLabel(string $action): string
    {
        return JournalEntry::label($action);
    }

    private function reasonLabel(?string $code): ?string
    {
        return $code !== null && Reasons::has($code) ? Reasons::label($code) : $code;
    }

    /** @param array<string, mixed>|null $values */
    private function values(?array $values): string
    {
        return collect($values)->map(fn (mixed $value, string $key): string => $key.': '.(is_scalar($value) || $value === null ? var_export($value, true) : json_encode($value, JSON_UNESCAPED_UNICODE)))->implode(', ');
    }
}
