<?php

namespace App\Livewire\Admin;

use App\Admin\Icons;
use App\Admin\Refs;
use App\Http\Middleware\SetLocale;
use App\Jobs\DeliverAnnouncement;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ConfirmsPassword;
use App\Livewire\Admin\Concerns\HoldsPassword;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Livewire\Admin\Concerns\NotifiesAdmin;
use App\Moderation\Announcement;
use App\Moderation\AnnouncementAudience;
use App\Moderation\Journal;
use App\Moderation\ViewerZone;
use App\Services\Account\ProfileOptions;
use App\Services\Admin\AnnouncementEnd;
use App\Services\Banners;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Support\Countries;
use Wirechat\Wirechat\Support\Like;

class Announcements extends Component
{
    /** @use ListsRecords<Model> */
    use AuthorizesAdministrator, ConfirmsPassword, HoldsPassword, ListsRecords;

    use NotifiesAdmin;

    /** The announcement being written; 0 is a new one. */
    #[Locked]
    public ?int $editingId = null;

    /** @var array<mixed> */
    #[FlatInput]
    public array $form = [];

    /** @var array<mixed> language => title */
    #[FlatInput]
    public array $titles = [];

    /** @var array<mixed> language => text */
    #[FlatInput]
    public array $bodies = [];

    /** @var array<mixed> */
    #[FlatInput]
    public array $channels = [];

    #[FlatInput]
    public string $language = '';

    /** The sent announcement whose end is being changed. */
    #[Locked]
    public ?int $endingId = null;

    /** Its end in the viewer's zone, "" without one. */
    #[FlatInput]
    public string $endsAt = '';

    public function edit(mixed $id): void
    {
        $this->administrator();
        $id = $id === 0 ? 0 : $this->recordId($id);
        $one = $id === 0 ? null : Announcement::query()->scopes(['draft'])->findOrFail($id);
        $zone = ViewerZone::of($this->administrator());
        $time = static fn (?Carbon $at): string => (string) $at?->copy()->setTimezone($zone)->format('Y-m-d\\TH:i');
        $this->editingId = $id;
        $this->reset('endingId', 'endsAt');
        $this->language = (string) config('app.fallback_locale', 'en');
        $this->titles = $one->titles ?? [];
        $this->bodies = $one->bodies ?? [];
        $this->channels = $one->channels ?? ['banner'];
        $this->form = [
            'audience' => $one->audience ?? AnnouncementAudience::All->value, 'audience_value' => (string) $one?->audience_value,
            'starts' => $time($one?->starts_at), 'ends' => $time($one?->ends_at),
            'importance' => $one->importance ?? 1, 'needs_confirmation' => $one->needs_confirmation ?? false,
        ];
        $this->resetValidation();
    }

    /** Another audience takes another kind of value. */
    public function updatedForm(mixed $value, ?string $key = null): void
    {
        if ($key === 'audience') {
            $this->form['audience_value'] = '';
            $this->resetValidation('form.audience_value');
        }
    }

    public function cancel(): void
    {
        $this->administrator();
        $this->editingId = null;
    }

