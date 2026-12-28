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
        $members = static fn (array $ids) => Wirechat::participantModelClass()::query()->withoutGlobalScopes()->whereIn('conversation_id', $ids)
            ->where('participantable_type', (new User)->getMorphClass());
        $counts = $members($records->modelKeys())->toBase()->groupBy('conversation_id')->selectRaw('conversation_id, count(*) as total')->pluck('total', 'conversation_id');
        // Who is in it is only named for chats that are not groups.
        $people = $members($records->filter(static fn (Model $record): bool => $record->getAttribute('type') !== ConversationType::GROUP)->modelKeys())
            ->get(['conversation_id', 'participantable_id']);
        $refs->prime('user', $people->pluck('participantable_id'));
        $people = $people->groupBy('conversation_id');

        return $records->map(function (Model $record) use ($refs, $zone, $counts, $people): array {
            $type = $record->getAttribute('type')->value;

            return [
                'id' => $record->getKey(),
                'title' => __('account::records.kinds.conversation').' #'.$record->getKey(),
                'url' => Refs::url('conversation', $record->getKey()),
                'subtitle' => __('account::records.conversation_types.'.$type),
                'icon' => 'chat',
                // A group may have thousands of members: its own page lists them.
                'links' => array_values($refs->many('user', $people->get($record->getKey())?->pluck('participantable_id') ?? [])),
                'cells' => [
                    'participants' => (int) $counts->get($record->getKey(), 0),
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
