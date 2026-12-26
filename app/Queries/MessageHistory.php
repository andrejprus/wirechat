<?php

namespace Wirechat\Wirechat\Queries;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\MySqlConnection;
use PDO;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Action;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;

/** Each boundary starts with a fresh, scoped conversation relation. */
final readonly class MessageHistory
{
    private const array RELATIONS = ['participant.participantable', 'parent.participant.participantable', 'parent.attachment', 'attachment'];

    public function __construct(private Conversation $conversation) {}

    /** A host can constrain its relation, replace a scope or add a new one. */
    public function usesDefaultVisibility(): bool
    {
        return $this->conversation::class === Conversation::class
            && Wirechat::conversationModelClass() === Conversation::class
            && Wirechat::messageModelClass() === Message::class
            && Wirechat::participantModelClass() === Participant::class
            && Wirechat::messageRequestModelClass() === MessageRequest::class
            && Wirechat::actionModelClass() === Action::class
            && $this->conversation->getGlobalScopes() === []
            && (new Participant)->usesStandardMembershipScopes()
            && (new MessageRequest)->getGlobalScopes() === []
            && (new Action)->getGlobalScopes() === []
            && array_map(get_class(...), (new Message)->getGlobalScopes()) === [
                SoftDeletingScope::class => SoftDeletingScope::class,
                WithoutRemovedMessages::class => WithoutRemovedMessages::class,
            ];
    }

    /** Count the complete visible history, independently of any loaded page. */
    public function visibleCount(): int
    {
        $messages = $this->conversation->messages();
        if ($messages->getRelated()->getConnection()->getDriverName() === 'sqlite' && $this->usesDefaultVisibility()) {
            $messages->getQuery()->withGlobalScope(WithoutRemovedMessages::class, WithoutRemovedMessages::forCount($this->conversation));
        }

        return $messages->count();
    }

    /** A host may use Laravel's mysql driver for a MariaDB reader. */
    public static function readDriver(Builder $query): string
    {
        $db = $query->getModel()->getConnection();
        $driver = $db->getDriverName();
        if ($driver === 'mysql' && $db instanceof MySqlConnection
            && str_contains(self::serverVersion($db, $query), 'MariaDB')) {
            return 'mariadb';
        }

        return $driver;
    }

    private static function serverVersion(MySqlConnection $db, Builder $query): string
    {
        // A nested SELECT uses the outer statement's connection, including
        // lockForUpdate() and explicit useWritePdo() on split connections.
        $pdo = $query->getQuery()->useWritePdo ? $db->getPdo() : $db->getReadPdo();

        return (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
    }

    /** @return Builder<Message> */
    public function before(DateTimeInterface|string $at, int $id): Builder
    {
        return $this->boundary($at, $id, '<');
    }

    /** @return Builder<Message> */
    public function after(DateTimeInterface|string $at, int $id, bool $inclusive = false): Builder
    {
        return $this->boundary($at, $id, '>', $inclusive);
    }

    /** @return Collection<int, Message> */
    public function olderPage(DateTimeInterface|string $at, int $id, int $limit): Collection
    {
        return $this->page($this->before($at, $id)->orderByDesc('created_at')->orderByDesc('id')->limit($limit));
    }

    /** @return Collection<int, Message> */
    public function newerPage(DateTimeInterface|string $at, int $id, int $limit, bool $inclusive = false): Collection
    {
        return $this->page($this->after($at, $id, $inclusive)->orderBy('created_at')->orderBy('id')->limit($limit));
    }

    /**
     * MySQL may scan from the very end of a conversation for a middle page.
     * A missing advisory index name is ignored, including on installations
     * where a host key already covered the lookup. FORCE INDEX would fail.
     *
     * @param  Builder<Message>  $window
     * @return Collection<int, Message>
     */
    private function page(Builder $window): Collection
    {
        $hint = $this->conversation::class === Conversation::class ? self::mysqlIndexHint($window) : '';

        return $hint === '' ? $window->get() : $window->get([$window->getConnection()->raw($hint.'*')]);
    }

    /**
     * The hint only names the default access path. Both identifiers must be
     * simple unqualified names since MySQL parses optimizer comments itself.
     *
     * @param  Builder<Message>  $query
     */
    public static function mysqlIndexHint(Builder $query, ?Builder $outer = null): string
    {
        $db = $query->getModel()->getConnection();
        if (! $db instanceof MySqlConnection || $db->getDriverName() !== 'mysql'
            || ($outer && $outer->getModel()->getConnection() !== $db)
            || $query->getModel()::class !== Message::class || $query->getQuery()->indexHint !== null) {
            return '';
        }

        $version = self::serverVersion($db, $outer ?? $query);
        $table = $db->getTablePrefix().$query->getModel()->getTable();
        $index = $db->getTablePrefix().Wirechat::formatTableName('messages_conv_date_idx');
        if (str_contains($version, 'MariaDB') || version_compare($version, '8.0.20', '<')
            || ! preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $table) || ! preg_match('/^[a-zA-Z0-9_]{1,63}$/D', $index)) {
            return '';
        }

        return "/*+ INDEX({$table} {$index}) */ ";
    }

    /** @return Builder<Message> */
    private function boundary(DateTimeInterface|string $at, int $id, string $direction, bool $inclusive = false): Builder
    {
        // The outer range gives the planner a starting point even with timestamp ties.
        return $this->conversation->messages()->getQuery()
            ->where('created_at', $direction.'=', $at)
            ->where(function (Builder $query) use ($at, $id, $direction, $inclusive) {
                $query->where('created_at', $direction, $at)
                    ->orWhere('id', $inclusive ? $direction.'=' : $direction, $id);
            });
    }

    /** @return list<string> */
    public static function relations(bool $reactions): array
    {
        return $reactions ? [...self::RELATIONS, 'reactions.participant.participantable'] : self::RELATIONS;
    }

    /**
     * @param  Collection<int, Message>  $messages
     * @param  array<int, string>  $relations
     * @param  Collection<array-key, Participant>|null  $directParticipants
     */
    public static function loadMissing(Collection $messages, array $relations, ?Collection $directParticipants = null): void
    {
        if ($messages->isEmpty()) {
            return;
        }

        $reactions = $relations === self::relations(true);
        if (! $reactions && $relations !== self::RELATIONS) {
            // A host component can supply its own constrained relation graph.
            $messages->loadMissing($relations);

            return;
        }

        // Load parent via its own relation (including trashed parents). Keep both
        // instances when a parent is also visible in the window. merge() would
        // discard one of them by key, leaving it to lazy-load in the view.
        $messages->loadMissing('parent');
        $all = $messages->concat($messages->pluck('parent')->filter());
        if ($directParticipants !== null) {
            Message::matchParticipants($all, $directParticipants);
        }
        if (! $reactions) {
            $all->loadMissing(['attachment', 'participant.participantable']);

            return;
        }

        $all->loadMissing(['attachment', 'participant']);
        $messages->loadMissing('reactions.participant');
        $reactors = $messages->pluck('reactions')->collapse()->pluck('participant');
        $participants = $all->pluck('participant')->concat($reactors)->filter();
        // A custom reaction may use a different participant class.
        foreach ($participants->groupBy(fn ($participant) => $participant::class) as $ofType) {
            (new Collection($ofType->all()))->loadMissing('participantable');
        }
    }
}
