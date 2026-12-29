<?php

namespace Wirechat\Wirechat\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\GroupType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\Like;

/**
 * The groups a person can find by name: those they are in, and public ones they
 * can ask to join. The list, the join page and the join itself ask here, so that
 * nothing can be joined that the search would not show.
 *
 * Private groups of others are never listed or counted.
 */
final class GroupSearch
{
    /** Rows a list shows. One more is read, to say that there are more without counting them. */
    public const int LIMIT = 20;

    public function __construct(private readonly Panel $panel, private readonly Model $viewer) {}

    /**
     * Own groups first. A public group with a password keeps everything but its
     * name from those outside: no search of its description and no member count.
     * One behind the viewer's PIN is listed as in the chat list: marked, and with
     * nothing of what is in it.
     *
     * @return list<array{id: int|string, conversation: int|string, name: string, cover: string|null, member: bool, locked: bool, members: int|null}>
     */
    public function rows(string $needle): array
    {
        $needle = trim($needle);

        if ($needle === '' || ! $this->panel->hasGroups()) {
            return [];
        }

        $query = $this->available();
        $groups = $query->getModel();

        $query->select($groups->getTable().'.*')
            ->addSelect([
                'is_member' => $this->membership()->selectRaw('1')->limit(1),
                'members_count' => Wirechat::participantModelClass()::query()->selectRaw('count(*)')
                    ->whereColumn($this->conversationColumn(), $groups->qualifyColumn('conversation_id')),
            ])
            ->where(function (Builder $found) use ($needle): void {
                $found->where(function (Builder $own) use ($needle): void {
                    $own->whereExists($this->membership())->scopes(['matchingText' => [$needle]]);
                });

                if ($this->panel->hasPublicGroupDiscovery()) {
                    $found->orWhere(function (Builder $open) use ($needle): void {
                        $this->onlyPublic($open);
                        $open->where(function (Builder $text) use ($needle): void {
                            Like::orWhereContains($text, 'name', $needle);
                            $text->orWhere(function (Builder $description) use ($needle): void {
                                $description->whereNull('password')
                                    ->where(fn (Builder $match) => Like::orWhereContains($match, 'description', $needle));
                            });
                        });
                    });
                }
            })
            ->with('cover')
            ->orderByDesc('is_member');
        Like::orderByCloseness($query, ['name'], $needle);
        $query->orderBy($groups->qualifyColumn('name'))
            ->orderBy($groups->getQualifiedKeyName())
            ->limit(self::LIMIT + 1);

        return $query->get()->map(function (Group $group): array {
            $member = (bool) $group->getAttribute('is_member');
            $locked = $member && app(ChatLocks::class)->has($group->conversation_id, $this->viewer);

            return [
                'id' => $group->getKey(),
                'conversation' => $group->conversation_id,
                'name' => (string) $group->name,
                'cover' => $member ? $group->coverImageUrl('small', $this->panel) : $group->cover_url,
                'member' => $member,
                'locked' => $locked,
                'members' => ! $locked && ($member || ! $group->hasPassword()) ? (int) $group->getAttribute('members_count') : null,
            ];
        })->values()->all();
    }

    /** A listed group the viewer is in, for opening its chat. */
    public function own(int|string $group): ?Group
    {
        return $this->available()->whereKey($group)->whereExists($this->membership())->first();
    }

    /**
     * A public group whose join page the viewer may open, member or not. Read
     * it again under the write lock before letting anyone in.
     */
    public function open(int|string $group): ?Group
    {
        if (! $this->panel->hasPublicGroupDiscovery()) {
            return null;
        }

        $query = $this->available()->whereKey($group)->useWritePdo();
        $this->onlyPublic($query);

        return $query->first();
    }

    /**
     * Groups that may be listed for this viewer at all: not deleted, not closed
     * or locked for them, not left out by the panel and not one they are banned from.
     *
     * @return Builder<Group>
     */
    private function available(): Builder
    {
        $query = Wirechat::groupModelClass()::query();
        $model = $query->getModel();
        $conversations = Wirechat::conversationModelClass()::query();
        $conversations->where($conversations->getModel()->qualifyColumn('type'), ConversationType::GROUP);
        $conversations = $this->panel->applyConversationsQueryModifier($conversations, $this->viewer);

        $query->whereNull($model->qualifyColumn('deleted_at'))
            ->whereIn($model->qualifyColumn('conversation_id'), $conversations->reorder()->select($conversations->getModel()->getQualifiedKeyName()))
            ->whereNotExists(Wirechat::participantModelClass()::query()->withoutGlobalScopes()
                ->whereColumn($this->conversationColumn(), $model->qualifyColumn('conversation_id'))
                ->whereParticipantable($this->viewer)
                ->banned());

        return $this->panel->applyGroupSearchQueryModifier($query, $this->viewer);
    }

    /** An end-to-end encrypted group is entered only by being added, so it is never offered. */
    private function onlyPublic(Builder $query): void
    {
        $column = $query->getModel()->qualifyColumn('conversation_id');
        $query->where($query->getModel()->qualifyColumn('type'), GroupType::PUBLIC->value);
        app(SecretChats::class)->exclude($query, $column);
    }

    /** The viewer's place in the group of the outer query: not left and not removed. */
    private function membership(): Builder
    {
        return Wirechat::participantModelClass()::query()
            ->whereColumn($this->conversationColumn(), Wirechat::groupModel()->qualifyColumn('conversation_id'))
            ->whereParticipantable($this->viewer);
    }

    private function conversationColumn(): string
    {
        return Wirechat::participantModel()->qualifyColumn('conversation_id');
    }
}
