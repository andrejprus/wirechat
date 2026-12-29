<?php

namespace App\Livewire\Admin;

use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Moderation\ViewerZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;

/** Sent files as facts: no names and no contents. */
class Files extends Component
{
    use AuthorizesAdministrator;

    /** @use ListsRecords<Model> */
    use ListsRecords;

    protected function ability(): string
    {
        return 'users.view';
    }

    protected function listKey(): string
    {
        return 'files';
    }

    protected function filterFields(): array
    {
        return $this->dateFilters();
    }

    protected function columns(): array
    {
        return ['created' => __('account::records.fields.created')];
    }

    protected function listQuery(): Builder
    {
        // Files are found by number only: anything else typed finds none, not all of them.
        $query = $this->betweenFilterDates(Wirechat::attachmentModelClass()::query()->where('attachable_type', Wirechat::messageModel()->getMorphClass()))
            ->when($this->needle() !== '', fn (Builder $files) => $files->whereKey(ctype_digit($this->needle()) ? (int) $this->needle() : 0));

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, Model> $records */
    protected function listRows(Collection $records): array
    {
        $date = ViewerZone::dates(ViewerZone::of($this->administrator()));

        return $records->map(static fn (Model $record): array => [
            'id' => $record->getKey(),
            'title' => __('account::records.kinds.file').' #'.$record->getKey(),
            'url' => Refs::url('file', $record->getKey()),
            'subtitle' => $record->getAttribute('mime_type'),
            'icon' => 'file',
            'cells' => ['created' => $date($record->getAttribute('created_at'))],
        ])->all();
    }
}
