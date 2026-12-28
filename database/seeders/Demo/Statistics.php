<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Settings\UserSettings;

/** Counts are from persisted rows on this connection, never from the plan. */
final class Statistics
{
    public static function databaseBytes(): int
    {
        return (int) DB::scalar('PRAGMA page_size') * (int) DB::scalar('PRAGMA page_count');
    }

    public static function collect(Manifest $m): array
    {
        $totals = [];
        foreach (Manifest::KINDS as $kind) {
            $totals[$kind] = $m->rows($kind)->count();
        }
        $conversations = $m->joined('conversation');
        $pairs = (clone $conversations)->where('item.type', ConversationType::PRIVATE)
            ->where('ownership.fixture', 'like', 'private/%')->count();
        $saved = (clone $conversations)->where('item.type', ConversationType::SELF)->count();
        $messages = $m->joined('message')->join($m->table('conversation').' as chat', 'chat.id', '=', 'item.conversation_id');
        $byKind = (clone $messages)->selectRaw('chat.type, count(*) as total, count(item.deleted_at) as deleted')
            ->groupBy('chat.type')->get()->keyBy('type');
        $overall = (clone $messages)->selectRaw("count(item.reply_id) as replies, min(item.created_at) as oldest, max(item.created_at) as latest,
                count(distinct date(item.created_at)) as dates, count(item.deleted_at) as deleted,
                sum(json_extract(item.meta, '$.edited_at') is not null) as edited, count(item.kept_at) as kept")
            ->first();
        $longest = (clone $messages)->where('chat.type', ConversationType::PRIVATE)->whereNull('item.deleted_at')
            ->groupBy('item.conversation_id')->selectRaw('count(*) as total')->orderByDesc('total')->first();
        $byType = $m->rows('message')->groupBy('type')->selectRaw('type, count(*) as total')->pluck('total', 'type')->all();
        $assets = $m->files()->where('fixture', 'not like', 'report/%')->where('fixture', '<>', 'access');
        $media = $m->rows('attachment')->where('attachable_type', $m->models['message']->getMorphClass())
            ->whereIn('attachable_id', $m->ids('message'))
            ->selectRaw('mime_type, count(*) as total')->groupBy('mime_type')->pluck('total', 'mime_type')->all();
        $pending = $m->rows('message_request')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all();
        $approved = 0;
        foreach ($m->checkpoints()->where('step', 'like', 'pairs/%')->cursor() as $page) {
            foreach (json_decode($page->result, true, flags: JSON_THROW_ON_ERROR) as $result) {
                $approved += (int) ($result['accepted'] ?? false);
            }
        }

        $byGroup = [];
        $groupTotals = (clone $messages)->where('chat.type', ConversationType::GROUP)
            ->selectRaw('item.conversation_id, count(*) as total, count(distinct item.participant_id) as writers,
                sum(item.reply_id is not null) as replies, count(item.deleted_at) as deleted')
            ->groupBy('item.conversation_id')->get()->keyBy('conversation_id');
        $members = $m->models['participant']->newQuery()->whereIn('id', $m->ids('participant'))
            ->whereIn('conversation_id', $m->rows('group')->select('conversation_id'));
        $active = (clone $members)->selectRaw('conversation_id, count(*) as total')
            ->groupBy('conversation_id')->pluck('total', 'conversation_id');
        $names = $m->rows('user')->pluck('name', 'id');
        $leaders = [];
        foreach ($members->whereIn('role', [ParticipantRole::OWNER, ParticipantRole::ADMIN])
            ->orderBy('id')->toBase()->cursor() as $person) {
            $leaders[$person->conversation_id][$person->role][] = $names[$person->participantable_id] ?? null;
        }
        $history = [];
        foreach ($m->checkpoints()->where('step', 'like', 'group/%')->cursor() as $entry) {
            $history[$entry->step] = json_decode($entry->result, true, flags: JSON_THROW_ON_ERROR)['history'];
        }
        foreach ($m->joined('group')->orderBy('item.id')->get(['item.*', 'ownership.fixture']) as $row) {
            $aggregate = $groupTotals[$row->conversation_id] ?? null;
            $byGroup[$row->fixture] = [
                'id' => $row->id, 'conversation' => $row->conversation_id, 'name' => $row->name,
                'active' => $active[$row->conversation_id] ?? 0, 'visibility' => $row->type,
                'owner' => $leaders[$row->conversation_id][ParticipantRole::OWNER->value][0] ?? null,
                'admins' => $leaders[$row->conversation_id][ParticipantRole::ADMIN->value] ?? [],
                'writers' => $aggregate->writers ?? 0, 'total' => $aggregate->total ?? 0, 'deleted' => $aggregate->deleted ?? 0,
                'replies' => $aggregate->replies ?? 0,
            ];
        }
        $settings = array_fill_keys(array_keys((new UserSettings)->toArray()), 0);
        foreach (array_chunk(Accounts::load($m), 250) as $batch) {
            foreach (Wirechat::settingsManager()->forMany($batch) as $effective) {
                foreach ($effective->toArray() as $flag => $enabled) {
                    $settings[$flag] += (int) $enabled;
                }
            }
        }

        return [
            'records' => $totals,
            'conversations' => ['ordinary_private' => $pairs, 'self' => $saved, 'pending' => $pending['pending'] ?? 0,
                'disappearing' => $m->rows('conversation')->whereNotNull('disappearing_started_at')->count()],
            'messages' => [
                'total' => $totals['message'], 'group' => $byKind['group']->total ?? 0,
                'private' => $byKind['private']->total ?? 0, 'saved' => $byKind['self']->total ?? 0,
                'ordinary_private' => (clone $messages)->where('chat.type', ConversationType::PRIVATE)
                    ->where('ownership.fixture', 'like', 'story/private/%')->count(),
                'longest_private' => $longest->total ?? 0, 'replies' => $overall->replies,
                'edits' => $overall->edited, 'deleted' => $overall->deleted, 'kept' => $overall->kept, 'types' => $byType,
                'reactions' => $totals['reaction'], 'earliest' => $overall->oldest, 'latest' => $overall->latest,
                'active_dates' => $overall->dates, 'days' => (int) CarbonImmutable::parse($overall->oldest)->startOfDay()
                    ->diffInDays(CarbonImmutable::parse($overall->latest)->startOfDay()) + 1,
                'languages' => (clone $messages)->groupBy('ownership.language')
                    ->selectRaw('ownership.language, count(*) as total')->pluck('total', 'language')->all(),
            ],
            'media' => [
                'portraits' => (clone $assets)->where('source', 'like', 'Portraits/%')->count(),
                'abstract_art' => (clone $assets)->where('source', 'like', 'generated/art/%')->count(),
                'covers' => (clone $assets)->where('fixture', 'like', 'cover/%')->count(),
                'pictures' => ($media['image/jpeg'] ?? 0) + ($media['image/webp'] ?? 0), 'videos' => $media['video/mp4'] ?? 0,
                'voice_messages' => $media['audio/mpeg'] ?? 0,
                'documents' => ($media['application/pdf'] ?? 0) + ($media['text/plain'] ?? 0),
                'by_mime' => $media, 'bytes' => (clone $assets)->sum('bytes'),
                'distinct_files' => (clone $assets)->distinct()->count('sha256'),
            ],
            'groups' => $byGroup, 'settings' => $settings, 'moderation' => array_filter($history),
            'last_seen' => $m->rows('presence')->selectRaw('visibility, count(*) as total')->groupBy('visibility')->pluck('total', 'visibility')->all(),
            'actions' => $m->rows('action')->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type')->all(),
            'join_requests' => $m->rows('join_request')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all(),
            'message_requests' => $pending + ['accepted_transitions' => $approved],
            'invitations' => (array) $m->rows('invite')->selectRaw(
                'count(*) as total, sum(is_primary) as primary_links, count(revoked_at) as revoked, sum(expires_at <= ?) as expired,
                sum("limit" is not null and usages = "limit") as exhausted, sum(usages) as uses', [$m->spec->reference])->first(),
            'database_bytes' => self::databaseBytes(),
        ];
    }
}
