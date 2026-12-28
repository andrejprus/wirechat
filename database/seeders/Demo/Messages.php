<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Message;

final class Messages
{
    private readonly Attachments $media;

    private readonly Dataset $s;

    private readonly array $emojis;

    private readonly int $maxLength;

    private readonly int $reference;

    private ?int $kitchen = null;

    /** @var array<string, array{string, int}> Latest project question per named group. */
    private array $chapterEnds = [];

    /** @param array<int,User> $users */
    public function __construct(private readonly Manifest $m, private readonly SocialGraph $graph, private readonly array $users, MediaLibrary $library)
    {
        $this->s = $m->spec;
        $this->media = new Attachments($m, $library);
        $panel = Wirechat::getPanel('chats');
        $this->emojis = $panel->getReactionEmojis();
        $this->maxLength = $panel->getMaxMessageLength();
        $this->reference = $this->s->reference->getTimestamp();
    }

    private function episodes(array $chats): Episodes
    {
        $urls = [];
        foreach ($chats['group/2']['links'] ?? [] as $type => $id) {
            $urls[$type] = $this->m->models['invite']->newQuery()->findOrFail($id)->url('chats');
        }

        $panel = Wirechat::getPanel('chats');

        return new Episodes($this->graph, $urls, $panel->hasVoiceMessages(), $this->media->hasVideoNote());
    }

    public function seed(array $chats, ?Closure $progress = null): void
    {
        $episodes = $this->episodes($chats);
        $existing = $this->m->records('message')->where('fixture', 'not like', 'story/%')->count();
        $counts = (new Timeline($this->s))->counts($existing);
        $done = $existing;
        foreach ($episodes->batches($chats, $counts) as $page => $batch) {
            $result = $this->m->checkpoint("history/{$page}", function () use ($batch, $episodes, $chats): array {
                $signature = hash_init('sha256');
                $saved = 0;
                foreach ($batch as $plan) {
                    $chat = $chats[$plan['key']];
                    $script = $episodes->script($plan, $chat);
                    $this->sign($signature, $plan, $script, $chat);
                    $this->episode($plan, $script, $chat);
                    $saved += count($script);
                }

                return ['messages' => $saved, 'signature' => hash_final($signature)];
            });
            $done += $result['messages'];
            $progress?->__invoke($done, $this->s->messages);
        }
    }

    private function sign(\HashContext $signature, array $plan, array $script, array $chat): void
    {
        hash_update($signature, json_encode([$plan['id'], $script, $chat['id'], $chat['members']], JSON_THROW_ON_ERROR));
    }

    /**
     * Replay only the affected episodes, with the original protected IDs.
     * A changed storyline or roster aborts the transaction before any insert.
     */
    public function replay(array $chats, array $missing): void
    {
        $episodes = $this->episodes($chats);
        $existing = $this->m->records('message')->where('fixture', 'not like', 'story/%')->count();
        $counts = (new Timeline($this->s))->counts($existing);
        $needed = [];
        foreach ($missing as $row) {
            $turn = explode('/by/', $row->fixture)[0];
            $id = substr($turn, 6, strrpos($turn, '/') - 6);
            $needed[$id][$turn][$row->fixture] = $row;
        }
        foreach ($episodes->batches($chats, $counts) as $page => $batch) {
            if (! array_intersect(array_column($batch, 'id'), array_keys($needed))) {
                continue;
            }
            $signature = hash_init('sha256');
            $matches = [];
            foreach ($batch as $plan) {
                $chat = $chats[$plan['key']];
                $script = $episodes->script($plan, $chat);
                $this->sign($signature, $plan, $script, $chat);
                if (isset($needed[$plan['id']])) {
                    $matches[] = [$plan, $script, $chat, $needed[$plan['id']]];
                    unset($needed[$plan['id']]);
                }
            }
            $result = $this->m->checkpoints()->where('step', "history/{$page}")->value('result');
            $expected = json_decode($result ?? '[]', true, flags: JSON_THROW_ON_ERROR)['signature'] ?? '';
            Dataset::ensure(hash_equals($expected, hash_final($signature)), "Changed inputs at history/{$page}. Refusing to rewrite history.");
            foreach ($matches as $match) {
                $this->episode(...$match);
            }
            if (! $needed) {
                return;
            }
        }
        Dataset::ensure(false, 'No original episode found for '.array_key_first($needed).'.');
    }