    public function save(Journal $journal): void
    {
        $administrator = $this->administrator();
        abort_if($this->editingId === null, 409);
        $fallback = (string) config('app.fallback_locale', 'en');
        $this->validate([
            "titles.{$fallback}" => ['required', 'string', 'max:150'],
            "bodies.{$fallback}" => ['required', 'string', 'max:4000'],
            'titles.*' => ['nullable', 'string', 'max:150'],
            'bodies.*' => ['nullable', 'string', 'max:4000'],
            'form.audience' => ['required', Rule::in(Announcement::AUDIENCES)],
            'form.audience_value' => ['nullable', 'required_unless:form.audience,all', 'string', 'max:40'],
            'channels' => ['required', 'array'],
            'channels.*' => [Rule::in(Announcement::CHANNELS)],
            'form.starts' => ['nullable', 'date'],
            'form.ends' => ['nullable', 'date'],
            'form.importance' => ['required', 'integer', 'between:1,3'],
        ]);
        $this->knownAudience((string) $this->form['audience'], trim((string) ($this->form['audience_value'] ?? '')));
        $zone = ViewerZone::of($administrator);
        $time = fn (string $field): ?Carbon => trim((string) ($this->form[$field] ?? '')) === '' ? null : Carbon::parse((string) $this->form[$field], $zone)->utc();
        $texts = static fn (array $values): array => array_filter(array_intersect_key(array_map(static fn (mixed $text): string => trim((string) $text), $values), SetLocale::LOCALES));
        $one = $this->editingId === 0 ? new Announcement(['created_by' => $administrator->getKey()]) : Announcement::query()->scopes(['draft'])->findOrFail($this->editingId);
        if ($time('ends')?->isPast()) {
            throw ValidationException::withMessages(['form.ends' => __('validation.after', ['attribute' => __('account::announcements.columns.ends'), 'date' => now($zone)->format('Y-m-d H:i')])]);
        }

        $confirm = filter_var($this->form['needs_confirmation'] ?? false, FILTER_VALIDATE_BOOL);
        $one->fill([
            'titles' => $texts($this->titles), 'bodies' => $texts($this->bodies), 'audience' => $this->form['audience'],
            'audience_value' => $this->form['audience'] === AnnouncementAudience::All->value ? null : trim((string) $this->form['audience_value']),
            // A chat message cannot ask to be confirmed: a banner or a letter can.
            'channels' => array_values(array_unique($confirm && array_intersect($this->channels, ['banner', 'mail']) === [] ? [...$this->channels, 'banner'] : $this->channels)), 'starts_at' => $time('starts'), 'ends_at' => $time('ends'),
            'importance' => (int) $this->form['importance'], 'needs_confirmation' => $confirm,
        ])->save();
        $journal->record($administrator, 'announcement_saved', $one);
        $this->editingId = null;
        $this->notifyRecorded('announcement_saved');
    }

    public function changeEnd(mixed $id, AnnouncementEnd $end): void
    {
        $zone = ViewerZone::of($this->administrator());
        $one = Announcement::query()->findOrFail($this->recordId($id));
        abort_unless($end->open($one), 409);
        $this->endingId = $one->id;
        $this->endsAt = (string) $one->ends_at?->copy()->setTimezone($zone)->format('Y-m-d\\TH:i');
        // One form at a time.
        $this->editingId = null;
        $this->resetValidation();
    }

    public function cancelEnd(): void
    {
        $this->administrator();
        $this->reset('endingId', 'endsAt');
        $this->resetValidation();
    }

    public function saveEnd(AnnouncementEnd $end): void
    {
        $administrator = $this->administrator();
        abort_if($this->endingId === null, 409);
        $one = Announcement::query()->findOrFail($this->endingId);
        $this->validate(['endsAt' => ['nullable', 'date']]);
        $this->confirmPassword($administrator, $this->password, 'password', 'announcement_saved');
        $zone = ViewerZone::of($administrator);
        $end->change($administrator, $one, trim($this->endsAt) === '' ? null : Carbon::parse($this->endsAt, $zone)->utc(), $zone, 'endsAt');
        $this->reset('endingId', 'endsAt');
        $this->notifyRecorded('announcement_saved');
    }

    private function knownAudience(string $audience, string $value): void
    {
        $known = match ($audience) {
            AnnouncementAudience::Locale->value => isset(SetLocale::LOCALES[$value]),
            AnnouncementAudience::Country->value => in_array($value, array_column(ProfileOptions::list('countries'), 'value'), true),
            AnnouncementAudience::Group->value => ctype_digit($value) && Wirechat::groupModelClass()::query()->whereKey((int) $value)->exists(),
            default => true,
        };

        if (! $known) {
            throw ValidationException::withMessages(['form.audience_value' => __('account::announcements.unknown_audience')]);
        }
    }

    /** Sending cannot be taken back, so the password is asked for. */
    public function send(mixed $id, Banners $banners, Journal $journal): void
    {
        $administrator = $this->administrator();
        $one = Announcement::query()->scopes(['draft'])->findOrFail($this->recordId($id));
        $this->keepsTheStart($one);
        $this->confirmPassword($administrator, $this->password, 'password', 'announcement_sent');
        $one->forceFill(['sent_at' => now(), 'recipients' => $one->audienceQuery()->count()])->save();
        $journal->record($administrator, 'announcement_sent', $one, null, ['recipients' => $one->recipients, 'channels' => $one->channels]);
        $banners->changed();

        if (array_intersect($one->channels, ['chat', 'mail']) !== []) {
            DeliverAnnouncement::dispatch($one, $administrator)->delay($one->starts_at?->isFuture() ? $one->starts_at : null);
        }
        $this->notifyRecorded('announcement_sent');
    }

