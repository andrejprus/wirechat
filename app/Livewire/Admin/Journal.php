<?php

namespace App\Livewire\Admin;

use App\Admin\Avatars;
use App\Admin\Device;
use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Models\User;
use App\Moderation\JournalEntry;
use App\Moderation\Reasons;
use App\Moderation\ViewerZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Support\Like;

class Journal extends Component
{
    /** @use ListsRecords<JournalEntry> */
    use AuthorizesAdministrator, ListsRecords;

    public const array SUBJECTS = ['user', 'group', 'report', 'role', 'setting', 'reason', 'announcement'];

    protected function ability(): string
    {
        return 'journal.view';
    }

    protected function listKey(): string
    {
        return 'journal';
    }

    protected function filterFields(): array
    {
        $select = static fn (string $label, array $options): array => ['label' => $label, 'type' => 'select', 'options' => $options];
        $text = static fn (string $label): array => ['label' => $label, 'type' => 'text'];
        $column = static fn (string $name): array => JournalEntry::query()->toBase()->whereNotNull($name)->distinct()->orderBy($name)->pluck($name)->all();
        $actions = collect($column('action'))->mapWithKeys(fn (string $action): array => [$action => JournalEntry::label($action)])->sort()->all();
        $reasons = collect($column('reason_code'))->mapWithKeys(fn (string $code): array => [$code => $this->reasonLabel($code)])->sort()->all();
        $roles = collect($column('role'))->mapWithKeys(static fn (string $role): array => [$role => $role])->all();

        return [
            'action' => $select(__('account::moderation.columns.action'), $actions),
            'actor' => $text(__('account::moderation.columns.actor')),
            'role' => $select(__('account::users.role'), $roles),
            'subject' => $select(__('account::moderation.columns.subject'), collect(self::SUBJECTS)->mapWithKeys(fn (string $type): array => [$type => __('account::journal.subjects.'.$type)])->all()),
            'subject_id' => ['label' => __('account::moderation.columns.number_of_subject'), 'type' => 'number'],
            'reason' => $select(__('account::moderation.columns.reason'), $reasons),
            'result' => $select(__('account::moderation.columns.result'), ['success' => __('account::journal.results.success'), 'refused' => __('account::journal.results.refused')]),
            'ip' => $text(__('account::moderation.columns.ip')),
            'device' => $text(__('account::moderation.columns.device')),
            'before' => $text(__('account::moderation.columns.before')),
            'after' => $text(__('account::moderation.columns.after')),
            'number' => ['label' => __('account::moderation.columns.number'), 'type' => 'number'],
            ...$this->dateFilters(),
        ];
    }

    protected function columns(): array
    {
        return collect(['number', 'time', 'actor', 'role', 'subject', 'number_of_subject', 'reason', 'before', 'after', 'ip', 'device', 'result'])
            ->mapWithKeys(fn (string $column): array => [$column => $column === 'role' ? __('account::users.role') : __('account::moderation.columns.'.$column)])->all();
    }

    /** @return Builder<JournalEntry> */
    protected function listQuery(): Builder
    {
        $needle = $this->needle();
        $like = fn (Builder $query, string $column, string $value) => $query->when($value !== '', fn (Builder $entries) => $entries->where(static fn (Builder $match) => Like::orWhereContains($match, $column, $value)));
        $same = fn (Builder $query, string $column, string $value) => $query->when($value !== '', static fn (Builder $entries) => $entries->where($column, $value));

        $query = $this->betweenFilterDates(JournalEntry::query())
            ->when($needle !== '', fn (Builder $entries) => $entries->where(function (Builder $match) use ($needle): void {
                Like::orWhereContains($match, 'actor_label', $needle);
                Like::orWhereContains($match, 'subject_label', $needle);
                Like::orWhereContains($match, 'ip', $needle);
            }));
        $like($query, 'actor_label', $this->filterValue('actor'));
        $like($query, 'ip', $this->filterValue('ip'));
        $like($query, 'device', $this->filterValue('device'));
        $like($query, 'before', $this->filterValue('before'));
        $like($query, 'after', $this->filterValue('after'));
        $same($query, 'action', $this->filterValue('action'));
        $same($query, 'role', $this->filterValue('role'));
        // Settings and reasons are not records: their entries are told apart by the action.
        if (in_array($subject = $this->filterValue('subject'), ['setting', 'reason'], true)) {
            $query->where('action', 'like', $subject.'%');
        } else {
            $same($query, 'subject_type', $subject);
        }
        $same($query, 'subject_id', $this->filterValue('subject_id'));
        $same($query, 'reason_code', $this->filterValue('reason'));
        $same($query, 'result', $this->filterValue('result'));
        $same($query, 'id', $this->filterValue('number'));

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, JournalEntry> $records */
    protected function listRows(Collection $records): array
    {
        $zone = ViewerZone::of($this->administrator());
        $actors = Avatars::accounts($records->pluck('actor_id'));

        $refs = Refs::for($this->administrator());

        $refs->prime('user', $records->pluck('actor_id'));

        foreach ($records->groupBy('subject_type') as $type => $entries) {
            if (isset(Refs::KINDS[$type]) && $type !== 'reason') {
                $refs->prime($type, $entries->pluck('subject_id'));
            }
        }

        return $records->map(function (JournalEntry $entry) use ($zone, $actors, $refs): array {
            $actor = $actors->get((int) $entry->actor_id);
            $refused = $entry->result !== 'success';
            $result = __('account::journal.results.'.($refused ? 'refused' : 'success'));

            return [
                'id' => $entry->id,
                'title' => JournalEntry::label($entry->action),
                'url' => Refs::url('entry', $entry->id),
                'links' => array_values(array_filter([
                    $refs->one('user', $entry->actor_id),
                    isset(Refs::KINDS[$entry->subject_type]) && $entry->subject_type !== 'reason' ? $refs->one($entry->subject_type, $entry->subject_id) : null,
                    $entry->reason_code !== null && Reasons::has($entry->reason_code) ? $refs->one('reason', $entry->reason_code) : null,
                ])),
                'subtitle' => $entry->actor_label,
                'avatar' => Avatars::user($actor instanceof User ? $actor : null),
                'badges' => [['label' => $result, 'icon' => $refused ? 'ban' : 'check', 'tone' => $refused ? 'danger' : 'muted']],
                'cells' => [
                    'number' => $entry->id,
                    'time' => $entry->created_at->copy()->setTimezone($zone)->isoFormat('LL LTS'),
                    'actor' => $entry->actor_label,
                    'role' => $entry->role,
                    'subject' => $entry->subject_label,
                    'number_of_subject' => $entry->subject_id,
                    'reason' => $entry->reason_code === null ? null : $this->reasonLabel($entry->reason_code),
                    'before' => $this->values($entry->before),
                    'after' => $this->values($entry->after),
                    'ip' => $entry->ip,
                    'device' => Device::describe($entry->device),
                    'result' => $result,
                ],
            ];
        })->all();
    }

    public function render(): View
    {
        $this->administrator();

        return $this->listView();
    }

    private function reasonLabel(string $code): string
    {
        return Reasons::has($code) ? Reasons::label($code) : $code;
    }

    /** @param array<string, mixed>|null $values */
    private function values(?array $values): string
    {
        return collect($values)->map(fn (mixed $value, string $key): string => $key.': '.(is_scalar($value) || $value === null ? var_export($value, true) : json_encode($value, JSON_UNESCAPED_UNICODE)))->implode(', ');
    }
}