    /** Ordinary reply IDs live only within a single episode. */
    private function episode(array $plan, array $script, array $chat, ?array $repair = null): void
    {
        $ids = [];
        $members = $chat['members'];
        if ($repair !== null) {
            $prefix = 'story/'.$plan['id'].'/';
            $known = $this->m->records('message')->whereIn('fixture', array_map(fn ($i) => $prefix.$i, array_keys($script)))
                ->pluck('record_id', 'fixture');
            foreach (array_keys($script) as $i) {
                $ids[$i] = (int) $known[$prefix.$i];
            }
        }
        foreach ($script as $i => $line) {
            $key = 'story/'.$plan['id'].'/'.$i;
            if ($repair !== null && ! isset($repair[$key])) {
                continue;
            }
            $restore = $repair[$key] ?? null;
            $kind = $restore ? reset($restore)->kind : null;
            if ($kind === 'reaction') {
                $this->react($key, $line, $ids[$i], $members, $restore);

                continue;
            }
            if ($kind === 'attachment') {
                $original = $this->m->models['message']->newQueryWithoutScopes()->findOrFail($ids[$i]);
                $this->media->deliver($original, $key, $line['topic'], $line['media'], $restore[$key], $line['language']);

                continue;
            }
            $person = $line['person'];
            $body = $line['body'];
            $at = $line['at'];
            $timestamp = date('Y-m-d H:i:s', $at);
            $file = $line['media'];
            Dataset::ensure(isset($this->users[$person], $members[$person]) && $at <= $this->reference, "Invalid speaker or time at {$key}.");
            Dataset::ensure($file !== null ? $body === null : filled($body) && mb_strlen($body) <= $this->maxLength
                && mb_check_encoding($body, 'UTF-8'), "Invalid message at {$key}.");
            $parent = $line['reply'] === null ? null : $ids[$line['reply']];
            if (isset($line['followup'])) {
                // A resumed job may start after the previous question was committed.
                [$previous, $answerTo] = $this->chapterEnds[$plan['key']] ?? [null, null];
                $parent = $previous === $line['followup'] ? $answerTo : $this->m->joined('message')
                    ->where('ownership.fixture', 'story/'.$line['followup'])
                    ->where('item.conversation_id', $chat['id'])->value('item.id');
                Dataset::ensure((bool) $parent, "Missing project question for {$key}.");
            }
            if ($plan['key'] === 'private/1' && $plan['total'] > 3 && $plan['remaining'] === 0 && $i === 3
                && isset($line['highlight']) && $this->s->replies > 0) {
                $parent = $this->kitchen ?? $this->m->records('message')->where('fixture', 'story/private/1/0/1')->value('record_id');
                Dataset::ensure((bool) $parent, "Missing kitchen photo or caption for {$key}.");
            }
            $draft = $line['draft'] ?? $this->earlierDraft($key, $body);
            /** @var Message $message */
            $message = $this->m->models['message']->newInstance()->forceFill([
                'conversation_id' => $chat['id'], 'participant_id' => $members[$person],
                'reply_id' => $parent, 'body' => $draft ?? $body,
                'type' => $file !== null ? MessageType::ATTACHMENT : MessageType::TEXT,
                'created_at' => $timestamp, 'updated_at' => $timestamp,
            ]);
            // Saving is the package's single source of truth for encryption and URL detection.
            if ($kind === 'message') {
                $message->setAttribute('id', $ids[$i]);
            }
            Dataset::ensure($message->save(), "Unable to save {$key}.");
            if ($draft !== null && $at < $this->reference) {
                $when = min($this->reference, $at + 4 + $this->s->number("delay:{$key}", 62));
                Carbon::setTestNow(CarbonImmutable::createFromTimestamp($when));
                Dataset::ensure($message->editBody($body) && $message->isEdited(), "Editing failed at {$key}.");
            }
            Dataset::ensure($message->body === $body, "Content did not round-trip for {$key}.");
            if ($kind === 'message') {
                $this->m->refreshDigest('message', $message);

                continue;
            }
            $ids[$i] = $message->id;
            if ($key === 'story/private/1/0/1') {
                $this->kitchen = $message->id;
            }
            if ($plan['kind'] === 'group' && $i === 7 && array_key_exists(3, $plan['chapter'] ?? [])) {
                $this->chapterEnds[$plan['key']] = [$plan['id'].'/7', $message->id];
            }
            $this->m->own('message', $key, $message, $line['language']);
            if ($file !== null) {
                $this->media->deliver($message, $key, $line['topic'], $file, locale: $line['language']);
            }
            $this->react($key, $line, $message->id, $members);
        }
    }

