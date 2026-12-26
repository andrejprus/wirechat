<?php

namespace Wirechat\Wirechat\Queries;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\MySqlConnection;
use PDO;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;

/** Each boundary starts with a fresh, scoped conversation relation. */
final readonly class MessageHistory
{
    private const array RELATIONS = ['participant.participantable', 'parent.participant.participantable', 'parent.attachment', 'attachment'];

    public function __construct(private Conversation $conversation) {}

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
    public static function mysqlIndexHint(Builder $query): string
    {
        $db = $query->getConnection();
        if (! $db instanceof MySqlConnection || $db->getDriverName() !== 'mysql'
            || $query->getModel()::class !== Message::class || $query->getQuery()->indexHint !== null) {
            return '';
        }

        $version = $db->getReadPdo()->getAttribute(PDO::ATTR_SERVER_VERSION);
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
