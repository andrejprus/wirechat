<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Throwable;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Facades\WirechatEncryption;
use Wirechat\Wirechat\Queries\MessageHistory;

/** Read the persisted history via the package without retaining any decrypted transcript. */
final readonly class HistoryChecks
{
    public function __construct(private Manifest $m) {}

    public function validate(): array
    {
        $m = $this->m;
        $reference = $m->spec->reference->toDateTimeString();
        $messages = $m->joined('message')
            ->leftJoin($m->table('participant').' as author', 'author.id', '=', 'item.participant_id')
            ->leftJoin($m->table('conversation').' as chat', 'chat.id', '=', 'item.conversation_id')
            ->leftJoin($m->table('message').' as parent', 'parent.id', '=', 'item.reply_id')
            ->leftJoin($m->table('attachment').' as file', function ($join) use ($m): void {
                $join->on('file.attachable_id', '=', 'item.id')->where('file.attachable_type', $m->models['message']->getMorphClass());
            });
        // Strict ordering by creation and ID is a topological ordering of the reply graph.
        $invalid = $messages->where(function ($bad) use ($reference): void {
            $bad->whereNull('chat.id')->orWhereNull('author.id')->orWhereColumn('author.conversation_id', '<>', 'chat.id')
                ->orWhereColumn('item.created_at', '<', 'author.created_at')
                ->orWhereColumn('item.created_at', '<', 'chat.created_at')
                ->orWhereColumn('item.created_at', '>=', 'author.exited_at')
                ->orWhere('item.created_at', '>', $reference)
                ->orWhereColumn('item.kept_at', '<', 'item.created_at')
                ->orWhereColumn('item.kept_at', '>', 'item.updated_at')
                ->orWhere('item.kept_at', '>', $reference)
                ->orWhereColumn('item.deleted_at', '<', 'item.created_at')
                ->orWhere('item.deleted_at', '>', $reference)
                ->orWhere(function ($quote): void {
                    $quote->whereNotNull('item.reply_id')->where(function ($bad): void {
                        $bad->whereNull('parent.id')->orWhereColumn('parent.conversation_id', '<>', 'item.conversation_id')
                            ->orWhereColumn('parent.created_at', '>', 'item.created_at')
                            ->orWhereColumn('parent.id', '>=', 'item.id');
                    });
                })
                ->orWhere(fn ($q) => $q->where('item.type', MessageType::ATTACHMENT)->whereNull('file.id'))
                ->orWhere(fn ($q) => $q->where('item.type', '<>', MessageType::ATTACHMENT)->whereNotNull('file.id'))
                ->orWhere(fn ($q) => $q->whereNotNull('chat.disappearing_started_at')
                    ->whereColumn('item.created_at', '>', 'chat.disappearing_started_at')
                    ->whereNull('item.kept_at')->whereRaw('unixepoch(item.created_at) + chat.disappearing_duration <= unixepoch(?)', [$reference]));
        })->first(['ownership.fixture', 'item.id']);
        $this->absent($invalid, 'Invalid author, upload, time, expiry or reply');

        $invalid = $m->joined('reaction')->leftJoin($m->table('message').' as msg', 'msg.id', '=', 'item.message_id')
            ->leftJoin($m->table('participant').' as actor', 'actor.id', '=', 'item.participant_id')
            ->where(function ($bad) use ($reference): void {
                $bad->whereNull('msg.id')->orWhereNull('actor.id')->orWhereColumn('actor.conversation_id', '<>', 'msg.conversation_id')
                    ->orWhereColumn('item.created_at', '<=', 'msg.created_at')->orWhereColumn('item.created_at', '<', 'actor.created_at')
                    ->orWhereColumn('item.created_at', '>=', 'actor.exited_at')->orWhereColumn('item.created_at', '>', 'msg.deleted_at')
                    ->orWhere('item.updated_at', '>', $reference)->orWhereNotIn('item.emoji', Wirechat::getPanel('chats')->getReactionEmojis());
            })->first(['ownership.fixture', 'item.id']);
        $this->absent($invalid, 'Invalid reaction');

        $removed = $m->rows('action')->where('actionable_type', $m->models['participant']->getMorphClass())
            ->where('type', 'removed-by-admin')->pluck('created_at', 'actionable_id');
        foreach (['message', 'reaction'] as $kind) {
            foreach ($removed as $id => $date) {
                $this->absent($m->joined($kind)->where('item.participant_id', $id)->where('item.created_at', '>=', $date)
                    ->first(['ownership.fixture', 'item.id']), 'Activity after removal');
            }
        }

        $encrypted = $decoded = 0;
        $enabled = WirechatEncryption::isEnabled();
        $max = Wirechat::getPanel('chats')->getMaxMessageLength();
        $source = $m->joined('message')->select('item.*', 'ownership.fixture as wc_fixture');
        foreach ($source->cursor() as $row) {
            $key = $row->wc_fixture.' (#'.$row->id.')';
            try {
                $message = $m->models['message']->newFromBuilder((array) $row);
                $body = $message->body;
                $type = $message->type;
            } catch (Throwable) {
                throw new InvalidArgumentException("Unreadable message or metadata at {$key}.");
            }

            if ($type === MessageType::ATTACHMENT) {
                Dataset::ensure($body === null, "Unexpected attachment body at {$key}.");

                continue;
            }

            $locked = WirechatEncryption::isEncrypted($row->body);
            $decoded++;
            $encrypted += (int) $locked;
            Dataset::ensure((! $enabled || $locked) && filled($body) && ! WirechatEncryption::isEncrypted($body)
                && mb_check_encoding($body, 'UTF-8') && mb_strlen($body) <= $max, "Invalid body or encryption at {$key}.");
            Dataset::ensure(Wirechat::containsLink(trim($body)) === $message->isLink(), "Incorrect URL detection at {$key}.");
            if ($message->isEdited()) {
                $edited = CarbonImmutable::parse($message->meta['edited_at']);
                Dataset::ensure($edited->greaterThan($message->created_at) && $edited->lessThanOrEqualTo($m->spec->reference)
                    && $edited->lessThanOrEqualTo($message->updated_at), "Invalid edit timestamp at {$key}.");
            }
        }

        return ['encryption_enabled' => $enabled, 'encrypted' => $encrypted, 'decoded' => $decoded];
    }

    /** Check every inbox, including the other side of a cleared or reopened private chat. */
    public function projections(array $users): int
    {
        $guard = auth()->guard();
        $previous = $guard->user();
        $m = $this->m;
        try {
            foreach ($users as $number => $user) {
                $guard->setUser($user);
                $total = 0;
                $list = $m->models['conversation']->newQuery()->whereIn('id', $m->ids('conversation'))
                    ->whereHas('participants', fn ($query) => $query->whereParticipantable($user))
                    ->withUnreadCountFor($user)->withUnreadExistsFor($user);
                foreach ($list->toBase()->cursor() as $row) {
                    if ((bool) $row->unread_messages_count !== (bool) $row->has_unread_messages) {
                        $key = $m->records('conversation')->where('record_id', $row->id)->value('fixture');
                        throw new InvalidArgumentException("Invalid badge for person/{$number} in {$key} (#{$row->id}).");
                    }
                    $total += (int) $row->unread_messages_count;
                }
                Dataset::ensure($total === $m->models['conversation']::getTotalUnreadCountFor($user),
                    "Incorrect inbox total for person/{$number} (#{$user->id}).");
            }

            return count($users);
        } finally {
            $previous ? $guard->setUser($previous) : $guard->forgetUser();
        }
    }

    /** Compare list projections to the individual conversation API as the demo account. */
    public function inbox(User $user, bool $initial): array
    {
        $guard = auth()->guard();
        $previous = $guard->user();
        try {
            $guard->setUser($user);
            $m = $this->m;
            $keys = $m->records('conversation')->pluck('fixture', 'record_id');
            $conversations = $m->models['conversation']->newQuery()->whereIn('id', $m->ids('conversation'))
                ->whereHas('participants', fn ($query) => $query->whereParticipantable($user))
                ->withLastMessageId()->withUnreadCountFor($user)->withUnreadExistsFor($user)
                ->orderByDesc('updated_at')->orderByDesc('id')->get();
            $counts = [];
            $last = null;
            foreach ($conversations as $chat) {
                $key = $keys[$chat->getKey()];
                $count = $chat->getUnreadCountFor($user);
                $counts[$key] = $count;
                Dataset::ensure($count === (int) $chat->unread_messages_count && (bool) $count === (bool) $chat->has_unread_messages,
                    "Incorrect unread badge for {$key} (#{$chat->id}).");
                if ($initial && $m->spec->profile === 'standard' && $m->spec->originalSize() && $m->spec->read === 72 && isset(States::INBOX[$key])) {
                    Dataset::ensure($count === States::INBOX[$key], "Unexpected opening unread count {$count} for {$key} (#{$chat->id}).");
                }
                $latest = $chat->messages()->orderByDesc('created_at')->orderByDesc('id')->first();
                Dataset::ensure($latest && $latest->getKey() === $chat->wirechat_last_message_id
                    && $latest->created_at->equalTo($chat->updated_at) && (! $last || $last >= $latest->created_at),
                    "Preview or ordering mismatch for {$key} (#{$chat->id}).");
                $last = $latest->created_at;
                if ($key === 'private/1' || $key === 'group/1') {
                    $history = new MessageHistory($chat);
                    $page = $history->olderPage($latest->created_at, $latest->id, 10);
                    $old = $page->sortBy('created_at')->first();
                    Dataset::ensure($old && $history->newerPage($old->created_at, $old->id, 12)->contains('id', $latest->id),
                        "Pagination mismatch for {$key} (#{$chat->id}).");
                }
            }
            $total = $m->models['conversation']::getTotalUnreadCountFor($user);
            Dataset::ensure(array_sum($counts) === $total, 'The total unread count disagrees with the demo inbox.');

            return ['total' => $total, 'counts' => $counts];
        } finally {
            $previous ? $guard->setUser($previous) : $guard->forgetUser();
        }
    }

    private function absent(?object $bad, string $reason): void
    {
        if ($bad) {
            Dataset::ensure(false, "{$reason} at {$bad->fixture} (#{$bad->id}).");
        }
    }
}
