<?php

namespace App\Livewire\Admin;

use App\Http\Middleware\SetLocale;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Livewire\Admin\Concerns\NotifiesAdmin;
use App\Moderation\Journal;
use App\Moderation\Template;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Support\Like;

/** The saved texts for decisions and answers. */
class Templates extends Component
{
    /** @use ListsRecords<Template> */
    use AuthorizesAdministrator, ListsRecords;

    use NotifiesAdmin;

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

    public function cancel(): void
    {
        $this->administrator();
        $this->templateId = null;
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
        $kind = (string) $this->template['kind'];
        $title = Str::squish((string) $this->template['title']);

        // An unchanged title stays, even where an older text shares it. The attribute is null on a new one.
        if (($one->getAttribute('title') !== $title || $one->getAttribute('kind') !== $kind) && Template::titleTaken($kind, $title, $one->exists ? $one->id : null)) {
            throw ValidationException::withMessages(['template.title' => __('validation.unique', ['attribute' => __('account::templates.title')])]);
        }

        $one->fill([
            'kind' => $kind,
            'title' => $title,
            'texts' => array_filter(array_intersect_key(array_map(static fn (mixed $value): string => trim((string) $value), $this->bodies), SetLocale::LOCALES)),
        ])->save();
        $journal->record($administrator, 'template_saved', null, null, ['title' => $one->title]);
        $this->templateId = null;
        $this->notifyRecorded('template_saved');
    }

    public function removeTemplate(mixed $id, Journal $journal): void
    {
        $administrator = $this->administrator();
        $one = Template::query()->findOrFail($this->recordId($id));
        $journal->record($administrator, 'template_removed', null, ['title' => $one->title]);
        $one->delete();
        $this->templateId = null;
        $this->notifyRecorded('template_removed');
    }

    protected function ability(): string
    {
        return 'reasons.manage';
    }

    protected function listKey(): string
    {
        return 'templates';
    }

    protected function filterFields(): array
    {
        return ['kind' => $this->selectFilter(__('account::templates.kind'), $this->kindLabels())];
    }

    protected function columns(): array
    {
        return ['kind' => __('account::templates.kind'), 'languages' => __('account::announcements.language')];
    }

    protected function bulkActions(): array
    {
        return ['delete' => ['label' => __('account::templates.delete'), 'icon' => 'trash', 'danger' => true]];
    }

    /** @param list<int|string> $ids */
    protected function bulkDelete(array $ids): void
    {
        foreach (Template::query()->whereKey($ids)->pluck('id') as $id) {
            $this->removeTemplate($id, app(Journal::class));
        }
    }

    /** @return Builder<Template> */
    protected function listQuery(): Builder
    {
        $needle = $this->needle();
        $query = Template::query()
            ->when($this->filterValue('kind') !== '', fn (Builder $all) => $all->scopes(['ofKind' => [$this->filterValue('kind')]]))
            ->when($needle !== '', static fn (Builder $all) => $all->where(static fn (Builder $match) => Like::orWhereContains($match, 'title', $needle)));

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, Template> $records */
    protected function listRows(Collection $records): array
    {
        $kinds = $this->kindLabels();

        return $records->map(static fn (Template $one): array => [
            'id' => $one->id,
            'title' => $one->title,
            'icon' => 'copy',
            'badges' => [],
            'cells' => [
                'kind' => $kinds[$one->kind] ?? $one->kind,
                'languages' => implode(', ', array_map(static fn (string $code): string => SetLocale::LOCALES[$code] ?? $code, array_keys($one->texts))),
            ],
            'actions' => [
                ['label' => __('account::roles.edit'), 'icon' => 'edit', 'click' => "editTemplate({$one->id})"],
                ['label' => __('account::templates.delete'), 'icon' => 'trash', 'click' => "removeTemplate({$one->id})", 'danger' => true, 'confirm' => __('account::templates.delete').'?'],
            ],
        ])->all();
    }

    /** @return array<string, string> */
    private function kindLabels(): array
    {
        return collect(Template::KINDS)->mapWithKeys(static fn (string $kind): array => [$kind => __('account::templates.kinds.'.$kind)])->all();
    }

    public function render(): View
    {
        $this->administrator();

        return $this->listView(['before' => 'app::admin.template-form', 'locales' => SetLocale::LOCALES, 'kinds' => Template::KINDS]);
    }
}
