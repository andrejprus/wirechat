<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Enums\GroupPermission;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;

final readonly class States
{
    /** Exact incoming counts are translated into real read markers, never stored as counters. */
    public const array INBOX = [
        'group/1' => 1,
        'group/2' => 0,
        'private/1' => 3,
        'group/3' => 14,
        'group/4' => 50,
        'group/5' => 125,
        'group/7' => 12,
    ];

    /** @param array<int,User> $users */
    public function __construct(private Manifest $m, private SocialGraph $graph, private array $users) {}

    public function seed(array $chats): void
    {
        $this->m->checkpoint('visibility', fn () => $this->visibility($chats));

        foreach (array_chunk($chats, 25, true) as $page => $batch) {
            $this->m->checkpoint("markers/{$page}", function () use ($batch): void {
                $models = $this->m->models['conversation']->newQuery()->with('participants')
                    ->whereKey(array_column($batch, 'id'))->get()->keyBy('id');
                foreach ($batch as $key => $data) {
                    $this->markers($key, $models[$data['id']], $data['members']);
                }
            });
        }
    }

    private function visibility(array $chats): array
    {
        $events = [];
        $ref = $this->m->spec->reference;
        foreach ($this->graph->groups as $i => $plan) {
            if (Communities::flags($plan['topic'])[GroupPermission::SEND_MESSAGES->value]) {
                continue;
            }
            $chat = $this->find($chats["group/{$i}"]);
            $group = $chat->group;
            Carbon::setTestNow($ref->subSecond());
            $group->forceFill([GroupPermission::SEND_MESSAGES->value => false])->saveOrFail();
            $this->m->refreshDigest('group', $group);
            $events['posting_restricted'][] = $group->id;
        }

        foreach ([3 => 3600, 4 => 86400, 5 => 604800, 10 => 0] as $n => $period) {
            if (! isset($chats["private/{$n}"])) {
                continue;
            }
            $chat = $this->find($chats["private/{$n}"]);
            $tail = $chat->messages()->orderByDesc('created_at')->orderByDesc('id')->limit(9)->get();
            if ($tail->count() < 2) {
                continue;
            }
            $oldest = $tail->last()->created_at->toImmutable();
            $latest = $tail->first()->created_at->toImmutable();
            $activation = $oldest->max($ref->subSeconds(max($period, 3600) - 30))->min($latest->subSecond());
            Carbon::setTestNow($activation);
            $chat->turnOnDisappearing($period ?: 86400);
            if (! $period) {
                Carbon::setTestNow($latest);
                $chat->turnOffDisappearing();
            } else {
                // A kept message remains available when the application later expires the others.
                $kept = $tail->first(fn ($message) => $message->created_at > $activation && ! $message->isAttachment());
                if ($kept) {
                    // Keeping a corrected message must not rewind its last update past the edit.
                    Carbon::setTestNow($kept->updated_at->copy()->addSeconds(3)->min($ref));
                    $kept->forceFill(['kept_at' => now()])->saveOrFail();
                    $this->m->refreshDigest('message', $kept);
                    $events['kept'][] = $kept->id;
                }
            }
            $this->m->refreshDigest('conversation', $chat);
            $events['timers']["private/{$n}"] = $period;
        }

        foreach ([7 => 'clear', 8 => 'hidden', 9 => 'reopened'] as $n => $state) {
            $key = "private/{$n}";
            if (! isset($chats[$key])) {
                continue;
            }
            $chat = $this->find($chats[$key]);
            $person = $this->graph->pairs[$n]['b'];
            $member = $chat->participant($this->users[$person]);
            $latest = CarbonImmutable::parse($chat->messages()->max('created_at'));
            Carbon::setTestNow($state === 'reopened' ? $latest->subSeconds(15) : $latest->addSeconds(11)->min($ref));
            if ($state === 'clear') {
                $chat->clearFor($this->users[$person]);
            } else {
                $chat->deleteFor($this->users[$person]);
            }
            $this->m->refreshDigest('participant', $member->refresh());
            $events[$state] = [$chat->getKey(), $member->id];
        }

        if (isset($chats['private/6'])) {
            $chat = $this->find($chats['private/6']);
            $actor = $this->users[$this->graph->pairs[6]['b']];
            $message = $chat->messages()->where('type', MessageType::TEXT)->oldest('created_at')->firstOrFail();
            Carbon::setTestNow($message->created_at->copy()->addMinutes(2)->min($ref));
            $message->deleteFor($actor);
            $this->m->own('action', 'visibility/own', $message->actions()->firstOrFail());
            $events['deleted_for_me'] = $message->id;
        }

        if ($this->m->spec->replies > 0) {
            // Use an old text parent with a real, still-visible child. A parent
            // with an attachment would delete the file as part of this action.
            $chat = $this->find($chats['group/1']);
            $query = $chat->messages()->where('type', MessageType::TEXT)->whereHas('reply')
                ->where('created_at', '<', $ref->subHours(6));
            $parent = (clone $query)->whereHas('reactions')->oldest('created_at')->first()
                ?? $query->oldest('created_at')->first();
            if ($parent) {
                $author = $parent->participant->participantable;
                Carbon::setTestNow($ref->subSecond());
                $parent->deleteForEveryone($author);
                Dataset::ensure($parent->trashed(), 'Expected a retained deleted quote.');
                $this->m->refreshDigest('message', $parent);
                $events['deleted_parent'] = $parent->id;
            }
        }

        return $events;
    }

    private function find(array $chat): Conversation
    {
        return $this->m->models['conversation']->newQuery()->findOrFail($chat['id']);
    }

    /** At most 240 light rows are needed for even the busiest inbox. */
    private function markers(string $key, Conversation $chat, array $ids): void
    {
        $tail = $chat->messages()->orderByDesc('created_at')->orderByDesc('id')
            ->limit(240)->toBase()->get(['participant_id', 'created_at']);
        Dataset::ensure($tail->isNotEmpty(), "Empty timeline in {$key}.");
        $latest = strtotime($tail->first()->created_at);
        $clock = $this->m->spec->reference->getTimestamp();
        $chat->timestamps = false;
        $chat->forceFill(['updated_at' => $tail->first()->created_at])->saveOrFail();
        $members = $chat->participants->keyBy('id');
        foreach ($ids as $person => $id) {
            /** @var Participant $member */
            $member = $members[$id];
            $choice = $this->m->spec->number("opened:{$key}:{$person}", 100);
            $unread = $choice < $this->m->spec->read ? 0 : 1 + $this->m->spec->number("unread:{$key}:{$person}", 19);
            if ($person === 1 && $this->m->spec->read === 72) {
                $unread = self::INBOX[$key] ?? $unread;
            }
            if ($chat->isSelf() || $member->conversation_deleted_at || $member->conversation_cleared_at) {
                $unread = 0;
            }
            $read = min($clock, $latest + 1 + $this->m->spec->number("seen:{$key}:{$person}", 360));
            $lastSent = 0;
            if ($unread > 0) {
                foreach ($tail as $row) {
                    if ($row->participant_id === $id) {
                        $lastSent = max($lastSent, strtotime($row->created_at));

                        continue;
                    }
                    $read = strtotime($row->created_at) - 1;
                    if (--$unread === 0) {
                        break;
                    }
                }
            }
            $read = max($read, $member->created_at->getTimestamp());
            $active = max($read, $lastSent, $member->conversation_deleted_at?->getTimestamp() ?? 0,
                $member->conversation_cleared_at?->getTimestamp() ?? 0);
            $member->timestamps = false;
            $member->forceFill([
                'conversation_read_at' => date('Y-m-d H:i:s', $read),
                'last_active_at' => date('Y-m-d H:i:s', $active),
                'updated_at' => date('Y-m-d H:i:s', $active),
            ])->saveOrFail();
        }
    }
}