    /**
     * A queue that works right after the response ignores a delay: a chat message or
     * a letter meant for later would go out at once. Such a start is refused there.
     */
    private function keepsTheStart(Announcement $one): void
    {
        $driver = config('queue.connections.'.config('queue.default').'.driver');

        if (in_array($driver, ['sync', 'deferred', 'background'], true)
            && $one->starts_at?->isFuture()
            && array_intersect($one->channels, ['chat', 'mail']) !== []) {
            throw ValidationException::withMessages(['password' => __('validation.prohibited', ['attribute' => __('account::announcements.columns.starts')])]);
        }
    }

    /** Ends a banner, or throws a draft away. */
    public function withdraw(mixed $id, Banners $banners, Journal $journal): void
    {
        $administrator = $this->administrator();
        $one = Announcement::query()->findOrFail($this->recordId($id));
        $journal->record($administrator, 'announcement_withdrawn', $one);

        if ($one->sent_at === null) {
            $one->delete();
        } else {
            $one->forceFill(['ends_at' => now()])->save();
        }

        $banners->changed();
        $this->notifyRecorded('announcement_withdrawn');
    }

    protected function ability(): string
    {
        return 'announcements.manage';
    }

    protected function listKey(): string
    {
        return 'announcements';
    }

    protected function filterFields(): array
    {
        return [
            'state' => $this->selectFilter(__('account::users.status'), ['draft' => __('account::announcements.draft'), 'sent' => __('account::announcements.sent')]),
            ...$this->dateFilters(),
        ];
    }

    protected function bulkActions(): array
    {
        return ['stop' => ['label' => __('account::announcements.stop'), 'icon' => 'stop', 'danger' => true]];
    }

    /** Running banners end and drafts are thrown away, each as if done alone. @param list<int|string> $ids */
    protected function bulkStop(array $ids): void
    {
        $running = Announcement::query()->whereKey($ids)->where(static fn (Builder $open) => $open->whereNull('ends_at')->orWhere('ends_at', '>', now()));

        foreach ($running->pluck('id') as $id) {
            $this->withdraw($id, app(Banners::class), app(Journal::class));
        }
    }

    protected function columns(): array
    {
        return collect(['audience', 'channels', 'starts', 'ends', 'recipients', 'read'])->mapWithKeys(static fn (string $column): array => [$column => __('account::announcements.columns.'.$column)])->all()
            + ['confirmed' => __('account::extras.confirmed')];
    }

