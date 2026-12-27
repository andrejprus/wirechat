<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Tests;

use Database\Seeders\Demo\Dataset;
use Database\Seeders\Demo\Manifest;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Enums\MessageType;

/**
 * Quality measurements for the isolated STANDARD test only. Keep hashes and
 * aggregates, never transcripts, invitation codes or unencrypted body logs.
 */
final class ContentAudit
{
    private const array TERMS = [
        'Laravel performance', 'Livewire hydration', 'Вильнюс вечером', 'Поездка в Италию', 'Ремонт кухни', 'Бруно',
        'Фотопрогулка', 'Продам кресло', 'Искусственный интеллект', 'Тракай', 'Senamiestis', 'Kelionė', 'Database optimization',
    ];

    public static function run(Manifest $m): array
    {
        $phrases = array_fill_keys(self::TERMS, 0);
        $lengths = $fingerprints = $long = $templates = $episodes = $chats = $times = $hours = [];
        $sold = $multiline = $nonempty = $longest = $crossEpisode = $photoReplies = $parents = 0;
        $threads = $parentTypes = $sale = $activity = $attachments = $repeats = $bookmarks = [];
        $perConversation = $longPerConversation = $firstLines = [];
        $toEdited = $toDeleted = $oldestReply = 0;
        $people = $m->records('user')->pluck('fixture', 'record_id');
        $writers = $m->rows('participant')->pluck('participantable_id', 'id');
        $sources = $m->files()->where('fixture', 'like', 'story/%')->pluck('source', 'fixture');
        $seen = $savedNotes = $projects = [];
        $messages = $m->joined('message')->orderBy('item.id')->select('item.*', 'ownership.fixture as wc_key');
        foreach ($messages->cursor() as $row) {
            $key = $row->wc_key;
            $message = $m->models['message']->newFromBuilder((array) $row);
            $person = $people[$writers[$row->participant_id]];
            $clock = $message->created_at->setTimezone('Europe/Vilnius');
            self::tally($hours, $clock->hour);
            self::tally($times, $row->created_at);
            $chat = $episode = '';
            $scope = 'introduction';
            if (str_starts_with($key, 'story/')) {
                [, $scope, $id, $number, $turn] = explode('/', $key);
                $chat = "{$scope}/{$id}";
                $episode = "{$chat}/{$number}";
                self::tally($chats, $chat);
                if ($chat === 'group/10' || $chat === 'private/2') {
                    $sale[$chat][(int) $turn] = $clock->timestamp;
                }
            }
            $seen[$row->id] = [$episode, $key, $message->type->value, $message->isEdited(), $row->deleted_at, $clock->timestamp, $person];
            self::tally($activity, $person);
            if ($row->reply_id) {
                [$sourceEpisode, $original, $type, $edited, $deleted, $at, $author] = $seen[$row->reply_id];
                self::tally($parentTypes, $type);
                $toEdited += (int) $edited;
                $toDeleted += (int) ($deleted !== null);
                $oldestReply = max($oldestReply, $clock->timestamp - $at);
                $parents++;
                $crossEpisode += (int) ($sourceEpisode !== $episode);
                $photoReplies += (int) str_ends_with($sources[$original] ?? '', '.jpg');
                if ($sourceEpisode !== $episode && $scope === 'group') {
                    $last = $projects[$chat] ?? [];
                    Dataset::ensure($person !== $author && $clock->timestamp - $at > 7 * 86400
                        && $key === "story/{$episode}/0" && $original === "story/{$sourceEpisode}/7"
                        && str_starts_with($sourceEpisode, $chat.'/') && (! $last || end($last) === $sourceEpisode),
                        "Unexpected project reply {$key} to {$original}.");
                    $projects[$chat][] = $episode;
                } else {
                    Dataset::ensure($sourceEpisode === $episode || ($chat === 'private/1' && $original === 'story/private/1/0/1'),
                        "Unexpected story link at {$key}.");
                }
            }

            $body = $message->body;
            if ($message->type === MessageType::ATTACHMENT) {
                if ($episode !== '') {
                    $threads[$episode][] = $sources[$key];
                    self::tally($attachments, $scope);
                    // The six named pet portraits in the public group are
                    // always posted by the same fictional owners.
                    if ($chat === 'group/6' && preg_match('~^(?:Scenes|Albums)/6/([1-69])\.jpg$~', $sources[$key], $photo)) {
                        $owner = [1 => 19, 15, 8, 24, 31, 28, 9 => 19][(int) $photo[1]];
                        Dataset::ensure($person === 'person/'.$owner, "Pet ownership mismatch at {$key}.");
                    }
                }

                continue;
            }

            Dataset::ensure(! preg_match('/lorem ipsum|^message \d+$|^test message$|<script|\{[^\n]+~[^}]+\}/iu', $body),
                "Unexpanded template or unsupported text at {$key}.");
            if (str_contains($body, 'Кресло продано')) {
                $sold++;
                Dataset::ensure($person === 'person/16' && $chat === 'group/10', "Seller mismatch at {$key}.");
            }
            if (str_contains($body, 'Бруно сегодня решил')) {
                Dataset::ensure($person === 'person/19', "Pet ownership mismatch at {$key}.");
            }
            foreach (self::TERMS as $term) {
                $phrases[$term] += (int) str_contains($body, $term);
            }
            $nonempty++;
            $length = mb_strlen($body);
            $longest = max($longest, $length);
            $multiline += (int) str_contains($body, "\n");
            $bucket = match (true) {
                $length <= 15 => '1-15', $length <= 45 => '16-45', $length <= 90 => '46-90',
                $length <= 160 => '91-160', default => '161+',
            };
            self::tally($lengths, $bucket);
            $hash = hash('xxh128', $body);
            if ($chat !== '') {
                self::tally($perConversation, $chat.'/'.$hash);
                if ($length >= 100) {
                    self::tally($longPerConversation, $chat.'/'.$hash);
                }
                if ((int) $turn === 0) {
                    self::tally($firstLines, $chat.'/'.$hash);
                }
            }
            if ($scope === 'self') {
                self::tally($savedNotes, $chat.'/'.$hash);
            }
            if (isset($fingerprints[$hash])) {
                self::tally($repeats, $bucket);
            }
            self::tally($fingerprints, $hash);
            if ($chat === 'self/1') {
                foreach (['laravel.com/docs', 'livewire.laravel.com', 'tailwindcss.com', 'alpinejs.dev', 'vite.dev', 'www.php.net'] as $site) {
                    if (str_contains($body, 'https://'.$site)) {
                        $bookmarks[$site] = true;
                    }
                }
            }
            if ($length >= 100) {
                self::tally($long, $hash);
            }
            if ($length > 45) {
                $text = preg_replace('/[\p{P}\p{N}\p{S}\s]+/u', ' ', mb_strtolower($body));
                self::tally($templates, hash('xxh128', $text));
            }
            if ($episode !== '') {
                $threads[$episode][] = $hash;
            }
        }
        $totalEpisodes = 0;
        $firstRepeat = null;
        foreach ($threads as $fixture => $thread) {
            if (count($thread) === 8) {
                $totalEpisodes++;
                $hash = hash('xxh128', implode('|', $thread));
                if (isset($episodes[$hash])) {
                    $firstRepeat ??= "The whole episode story/{$fixture} repeats story/{$episodes[$hash]}.";
                }
                $episodes[$hash] = $fixture;
            }
        }
        $groups = array_filter($chats, fn ($key) => str_starts_with($key, 'group/'), ARRAY_FILTER_USE_KEY);
        $private = array_filter($chats, fn ($key) => str_starts_with($key, 'private/'), ARRAY_FILTER_USE_KEY);
        $longThreads = count(array_filter($chats, fn ($total) => $total >= 100));
        $reactions = $m->rows('reaction')->count();
        $uploads = $m->files()->where('fixture', 'like', 'story/%')->count();
        $listing = $sale['group/10'];
        $negotiation = $sale['private/2'];
        Dataset::ensure($listing[4] < $negotiation[0] && $listing[5] > $negotiation[0]
            && $negotiation[7] < $listing[7], 'The marketplace post, receipt and sale are out of sequence.');
        $pairs = $m->joined('conversation')->where('ownership.fixture', 'like', 'private/%')->select('item.id');
        $contacts = $m->models['participant']->newQuery()->whereIn('conversation_id', $pairs)
            ->selectRaw('participantable_id, count(*) as total')->groupBy('participantable_id')->pluck('total', 'participantable_id');
        $main = $people->search('person/1');
        $pending = $m->rows('message_request')->where('status', MessageRequestStatus::PENDING);
        $mainParticipants = $m->models['participant']->newQuery()->whereIn('id', $m->ids('participant'))
            ->where('participantable_id', $main)->select('id');
        $mainMessages = $m->rows('message')->whereIn('participant_id', $mainParticipants);
        $primary = [
            'pairs' => $contacts[$main],
            'incoming' => (clone $pending)->where('recipient_id', $main)->count(),
            'outgoing' => (clone $pending)->where('sender_id', $main)->count(),
            'sent' => (clone $mainMessages)->count(),
            'sent_attachments' => (clone $mainMessages)->where('type', MessageType::ATTACHMENT)->count(),
            'sent_replies' => (clone $mainMessages)->whereNotNull('reply_id')->count(),
            'reactions' => $m->rows('reaction')->whereIn('participant_id', $mainParticipants)->count(),
        ];
        Dataset::ensure($contacts->count() === $m->spec->users && $contacts->min() >= 2 && $primary['pairs'] >= 35
            && $primary['incoming'] >= 2 && min($primary) > 0, 'Primary persona or social graph is incomplete.');
        $quality = [
            'primary' => $primary, 'fewest_contacts' => $contacts->min(),
            'authors' => count($activity), 'min_sent' => min($activity), 'max_sent' => max($activity),
            'attachment_chats' => $attachments, 'replies_to' => $parentTypes,
            'to_edits' => $toEdited, 'to_deleted' => $toDeleted, 'longest_reply_gap' => $oldestReply,
            'emojis' => $m->rows('reaction')->selectRaw('emoji, count(*) as total')->groupBy('emoji')->pluck('total', 'emoji')->all(),
            'groups' => $groups, 'private' => count($private), 'long_threads' => $longThreads,
            'reply_pairs' => $parents, 'distant' => $crossEpisode, 'photo_replies' => $photoReplies,
            'project_replies' => array_map('count', $projects),
            'reactions' => $reactions, 'uploads' => $uploads, 'lengths' => $lengths,
            'nonempty_bodies' => $nonempty, 'multiline' => $multiline, 'longest' => $longest,
            'bodies_repeated' => $nonempty - count($fingerprints), 'repeats_by_length' => $repeats,
            'official_bookmarks' => count($bookmarks),
            'repeated_notes_per_person' => array_sum($savedNotes) - count($savedNotes),
            'long_bodies' => array_sum($long), 'long_repeated' => array_sum($long) - count($long),
            'normalized_over_45' => array_sum($templates), 'normalized_repeated' => array_sum($templates) - count($templates),
            'repeated_within_chat' => array_sum($perConversation) - count($perConversation),
            'long_repeated_within_chat' => array_sum($longPerConversation) - count($longPerConversation),
            'repeated_openings_within_chat' => array_sum($firstLines) - count($firstLines),
            'episodes' => $totalEpisodes, 'repeated_sequences' => $totalEpisodes - count($episodes),
            'timestamps' => count($times), 'max_same_second' => max($times), 'hours' => $hours,
            'search_terms' => $phrases, 'chair_sales' => $sold,
        ];
        Dataset::ensure(count($groups) === 10 && min($groups) >= 100 && count($private) >= 25 && $longThreads >= 10
            && $parents >= 50 && $reactions >= 50 && $uploads >= 50, 'Insufficient content sample.');
        Dataset::ensure(count($bookmarks) === 6 && $sold === 1 && $crossEpisode === 51 && $photoReplies > 0 && min($phrases) >= 1
            && count($projects) === 10 && array_unique(array_map('count', array_values($projects))) === [5],
            'Missing linked story or search scenario. '.json_encode($quality, JSON_UNESCAPED_UNICODE));
        Dataset::ensure(count($activity) === $m->spec->users, 'Some users have no authored messages.');
        Dataset::ensure($toDeleted && $toEdited && count($parentTypes) === 3, 'Missing quoted message types, edits or deletions.');
        Dataset::ensure($quality['repeated_sequences'] === 0, $firstRepeat ?? 'A conversation was duplicated.');
        Dataset::ensure($quality['long_repeated'] < 0.1 * $quality['long_bodies'],
            "Repeated long messages: {$quality['long_repeated']} out of {$quality['long_bodies']}.");

        return $quality;
    }

    private static function tally(array &$map, string|int $key): void
    {
        $map[$key] = ($map[$key] ?? 0) + 1;
    }
}
