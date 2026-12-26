<?php

namespace Wirechat\Wirechat\Queries;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedActionScope;

/** Reads for a single render of a group membership dialog. */
final class GroupMembership
{
    /** @return HasMany<Participant, Conversation> */
    public static function preview(Conversation $conversation): HasMany
    {
        $members = $conversation->participants();
        $model = $members->getRelated();
        // PostgreSQL needs the middle sort key to seek the roster index.
        // In the default active relation every returned exited_at is NULL.
        if ($conversation::class === Conversation::class && $model::class === Participant::class
            && $model->getConnection()->getDriverName() === 'pgsql' && $model::hasGlobalScope('withoutExited')
            && ! in_array('withoutExited', $members->getQuery()->removedScopes(), true)) {
            $members->orderBy('exited_at');
        }

        return $members->orderBy('id')->limit(6);
    }

    /**
     * Livewire restores models by key without global scopes. Check the visible
     * page against the active relation, including removals made by an admin.
     *
     * @param  Collection<int, Participant>  $page
     * @return Collection<int, Participant>
     */
    public static function activePage(Conversation $conversation, Collection $page): Collection
    {
        $active = $conversation->participants()->whereKey($page->modelKeys());
        $model = $active->getModel();

        // The policies also need the group. In the common unchanged case,
        // return one count with that row instead of every displayed key.
        if (! $conversation->relationLoaded('group') && $conversation::class === Conversation::class
            && $model::class === Participant::class && $conversation->group()->getRelated()::class === Group::class
            // A host scope that adds a join can change row cardinality.
            && array_keys($model->getGlobalScopes()) === ['withoutExited', WithoutRemovedActionScope::class]
            && $model->getConnection() === $conversation->getConnection()) {
            $conversation->load(['group' => fn ($query) => $query->addSelect([
                'wirechat_active_on_page' => (clone $active)->selectRaw('count(*)')->getQuery(),
            ])]);
            $group = $conversation->group;
            if ($group !== null) {
                $count = $group->getAttribute('wirechat_active_on_page');
                $group->offsetUnset('wirechat_active_on_page');
                if ((int) $count === $page->count()) {
                    return $page;
                }
            }
        }

        // Eloquent pluck hydrates a model per cast key. Only host models
        // may need a custom key cast here.
        $ids = $model::class === Participant::class
            ? $active->toBase()->pluck($model->getQualifiedKeyName())
            : $active->pluck($model->getKeyName());

        return $page->only($ids->all())->values();
    }

    /** @param  Collection<int, Participant>  $page */
    public static function actor(Conversation $conversation, Collection $page, Model|Authenticatable $user): ?Participant
    {
        // A search or a later page can omit the viewer. Only reuse a match
        // from the active page, never take absence as proof of non-membership.
        if ($conversation::class === Conversation::class && $user instanceof Model) {
            $actor = $page->first(fn (Participant $member) => $member::class === Participant::class
                && $member->conversation_id === $conversation->getKey()
                && $member->getConnection() === $conversation->getConnection()
                && (string) $member->participantable_id === (string) $user->getKey()
                && $member->isParticipantable($user));
            if ($actor !== null) {
                return $actor;
            }
        }

        return $conversation->participant($user);
    }

    public static function forPolicy(Conversation $conversation): ?Group
    {
        $group = $conversation->loadMissing('group')->group;

        // A host can scope either direction of the relationship or pass a
        // projection. Let the original inverse relation handle those cases.
        if ($group !== null && $group::class === Group::class && $conversation::class === Conversation::class
            && ! $group->relationLoaded('conversation') && $conversation->getGlobalScopes() === []
            && $group->conversation_id === $conversation->getKey()
            && $group->getConnection() === $conversation->getConnection()
            && ! $conversation->isDirty()
            && ! array_diff(['id', 'type', 'disappearing_started_at', 'disappearing_duration', 'meta', 'created_at', 'updated_at'], array_keys($conversation->getAttributes()))) {
            $group->setRelation('conversation', $conversation->withoutRelations());
        }

        return $group;
    }
}
