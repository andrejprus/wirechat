<?php

namespace App\Livewire\Admin;

use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Models\User;
use App\Moderation\ViewerZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Facades\Wirechat;

/** Chats as facts: who is in them, never what was said. */
class Conversations extends Component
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
        return 'conversations';
    }

    protected function filterFields(): array
    {
        return [
            'type' => ['label' => __('account::lists.kind'), 'type' => 'select', 'options' => collect(ConversationType::cases())
                ->mapWithKeys(static fn (ConversationType $type): array => [$type->value => __('account::records.conversation_types.'.$type->value)])->all()],
            ...$this->dateFilters(),
        ];
    }

    protected function columns(): array
    {
        return ['participants' => __('account::records.fields.participants'), 'created' => __('account::records.fields.created')];
    }

    protected function listQuery(): Builder
    {
        $query = $this->betweenFilterDates(Wirechat::conversationModelClass()::query()->withoutGlobalScopes())
            ->when($this->filterValue('type') !== '', fn (Builder $chats) => $chats->scopes(['ofType' => [ConversationType::from($this->filterValue('type'))]]))
            ->when(ctype_digit($this->needle()), fn (Builder $chats) => $chats->whereKey((int) $this->needle()));

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, Model> $records */
    protected function listRows(Collection $records): array
    {
        $refs = Refs::for($this->administrator());
        $zone = ViewerZone::of($this->administrator());
        $members = Wirechat::participantModelClass()::query()->withoutGlobalScopes()->whereIn('conversation_id', $records->modelKeys())
            ->where('participantable_type', (new User)->getMorphClass())->get(['conversation_id', 'participantable_id'])->groupBy('conversation_id');

        return $records->map(function (Model $record) use ($refs, $zone, $members): array {
            $type = $record->getAttribute('type')->value;
            $people = $members->get($record->getKey(), collect());

            return [
                'id' => $record->getKey(),
                'title' => __('account::records.kinds.conversation').' #'.$record->getKey(),
                'url' => Refs::url('conversation', $record->getKey()),
                'subtitle' => __('account::records.conversation_types.'.$type),
                'icon' => 'chat',
                // A group may have thousands of members: its own page lists them.
                'links' => $type === ConversationType::GROUP->value ? [] : array_values($refs->many('user', $people->pluck('participantable_id'))),
                'cells' => [
                    'participants' => $people->count(),
                    'created' => Carbon::parse($record->getAttribute('created_at'))->setTimezone($zone)->isoFormat('LLL'),
                ],
            ];
        })->all();
    }

    public function render(): View
    {
        $this->administrator();

        return $this->listView();
    }
}
