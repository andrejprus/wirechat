<?php

namespace App\Livewire\Admin;

use App\Admin\Refs;
use App\Http\Middleware\SetLocale;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Moderation\Journal;
use App\Moderation\Reasons as Catalogue;
use App\Moderation\Restriction;
use App\Moderation\Template;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/** The catalogue of reasons and the saved texts. */
class Reasons extends Component
{
    use AuthorizesAdministrator;

    private const array TYPES = ['warning', 'temporary', 'partial', 'read_only', 'permanent'];

    #[FlatInput]
    public string $search = '';

    #[FlatInput]
    public string $category = 'spam';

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

    /** The template being edited; 0 is a new one. */
    #[Locked]
    public ?int $templateId = null;

    /** @var array<mixed> */
    #[FlatInput]
    public array $template = [];

    /** @var array<mixed> */
    #[FlatInput]
    public array $bodies = [];

    #[FlatInput]
    public string $language = 'en';

    public function edit(mixed $code): void
    {
        $this->administrator();
        abort_unless($code === '' || (is_string($code) && Catalogue::has($code)), 404);
        $setting = $code === '' ? null : Catalogue::setting($code);
        $this->editing = $code;
        $this->names = $setting['names'] ?? [];
        $this->texts = $setting['texts'] ?? [];
        $this->form = [
            'slug' => '',
            'category' => $code === '' ? $this->category : explode('.', $code, 2)[0],
            'keywords' => (string) ($setting['keywords'] ?? ''),
            'severity' => (string) ($code === '' ? 1 : Catalogue::severity($code)),
            'type' => (string) ($setting['type'] ?? ''),
            'days' => (string) ($setting['days'] ?? ''),
            'comment_required' => $setting['comment_required'] ?? false,
            'appealable' => $setting['appealable'] ?? true,
            'enabled' => $setting['enabled'] ?? true,
            'position' => (string) ($setting['position'] ?? 0),
        ];
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->administrator();
        $this->editing = null;
        $this->templateId = null;
    }

    public function save(Journal $journal): void
    {
        $administrator = $this->administrator();
        abort_if($this->editing === null, 409);
        $new = $this->editing === '';
        $fallback = (string) config('app.fallback_locale', 'en');
        $this->validate([
            'form.slug' => $new ? ['required', 'regex:/^[a-z][a-z0-9_]{1,40}$/'] : ['nullable'],
            'form.category' => ['required', Rule::in(Catalogue::categories())],
            'names.'.$fallback => $new ? ['required', 'string', 'max:100'] : ['nullable', 'string', 'max:100'],
            'names.*' => ['nullable', 'string', 'max:100'],
            'texts.*' => ['nullable', 'string', 'max:1000'],
            'form.keywords' => ['nullable', 'string', 'max:500'],
            'form.severity' => ['required', 'integer', 'between:1,3'],
            'form.type' => ['nullable', Rule::in(self::TYPES)],
            'form.days' => ['nullable', 'integer', 'between:1,3650'],
            'form.position' => ['required', 'integer', 'between:-999,999'],
        ]);
        $code = $new ? $this->form['category'].'.'.$this->form['slug'] : (string) $this->editing;

        if ($new && Catalogue::has($code)) {
            $this->addError('form.slug', __('account::reasons_admin.taken'));

            return;
        }

        $on = fn (string $field): bool => filter_var($this->form[$field] ?? false, FILTER_VALIDATE_BOOL);
        $clean = static fn (array $values): ?string => ($kept = array_filter(array_intersect_key(array_map(static fn (mixed $value): string => trim((string) $value), $values), SetLocale::LOCALES)))
            ? json_encode($kept, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : null;
        $row = [
            'names' => $clean($this->names),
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
    }

    public function editTemplate(mixed $id): void
    {
        $this->administrator();
        $id = $id === 0 ? 0 : $this->recordId($id);
        $one = $id === 0 ? null : Template::query()->findOrFail($id);
        $this->templateId = (int) $id;
        $this->template = ['kind' => $one->kind ?? 'appeal', 'title' => (string) $one?->title];
        $this->bodies = $one->texts ?? [];
        $this->resetValidation();
    }

    public function saveTemplate(Journal $journal): void
    {
        $administrator = $this->administrator();
        abort_if($this->templateId === null, 409);
        $this->validate([
            'template.kind' => ['required', Rule::in(Template::KINDS)],
            'template.title' => ['required', 'string', 'max:100'],
            'bodies.'.config('app.fallback_locale', 'en') => ['required', 'string', 'max:2000'],
            'bodies.*' => ['nullable', 'string', 'max:2000'],
        ]);
        $one = $this->templateId === 0 ? new Template : Template::query()->findOrFail($this->templateId);
        $one->fill([
            'kind' => $this->template['kind'],
            'title' => Str::squish((string) $this->template['title']),
            'texts' => array_filter(array_intersect_key(array_map(static fn (mixed $value): string => trim((string) $value), $this->bodies), SetLocale::LOCALES)),
        ])->save();
        $journal->record($administrator, 'template_saved', null, null, ['title' => $one->title]);
        $this->templateId = null;
    }

    public function removeTemplate(mixed $id, Journal $journal): void
    {
        $administrator = $this->administrator();
        $one = Template::query()->findOrFail($this->recordId($id));
        $journal->record($administrator, 'template_removed', null, ['title' => $one->title]);
        $one->delete();
        $this->templateId = null;
    }

    protected function ability(): string
    {
        return 'reasons.manage';
    }

    public function render(): View
    {
        $this->administrator();
        $needle = mb_strtolower(trim(mb_substr($this->search, 0, 100)));
        $uses = Restriction::query()->toBase()->selectRaw('reason_code, count(*) as total')->groupBy('reason_code')->pluck('total', 'reason_code');
        $rows = [];

        foreach (Catalogue::codes() as $code) {
            $setting = Catalogue::setting($code);

            if ($needle === '' ? explode('.', $code, 2)[0] !== $this->category
                : ! str_contains(mb_strtolower(Catalogue::label($code).' '.$code.' '.($setting['keywords'] ?? '')), $needle)) {
                continue;
            }

            $rows[] = [
                'ref' => Refs::for($this->administrator())->one('reason', $code),
                'code' => $code,
                'name' => Catalogue::label($code),
                'enabled' => $setting['enabled'] ?? true,
                'changed' => $setting !== null,
                'custom' => $setting['custom'] ?? false,
                'uses' => (int) ($uses[$code] ?? 0),
                'position' => $setting['position'] ?? 0,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => $a['position'] <=> $b['position']);

        return view('app::admin.reasons', [
            'rows' => $rows,
            'categories' => collect(Catalogue::categories())->mapWithKeys(static fn (string $category): array => [$category => __('account::reasons.categories.'.$category)])->all(),
            'locales' => SetLocale::LOCALES,
            'types' => self::TYPES,
            'templates' => Template::query()->orderBy('kind')->orderBy('title')->get()->map(static fn (Template $one): array => ['id' => $one->id, 'kind' => $one->kind, 'title' => $one->title])->all(),
            'kinds' => Template::KINDS,
        ]);
    }
}