    /** A shortened first draft or a missing letter, corrected by the message author. */
    private function earlierDraft(string $key, ?string $body): ?string
    {
        if ($body === null || $this->s->number("edit:{$key}", 100) >= 4
            || mb_strlen($body) < 20 || str_contains($body, '://')) {
            return null;
        }
        $parts = preg_split('/(?<=[.!?])\s+/u', $body, 2);
        if (count($parts) === 2 && mb_strlen($parts[0]) > 12) {
            return $parts[0];
        }
        $draft = preg_replace('/(\p{L}{3})\p{L}(\p{L}{2})/u', '$1$2', $body, 1);

        return $draft === $body ? null : $draft;
    }

    private function react(string $key, array $line, int $messageId, array $members, ?array $repair = null): void
    {
        $at = $line['at'];
        $density = $this->s->reactions;
        if ($density === 0 || count($members) < 2 || $at >= $this->reference
            || ($this->s->number("react:{$key}", 100) >= $density && ! (isset($line['highlight']) && $line['media']))) {
            return;
        }
        unset($members[$line['person']]);
        $people = array_keys($members);
        $popularity = $this->s->number("popular:{$key}", 100);
        $count = min(count($people), $popularity < 1 ? 9 : ($popularity < 12 ? 2 : 1));
        $start = $this->s->number("reactor:{$key}", count($people));
        for ($i = 0; $i < $count; $i++) {
            $other = $people[($start + $i) % count($people)];
            $fixture = "{$key}/by/{$other}";
            if ($repair !== null && ! isset($repair[$fixture])) {
                continue;
            }
            $time = min($this->reference, $at + 3 + $this->s->number("reacted:{$key}:{$i}", $i ? 1500 : 210));
            $emoji = $i === 0 ? $line['emoji'] : ['👍', '❤️', '😮', '🙏'][$i % 4];
            Dataset::ensure(in_array($emoji, $this->emojis, true), "Reaction not allowed in {$key}.");
            $changed = $i === 0 && $emoji !== '👍' && $time + 10 < $this->reference && $this->s->number("changed:{$key}", 50) === 0;
            $reaction = $this->m->models['reaction']->newInstance()->forceFill([
                'message_id' => $messageId, 'participant_id' => $members[$other],
                'emoji' => $changed ? '👍' : $emoji,
                'created_at' => date('Y-m-d H:i:s', $time), 'updated_at' => date('Y-m-d H:i:s', $time),
            ]);
            if ($repair !== null) {
                $reaction->setAttribute('id', $repair[$fixture]->record_id);
            }
            Dataset::ensure($reaction->save(), "Reaction failed at {$key}.");
            if ($changed) {
                $reaction->forceFill(['emoji' => $emoji, 'updated_at' => date('Y-m-d H:i:s', $time + 10)])->saveOrFail();
            }
            if ($repair === null) {
                $this->m->own('reaction', $fixture, $reaction);
            }
        }
    }
}
