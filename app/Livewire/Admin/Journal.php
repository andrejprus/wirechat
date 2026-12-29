<?php

namespace App\Livewire\Admin;

use App\Admin\Avatars;
use App\Admin\Device;
use App\Admin\Icons;
use App\Admin\Person;
use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ConfirmsPassword;
use App\Livewire\Admin\Concerns\HoldsPassword;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Livewire\Admin\Concerns\NotifiesAdmin;
use App\Models\User;
use App\Moderation\JournalEntry;
use App\Moderation\Reasons;
use App\Moderation\ViewerZone;
use App\Services\Admin\Undo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\Like;

class Journal extends Component
{
    /** @use ListsRecords<JournalEntry> */
    use AuthorizesAdministrator, ConfirmsPassword, HoldsPassword, ListsRecords;

    use NotifiesAdmin;

    public const array SUBJECTS = ['user', 'group', 'report', 'role', 'setting', 'reason', 'announcement'];

    /** The entry the viewer was asked to confirm taking back. */
    #[Locked]
    public ?int $undoing = null;

    public function askUndo(mixed $id, Undo $undo): void
    {
        $administrator = $this->administrator();
        $entry = JournalEntry::query()->findOrFail($this->recordId($id));
        abort_unless($undo->offered($administrator, $entry), 403);
        $this->undoing = (int) $entry->id;
        $this->reset('password');
        $this->resetValidation();
    }

    public function cancelUndo(): void
    {
        $this->administrator();
        $this->reset('undoing', 'password');
    }

    public function undo(Undo $undo): void
    {
        $administrator = $this->administrator();
        $entry = JournalEntry::query()->findOrFail((int) $this->undoing);

        if ($undo->needsPassword($entry)) {
            $this->confirmPassword($administrator, $this->password, 'password', 'action_undone');
        }

        $undone = $undo->run($administrator, $entry);
        $this->notifyDone(__($undone ? 'account::extras.undone' : 'account::extras.cannot_undo'), type: $undone ? ToastType::Success : ToastType::Error);
        $this->reset('undoing', 'password');
    }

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
        $text = static fn (string $label): array => ['label' => $label, 'type' => 'text'];
        $column = static fn (string $name): array => JournalEntry::query()->toBase()->whereNotNull($name)->distinct()->orderBy($name)->pluck($name)->all();
        $actions = collect($column('action'))->mapWithKeys(fn (string $action): array => [$action => JournalEntry::label($action)])->sort()->all();
        $reasons = collect($column('reason_code'))->mapWithKeys(fn (string $code): array => [$code => $this->reasonLabel($code)])->sort()->all();
        $roles = collect($column('role'))->mapWithKeys(static fn (string $role): array => [$role => $role])->all();

