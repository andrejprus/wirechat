<?php

namespace App\Livewire\Admin;

use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ListsRecords;
use App\Moderation\ViewerZone;
use App\Services\Admin\ConversationDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use Wirechat\Wirechat\Enums\ConversationType;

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
            'type' => $this->selectFilter(__('account::lists.kind'), $this->translated('account::records.conversation_types', array_column(ConversationType::cases(), 'value'))),
            ...$this->dateFilters(),
        ];
    }

    protected function columns(): array
    {
        return ['participants' => __('account::records.fields.participants'), 'created' => __('account::records.fields.created')];
    }

    protected function listQuery(): Builder
    {
        $query = $this->betweenFilterDates(app(ConversationDirectory::class)->query($this->administrator(), $this->needle()))
            ->when($this->filterValue('type') !== '', fn (Builder $chats) => $chats->scopes(['ofType' => [ConversationType::from($this->filterValue('type'))]]));

        return $this->sorting() === 'oldest' ? $query->oldest('id') : $query->latest('id');
    }

    /** @param Collection<int, Model> $records */
    protected function listRows(Collection $records): array
    {
        $refs = Refs::for($this->administrator());
        $date = ViewerZone::dates(ViewerZone::of($this->administrator()));
        $members = static fn (array $ids) => ConversationDirectory::members()->whereIn('conversation_id', $ids);
        $counts = $members($records->modelKeys())->toBase()->groupBy('conversation_id')->selectRaw('conversation_id, count(*) as total')->pluck('total', 'conversation_id');
        // Who is in it is only named for chats that are not groups.
        $people = $members($records->filter(static fn (Model $record): bool => $record->getAttribute('type') !== ConversationType::GROUP)->modelKeys())
            ->get(['conversation_id', 'participantable_id']);
        $refs->prime('user', $people->pluck('participantable_id'));
        $people = $people->groupBy('conversation_id');

        return $records->map(function (Model $record) use ($refs, $date, $counts, $people): array {
            $type = $record->getAttribute('type')->value;

            return [
                'id' => $record->getKey(),
                'title' => __('account::records.kinds.conversation').' #'.$record->getKey(),
                'url' => Refs::url('conversation', $record->getKey()),
                'subtitle' => __('account::records.conversation_types.'.$type),
                'icon' => 'chat',
                // A group may have thousands of members: its own page lists them.
                'links' => $this->shows('participants') ? array_values($refs->many('user', $people->get($record->getKey())?->pluck('participantable_id') ?? [])) : [],
                'cells' => [
                    'participants' => (int) $counts->get($record->getKey(), 0),
                    'created' => $date($record->getAttribute('created_at')),
                ],
            ];
        })->all();
    }
}
