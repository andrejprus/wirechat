<?php

namespace App\Livewire\Admin;

use App\Admin\Icons;
use App\Admin\Refs;
use App\Http\Middleware\SetLocale;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Livewire\Admin\Concerns\NotifiesAdmin;
use App\Moderation\Journal;
use App\Moderation\ReasonEntry;
use App\Moderation\Reasons as Catalogue;
use App\Moderation\Restriction;
use App\Moderation\RestrictionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/** The catalogue of reasons. It is not a table, so the list reads the codes itself. */
class Reasons extends Component
{
    /** @use ListsRecords<ReasonEntry> */
    use AuthorizesAdministrator, ListsRecords;

    use NotifiesAdmin;

    /** In the order the form offers them. */
    private const array TYPES = [RestrictionType::Warning->value, RestrictionType::Temporary->value, RestrictionType::Partial->value, RestrictionType::ReadOnly->value, RestrictionType::Permanent->value];

    /** The code being edited; '' is a new reason. */
    #[Locked]
    public ?string $editing = null;

    /** @var array<mixed> */
    #[FlatInput]
    public array $form = [];

    /** @var array<mixed> */
    #[FlatInput]
    public array $names = [];

    /** @var array<mixed> */
    #[FlatInput]
    public array $texts = [];

    #[FlatInput]
    public string $language = 'en';

    public function edit(mixed $code): void
    {
        $this->administrator();
        abort_unless($code === '' || (is_string($code) && Catalogue::has($code)), 404);
        $setting = $code === '' ? null : Catalogue::setting($code);
        $this->editing = $code;
        // The form opens with what is in force, the built-in names and length included.
        $this->names = ($setting['names'] ?? []) + ($code === '' || ($setting['custom'] ?? false) ? [] : $this->builtInNames($code));
        $this->texts = $setting['texts'] ?? [];
        $this->form = [
            'slug' => '',
            'category' => $code === '' ? ($this->filterValue('category') ?: 'spam') : explode('.', $code, 2)[0],
            'keywords' => (string) ($setting['keywords'] ?? ''),
            'severity' => (string) ($code === '' ? 1 : Catalogue::severity($code)),
            'type' => (string) ($setting['type'] ?? ''),
            'days' => (string) ($setting['days'] ?? ($code === '' || ($setting['type'] ?? null) !== null ? null : Catalogue::suggestedDays($code))),
            'comment_required' => $code !== '' && Catalogue::commentRequired($code),
            'appealable' => $code === '' || Catalogue::appealable($code),
            'enabled' => $setting['enabled'] ?? true,
            'position' => (string) ($setting['position'] ?? 0),
        ];
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->administrator();
        $this->editing = null;
    }

    /** @return array<string, string> what a built-in reason is called where nobody renamed it */
    protected function builtInNames(string $code): array
    {
        return collect(SetLocale::LOCALES)->map(static fn (string $label, string $locale): string => (string) __('account::reasons.items.'.$code, locale: $locale))->all();
    }