        return [
            'action' => $this->selectFilter(__('account::moderation.columns.action'), $actions),
            'actor' => $text(__('account::moderation.columns.actor')),
            'role' => $this->selectFilter(__('account::users.role'), $roles),
            'subject' => $this->selectFilter(__('account::moderation.columns.subject'), $this->translated('account::journal.subjects', self::SUBJECTS)),
            'subject_id' => ['label' => __('account::moderation.columns.number_of_subject'), 'type' => 'number'],
            'reason' => $this->selectFilter(__('account::moderation.columns.reason'), $reasons),
            'result' => $this->selectFilter(__('account::moderation.columns.result'), $this->translated('account::journal.results', ['success', 'refused'])),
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
        $this->whereJsonText($query, 'before', $this->filterValue('before'));
        $this->whereJsonText($query, 'after', $this->filterValue('after'));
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

    /**
     * The stored JSON writes other letters than ASCII as \uXXXX: the values are also
     * searched decoded. The raw text still finds the names of the fields.
     *
     * @param  Builder<JournalEntry>  $query
     */
    private function whereJsonText(Builder $query, string $column, string $needle): void
    {
        if ($needle === '') {
            return;
        }

        $values = JournalEntry::query()->fromRaw('json_tree('.$query->getQuery()->getGrammar()->wrap('admin_journal.'.$column).')')
            ->selectRaw('1')->where(static fn (Builder $match) => Like::orWhereContains($match, 'atom', $needle));

        $query->where(static function (Builder $match) use ($column, $needle, $values): void {
            Like::orWhereContains($match, $column, $needle);
            $match->orWhereExists($values);
        });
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

        $undo = app(Undo::class);
        $administrator = $this->administrator();
        $undone = $undo->undone($records->map(static fn (JournalEntry $entry): int => (int) $entry->id)->all());

        return $records->map(function (JournalEntry $entry) use ($zone, $actors, $refs, $undo, $administrator, $undone): array {
            $actor = $actors->get((int) $entry->actor_id);
            $refused = $entry->result !== 'success';
            $result = __('account::journal.results.'.($refused ? 'refused' : 'success'));

            $subject = $this->shows('subject') && isset(Refs::KINDS[(string) $entry->subject_type]) && $entry->subject_type !== 'reason'
                ? $refs->one($entry->subject_type, $entry->subject_id) : null;

            // A record named by its number, or gone, says the number of the subject too.
            if ($subject !== null && ! $this->shows('number_of_subject') && preg_match('/(?<!\d)'.(int) $entry->subject_id.'(?!\d)/', $subject['label'])) {
                $subject = null;
            }

            return [
                'id' => $entry->id,
                'title' => JournalEntry::label($entry->action),
                'url' => Refs::url('entry', $entry->id),
                'links' => array_values(array_filter([
                    $this->shows('actor') ? $refs->one('user', $entry->actor_id) : null,
                    $subject,
                    $this->shows('reason') && $entry->reason_code !== null && Reasons::has($entry->reason_code) ? $refs->one('reason', $entry->reason_code) : null,
                ])),
                'icon' => 'list',
                'avatar' => $this->shows('actor') ? Avatars::user($actor instanceof User ? $actor : null) : null,
                'badges' => array_filter([
                    $this->shows('result') ? ['label' => $result, 'icon' => Icons::value($refused ? 'refused' : 'success'), 'tone' => $refused ? 'danger' : 'muted'] : null,
                    isset($undone[(int) $entry->id]) ? ['label' => __('account::extras.undone'), 'icon' => Icons::value('undone'), 'tone' => 'muted'] : null,
                ]),
                'actions' => ! isset($undone[(int) $entry->id]) && $undo->offered($administrator, $entry)
                    ? [['label' => __('account::extras.undo'), 'icon' => 'reply', 'click' => 'askUndo('.(int) $entry->id.')']]
                    : [],
                'cells' => [
                    'number' => $entry->id,
                    'time' => $entry->created_at->copy()->setTimezone($zone)->isoFormat('LL LTS'),
                    'actor' => Person::actor($entry)[0],
                    'role' => $entry->role,
                    'subject' => Person::subject($entry)[0],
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
        $entry = $this->undoing === null ? null : JournalEntry::query()->find($this->undoing);

        return $this->listView([
            'before' => 'app::admin.journal-undo',
            'undoEntry' => $entry,
            'askPassword' => $entry !== null && app(Undo::class)->needsPassword($entry),
            'undoLabel' => $entry === null ? '' : JournalEntry::label($entry->action).': '.Person::subject($entry)[0],
        ]);
    }

    private function reasonLabel(string $code): string
    {
        return Reasons::has($code) ? Reasons::label($code) : $code;
    }

    /** @param array<string, mixed>|null $values */
    private function values(?array $values): string
    {
        return collect(Person::values($values))->map(fn (mixed $value, string $key): string => $key.': '.(is_scalar($value) || $value === null ? var_export($value, true) : json_encode($value, JSON_UNESCAPED_UNICODE)))->implode(', ');
    }
}