    /** @return Builder<covariant Model> */
    protected function listQuery(): Builder
    {
        $needle = $this->needle();
        $query = Announcement::query()
            ->when($needle !== '', static fn (Builder $all) => $all->whereExists(self::titlesContaining($all, $needle)))
            ->when($this->filterValue('state') === 'draft', static fn (Builder $all) => $all->scopes(['draft']))
            ->when($this->filterValue('state') === 'sent', static fn (Builder $all) => $all->scopes(['sent']));
        $this->betweenFilterDates($query);

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /**
     * The titles are read out of the JSON: it stores other letters than ASCII as \uXXXX,
     * and the language codes it is keyed by are not titles.
     *
     * @param  Builder<covariant Model>  $outer
     * @return Builder<Announcement>
     */
    private static function titlesContaining(Builder $outer, string $needle): Builder
    {
        return Announcement::query()->fromRaw('json_each('.$outer->getQuery()->getGrammar()->wrap('announcements.titles').')')
            ->selectRaw('1')->where(static fn (Builder $match) => Like::orWhereContains($match, 'value', $needle));
    }

    /** @param Collection<int, Model> $records */
    protected function listRows(Collection $records): array
    {
        $zone = ViewerZone::of($this->administrator());
        $date = ViewerZone::dates($zone);

        $refs = Refs::for($this->administrator());

        $refs->prime('user', $records->pluck('created_by'));
        $refs->prime('group', $records->where('audience', AnnouncementAudience::Group->value)->pluck('audience_value')->map(static fn (mixed $id): int => (int) $id));

        $reads = Announcement::readNumbers(array_values($records->whereNotNull('sent_at')->modelKeys()));
        $end = app(AnnouncementEnd::class);

        return $records->map(function (Model $record) use ($date, $refs, $reads, $end): array {
            abort_unless($record instanceof Announcement, 404);
            $draft = $record->sent_at === null;
            $actions = [];

            if ($draft) {
                $actions[] = ['label' => __('account::roles.edit'), 'icon' => 'edit', 'click' => "edit({$record->id})"];
                $actions[] = ['label' => __('account::announcements.send'), 'icon' => 'send', 'click' => "send({$record->id})", 'confirm' => __('account::announcements.send').'?'];
            }

            if ($end->open($record)) {
                $actions[] = ['label' => __('account::lists.change_end'), 'icon' => 'clock', 'click' => "changeEnd({$record->id})"];
            }

            if ($draft || $record->ends_at === null || $record->ends_at->isFuture()) {
                $actions[] = ['label' => __($draft ? 'account::announcements.discard' : 'account::announcements.stop'), 'icon' => $draft ? 'trash' : 'stop', 'click' => "withdraw({$record->id})", 'danger' => true,
                    'confirm' => __($draft ? 'account::announcements.discard' : 'account::announcements.stop').'?'];
            }

            return [
                'id' => $record->id,
                'title' => $record->title(),
                'subtitle' => mb_strimwidth($record->body(), 0, 160, '…'),
                'icon' => 'megaphone',
                'url' => Refs::url('announcement', $record->id),
                'links' => array_values(array_filter([
                    $refs->one('user', $record->created_by),
                    $this->shows('audience') && $record->audience === AnnouncementAudience::Group->value ? $refs->one('group', (int) $record->audience_value) : null,
                ])),
                'badges' => array_filter([
                    $draft ? ['label' => __('account::announcements.draft'), 'icon' => Icons::value('draft'), 'tone' => 'muted'] : ['label' => __('account::announcements.sent').' '.$date($record->sent_at), 'icon' => Icons::value('sent'), 'tone' => 'accent'],
                    $record->importance === 3 ? ['label' => __('account::announcements.importances.3'), 'icon' => Icons::value('3', 'importance'), 'tone' => 'danger'] : null,
                ]),
                'cells' => [
                    'audience' => __('account::announcements.audiences.'.$record->audience).($record->audience_value === null ? '' : ': '.$record->audienceValueLabel()),
                    'channels' => implode(', ', array_map(static fn (string $channel): string => __('account::announcements.channels.'.$channel), $record->channels)),
                    'starts' => $date($record->starts_at),
                    'ends' => $date($record->ends_at),
                    'recipients' => $draft ? null : $record->recipients,
                    'read' => $draft ? null : $this->readLine($record, $reads[$record->id]),
                    'confirmed' => $draft || ! $record->needs_confirmation ? null : $reads[$record->id]['confirmations'],
                ],
                'actions' => $actions,
            ];
        })->all();
    }

    /**
     * The total, then each channel. A letter's opening cannot be seen, only its button.
     *
     * @param  array{readers: int, confirmations: int, channels: array<string, int>}  $reads
     */
    private function readLine(Announcement $one, array $reads): string
    {
        $channels = implode(', ', array_map(static fn (string $channel): string => __('account::announcements.channels.'.$channel).': '.($reads['channels'][$channel] ?? 0), $one->channels));

        return $reads['readers'].' ('.$channels.')'.(in_array('mail', $one->channels, true) ? '. '.__('account::extras.mail_opens') : '');
    }

    public function render(): View
    {
        $this->administrator();
        $ending = $this->endingId === null ? null : Announcement::query()->find($this->endingId);

        return $this->listView([
            'before' => 'app::admin.announcement-form',
            'locales' => SetLocale::LOCALES,
            // Some 250 choices, only the form for one country needs them.
            'countries' => $this->editingId !== null && ($this->form['audience'] ?? null) === AnnouncementAudience::Country->value
                ? Countries::options() : [],
            // Stopped or over meanwhile: there is no end left to change.
            'ending' => $ending === null || ! app(AnnouncementEnd::class)->open($ending) ? null
                : ['id' => $ending->id, 'title' => __('account::lists.change_end').' · '.$ending->title()],
        ]);
    }
}
