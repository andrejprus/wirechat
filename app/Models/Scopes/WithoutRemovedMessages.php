<?php

namespace Wirechat\Wirechat\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;

class WithoutRemovedMessages implements Scope
{
    private ?Conversation $counted = null;

    private array $recentAuthors = [];

    /** @internal For one fresh messages() count only. Never change the shared scope. */
    public static function forCount(Conversation $conversation): self
    {
        $scope = new self;
        $scope->counted = $conversation;

        return $scope;
    }

    /** @internal Use a bounded set of candidate authors on a fresh count. */
    public static function forCountWithAuthors(Conversation $conversation, array $recentAuthors): self
    {
        $scope = self::forCount($conversation);
        $scope->recentAuthors = array_slice($recentAuthors, 0, 50);

        return $scope;
    }

    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * This scope filters out messages that are considered "removed" for the authenticated user.
     * It now treats the actor as a Participant (preferred) but keeps legacy support for actor
     * being the auth user model.
     *
     * @return void
     */
    #[\Override]
    public function apply(Builder $builder, Model $model)
    {
        $messagesTable = Wirechat::messageModelTable();
        $participantsTable = Wirechat::participantModelTable();

        if (! auth()->check()) {
            return;
        }

        $user = auth()->user();
        $legacyActorType = $user->getMorphClass();
        $legacyActorId = $user->getKey();

        // A deletion can identify the account directly or its participant in
        // this conversation. The latter must match both morph and account ID.
        $participant = Wirechat::participantModelClass();
        $alias = app($participant)->getMorphClass();
        $legacy = fn ($q) => $q->where('actor_type', $legacyActorType)->where('actor_id', $legacyActorId);
        $actor = fn ($q) => $q->where($q->qualifyColumn('actor_type'), $participant)
            ->orWhere($q->qualifyColumn('actor_type'), $alias);
        // A host may also record actor_id on participants. Always correlate
        // with the action that removed this message.
        $matching = fn ($member) => $member->where($actor)->whereExists(
            fn ($q) => $q->selectRaw('1')->from($participantsTable)
                ->whereColumn("$participantsTable.id", $member->qualifyColumn('actor_id'))
                ->whereColumn("$participantsTable.conversation_id", "$messagesTable.conversation_id")
                ->where("$participantsTable.participantable_id", $legacyActorId)
                ->where("$participantsTable.participantable_type", $legacyActorType)
        );
        $builder->whereDoesntHave('actions', fn ($q) => $q->where('type', Actions::DELETE)
            ->where(fn ($sub) => $sub->where($legacy)->orWhere($matching)));

        $viewer = fn ($q) => $q->where('participantable_id', $legacyActorId)
            ->where('participantable_type', $legacyActorType);
        $noCutoff = fn ($q) => $q->whereNull('conversation_cleared_at')->whereNull('conversation_deleted_at');
        // Newer than each date that is set: clearing after an earlier deletion
        // must not be undone by the older of the two.
        $newer = fn (string $column) => fn ($q) => $q->whereNull("$participantsTable.$column")
            ->orWhereColumn("$messagesTable.created_at", '>', "$participantsTable.$column");
        $visible = fn ($q) => $viewer($q)->where($newer('conversation_cleared_at'))
            ->where($newer('conversation_deleted_at'));
        $pending = fn ($q) => $q->pending()->whereRecipient($user);

        if (! $this->counted) {
            $builder->where(fn ($q) => $q->whereHas('participant.conversation.participants', $visible)
                ->orWhereHas('conversation.messageRequests', $pending));

            return;
        }

        // A single conversation and morph pair identify at most one viewer.
        // SQLite can resolve these scoped subqueries once for the whole count.
        $id = $this->counted->getKey();
        $requests = $this->counted->newQuery()->whereKey($id)->whereHas('messageRequests', $pending);
        $member = $viewer($this->counted->participants()->getQuery())->whereHas('conversation')->toBase();
        $dates = fn ($q) => $q->whereExists($noCutoff(clone $member))
            ->orWhere("$messagesTable.created_at", '>', (clone $member)
                ->selectRaw("max(coalesce(conversation_cleared_at, ''), coalesce(conversation_deleted_at, ''))"));

        // Author scopes still apply. Imported rows may point to a different
        // conversation and must keep the original check on that conversation.
        $local = fn ($q) => $q->where('conversation_id', $id)->where($dates);
        $other = fn ($q) => $q->where('conversation_id', '<>', $id)->whereHas('conversation.participants', $visible);

        // SQLite can check frequent local authors once per statement. IDs
        // from the page only narrow the scoped query. Both the author and
        // the viewer must still be active here, with no viewer cutoff.
        $recent = $this->recentAuthors === [] ? null : $this->counted->participants()
            ->whereKey($this->recentAuthors)->whereExists($noCutoff(clone $member))->select('id');
        $builder->where(fn ($q) => $q->whereIn("$messagesTable.conversation_id", $requests->select('id'))
            ->when($recent, fn ($q) => $q->orWhereIn("$messagesTable.participant_id", $recent))
            ->orWhereHas('participant', fn ($author) => $author->where($local)->orWhere($other)));
    }
}