    public function save(Journal $journal): void
    {
        $administrator = $this->administrator();
        abort_if($this->editing === null, 409);
        $new = $this->editing === '';
        $fallback = (string) config('app.fallback_locale', 'en');
        // An added reason has no translation to fall back on: without a name it would be called by its code.
        $custom = $new || (Catalogue::setting((string) $this->editing)['custom'] ?? false);
        $this->validate([
            'form.slug' => $new ? ['required', 'regex:/^[a-z][a-z0-9_]{1,40}$/'] : ['nullable'],
            'form.category' => ['required', Rule::in(Catalogue::categories())],
            'names.'.$fallback => $custom ? ['required', 'string', 'max:100'] : ['nullable', 'string', 'max:100'],
            'names.*' => ['nullable', 'string', 'max:100'],
            'texts.*' => ['nullable', 'string', 'max:1000'],
            'form.keywords' => ['nullable', 'string', 'max:500'],
            'form.severity' => ['required', 'integer', 'between:1,3'],
            'form.type' => ['nullable', Rule::in(self::TYPES)],
            'form.days' => ['nullable', 'integer', 'between:1,3650'],
            'form.position' => ['required', 'integer', 'between:-999,999'],
        ], [], ['names.'.$fallback => __('account::reasons_admin.name').' ('.(SetLocale::LOCALES[$fallback] ?? $fallback).')'] + $this->validationAttributes());
        $code = $new ? $this->form['category'].'.'.$this->form['slug'] : (string) $this->editing;

        if ($new && Catalogue::has($code)) {
            $this->addError('form.slug', __('account::reasons_admin.taken'));

            return;
        }

        $on = fn (string $field): bool => filter_var($this->form[$field] ?? false, FILTER_VALIDATE_BOOL);
        $clean = static fn (array $values): ?string => ($kept = array_filter(array_intersect_key(array_map(static fn (mixed $value): string => trim((string) $value), $values), SetLocale::LOCALES)))
            ? json_encode($kept, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : null;
        // A built-in name left as it is stays built in: only a changed one is stored.
        $builtIn = $custom ? [] : $this->builtInNames($code);
        $renamed = array_filter($this->names, static fn (mixed $name, mixed $locale): bool => trim((string) $name) !== ($builtIn[$locale] ?? null), ARRAY_FILTER_USE_BOTH);
        $row = [
            'names' => $clean($renamed),
            'texts' => $clean($this->texts),
            'keywords' => trim((string) $this->form['keywords']) ?: null,
            'severity' => (int) $this->form['severity'],
            'type' => $this->form['type'] ?: null,
            'days' => $this->form['days'] === '' ? null : (int) $this->form['days'],
            'comment_required' => $on('comment_required'),
            // "Other" must always be there to choose.
            'enabled' => $code === Catalogue::OTHER || $on('enabled'),
            'appealable' => $on('appealable'),
            'position' => (int) $this->form['position'],
            'custom' => $new || (Catalogue::setting($code)['custom'] ?? false),
        ];

        DB::transaction(function () use ($journal, $administrator, $code, $row): void {
            DB::table('reason_settings')->updateOrInsert(['code' => $code], $row);
            Catalogue::forget();
            $journal->record($administrator, 'reason_saved', null, null, ['code' => $code, 'enabled' => $row['enabled']]);
        });
        $this->editing = null;
        $this->notifyRecorded('reason_saved');
    }

    /** Back to the built-in values; an added reason that was never used goes. */
    public function restore(mixed $code, Journal $journal): void
    {
        $administrator = $this->administrator();
        abort_unless(is_string($code) && Catalogue::has($code), 404);
        $custom = Catalogue::setting($code)['custom'] ?? false;
        // Past cases show the name, so a used reason is only switched off.
        $used = $custom && (Restriction::query()->where('reason_code', $code)->exists() || DB::table('reports')->where('reason_code', $code)->exists()
            || DB::table('admin_journal')->where('reason_code', $code)->exists());

        DB::transaction(function () use ($journal, $administrator, $code, $used): void {
            if ($used) {
                DB::table('reason_settings')->where('code', $code)->update(['enabled' => false]);
            } else {
                DB::table('reason_settings')->where('code', $code)->delete();
            }

            Catalogue::forget();
            $journal->record($administrator, 'reason_reset', null, null, ['code' => $code]);
        });
        $this->editing = null;
        $this->notifyRecorded('reason_reset');
    }

    protected function ability(): string
    {
        return 'reasons.manage';
    }

    protected function listKey(): string
    {
        return 'reasons';
    }

    protected function sorts(): array
    {
        return ['position' => __('account::reasons_admin.position'), 'name' => __('account::reasons_admin.name'), 'uses' => __('account::extras.uses')];
    }

    protected function filterFields(): array
    {
        return [
            'category' => $this->selectFilter(__('account::reasons_admin.category'), $this->categories()),
            'state' => $this->selectFilter(__('account::users.status'), ['on' => __('account::reasons_admin.enabled'), 'off' => __('account::reasons_admin.off')]),
        ];
    }

    protected function columns(): array
    {
        return ['code' => __('account::reasons_admin.code'), 'category' => __('account::reasons_admin.category'), 'severity' => __('account::reasons_admin.severity'),
            'uses' => __('account::extras.uses'), 'state' => __('account::users.status')];
    }

    protected function bulkActions(): array
    {
        return [
            'enable' => ['label' => __('account::extras.enable'), 'icon' => 'check'],
            'disable' => ['label' => __('account::settings.two_factor.disable'), 'icon' => 'ban', 'danger' => true],
        ];
    }

    /** @param list<int|string> $ids */
    protected function bulkEnable(array $ids): void
    {
        $this->switchAll($ids, true);
    }

    /** @param list<int|string> $ids */
    protected function bulkDisable(array $ids): void
    {
        $this->switchAll($ids, false);
    }

    /** @param list<int|string> $ids */
    private function switchAll(array $ids, bool $enabled): void
    {
        $administrator = $this->administrator();
        $journal = app(Journal::class);

        foreach ($ids as $code) {
            // "Other" must always be there to choose.
            if (! is_string($code) || ! Catalogue::has($code) || (! $enabled && $code === Catalogue::OTHER)) {
                continue;
            }

            DB::transaction(static function () use ($journal, $administrator, $code, $enabled): void {
                // A built-in reason without a stored row keeps its own values.
                if (DB::table('reason_settings')->where('code', $code)->update(['enabled' => $enabled]) === 0) {
                    DB::table('reason_settings')->insert(['code' => $code, 'enabled' => $enabled, 'severity' => Catalogue::severity($code),
                        'appealable' => Catalogue::appealable($code), 'comment_required' => Catalogue::commentRequired($code)]);
                }

                Catalogue::forget();
                $journal->record($administrator, 'reason_saved', null, null, ['code' => $code, 'enabled' => $enabled]);
            });
        }
        $this->notifyRecorded('reason_saved');
    }

    protected function selectedId(mixed $id): ?string
    {
        return is_string($id) && Catalogue::has($id) ? $id : null;
    }

    /** Not used: the codes come from the catalogue, see allRecords(). */
    protected function listQuery(): Builder
    {
        return ReasonEntry::query();
    }

    protected function pageRecords(int $size): array
    {
        $all = $this->allRecords();
        $pages = max(1, (int) ceil($all->count() / $size));
        $this->page = min(max(1, $this->page), $pages);

        return ['rows' => $all->forPage($this->page, $size)->values(), 'pager' => ['page' => $this->page, 'pages' => $pages, 'found' => $all->count()]];
    }

    protected function unfilteredCount(): int
    {
        return count(Catalogue::codes());
    }

    /** @return Collection<int, ReasonEntry> */
    private function allRecords(): Collection
    {
        $needle = mb_strtolower($this->needle());
        $category = $this->filterValue('category');
        $state = $this->filterValue('state');
        $uses = Restriction::query()->toBase()->selectRaw('reason_code, count(*) as total')->groupBy('reason_code')->pluck('total', 'reason_code');
        $entries = [];

        foreach (Catalogue::codes() as $code) {
            $setting = Catalogue::setting($code);
            $enabled = (bool) ($setting['enabled'] ?? true);

            if (($category !== '' && explode('.', $code, 2)[0] !== $category)
                || ($state !== '' && $enabled !== ($state === 'on'))
                || ($needle !== '' && ! str_contains(mb_strtolower(Catalogue::label($code).' '.$code.' '.($setting['keywords'] ?? '')), $needle))) {
                continue;
            }

            $entries[] = (new ReasonEntry)->forceFill(['code' => $code, 'label' => Catalogue::label($code), 'enabled' => $enabled,
                'uses' => (int) ($uses[$code] ?? 0), 'position' => (int) ($setting['position'] ?? 0)]);
        }

        $sort = $this->sorting();
        usort($entries, static fn (ReasonEntry $a, ReasonEntry $b): int => match ($sort) {
            'name' => strcoll((string) $a->getAttribute('label'), (string) $b->getAttribute('label')),
            'uses' => $b->getAttribute('uses') <=> $a->getAttribute('uses'),
            default => $a->getAttribute('position') <=> $b->getAttribute('position'),
        });

        return new Collection($entries);
    }

    /** @param Collection<int, ReasonEntry> $records */
    protected function listRows(Collection $records): array
    {
        $refs = Refs::for($this->administrator());
        $categories = $this->categories();
        $shows = $this->shows(...);

        return $records->map(static function (ReasonEntry $entry) use ($refs, $categories, $shows): array {
            $code = (string) $entry->getAttribute('code');
            $enabled = (bool) $entry->getAttribute('enabled');
            $setting = Catalogue::setting($code);
            $actions = [['label' => __('account::roles.edit'), 'icon' => 'edit', 'click' => "edit('{$code}')"]];

            if ($setting !== null) {
                $label = __($setting['custom'] ?? false ? 'account::reasons_admin.delete' : 'account::reasons_admin.restore');
                $actions[] = ['label' => $label, 'icon' => 'reset', 'click' => "restore('{$code}')", 'confirm' => $label.'?'];
            }

            // The full label starts with the category, and a reason without a name is called by its code.
            $title = $shows('category') ? (string) $entry->getAttribute('label') : Catalogue::name($code);

            if (! $shows('code') && Catalogue::name($code) === $code) {
                $title = __('account::records.kinds.reason');
            }

            return [
                'id' => $code,
                'title' => $title,
                'url' => $refs->one('reason', $code)['url'] ?? null,
                'icon' => 'list',
                'badges' => $enabled || ! $shows('state') ? [] : [['label' => __('account::reasons_admin.off'), 'icon' => Icons::value('off'), 'tone' => 'muted']],
                'cells' => [
                    'code' => $code,
                    'category' => $categories[explode('.', $code, 2)[0]] ?? null,
                    'severity' => Catalogue::severity($code),
                    'uses' => (int) $entry->getAttribute('uses'),
                    'state' => __($enabled ? 'account::reasons_admin.enabled' : 'account::reasons_admin.off'),
                ],
                'actions' => $actions,
            ];
        })->all();
    }

    /** @return array<string, string> */
    private function categories(): array
    {
        return collect(Catalogue::categories())->mapWithKeys(static fn (string $category): array => [$category => __('account::reasons.categories.'.$category)])->all();
    }

    public function render(): View
    {
        $this->administrator();

        return $this->listView([
            'before' => 'app::admin.reason-form',
            'categories' => $this->categories(),
            'locales' => SetLocale::LOCALES,
            'fallback' => (string) config('app.fallback_locale', 'en'),
            'types' => self::TYPES,
        ]);
    }
}
