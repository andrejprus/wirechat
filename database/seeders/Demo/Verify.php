<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Services\Account\ProfilePhoto;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\GroupPermission;
use Wirechat\Wirechat\Enums\JoinRequestStatus;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Support\Access;

final readonly class Verify
{
    private Dataset $s;

    public function __construct(private Manifest $m, private SocialGraph $graph)
    {
        $this->s = $m->spec;
    }

    public function run(bool $initial = true, ?array $statistics = null, bool $writingReports = false): array
    {
        $started = hrtime(true);
        $ownership = new Ownership($this->m);
        $ownership->checkRows();
        $ownership->checkFiles(writingReports: $writingReports);
        if (! $writingReports) {
            (new Reports($this->m))->verify();
        }
        $ownership->checkReferences();
        $ownership->checkSharedFiles();
        $stats = $statistics ?? Statistics::collect($this->m);
        $this->thresholds($stats);
        Accounts::verifyLogin($this->m);
        $users = Accounts::load($this->m);
        $this->profiles($users);
        LastSeenPreferences::verify($this->m, $users, $initial);
        $this->conversations($users, $stats, $initial);
        Carbon::withTestNow($this->s->reference, fn () => $this->requests($users, $stats['moderation']));
        $files = (new MediaChecks($this->m))->validate($users);
        $history = new HistoryChecks($this->m);
        $content = $history->validate();
        $inbox = $history->inbox($users[1], $initial);
        $inbox['checked_users'] = $history->projections($users);

        return [
            'valid' => true, 'seconds' => round((hrtime(true) - $started) / 1e9, 3),
            'checked_records' => $stats['records'], 'files' => $files, 'content' => $content, 'inbox' => $inbox,
        ];
    }

    private function thresholds(array $stats): void
    {
        $s = $this->s;
        $totals = $stats['records'];
        $history = $stats['messages'];
        $chats = $stats['conversations'];
        $media = $stats['media'];
        Dataset::ensure($totals['user'] === $s->users && $totals['profile'] === $s->users, 'Incomplete demo directory.');
        Dataset::ensure($totals['group'] === $s->groups && $chats['ordinary_private'] === $s->private
            && $chats['self'] === $s->saved && $totals['conversation'] === $s->groups + $s->private + $s->saved + $chats['pending'],
            'Conversation count or classification mismatch.');
        Dataset::ensure($history['total'] === $s->messages, "Expected {$s->messages} messages, found {$history['total']}.");
        Dataset::ensure($totals['invite'] === 5 * $s->groups && $totals['message_request'] === count($this->graph->requests), 'Incomplete invitations or requests.');
        Dataset::ensure($media['covers'] === ($s->media ? $s->groups : 0), 'Incomplete covers.');
        if ($s->profile !== 'standard' || ! $s->originalSize()) {
            return;
        }
        foreach ($stats['groups'] as $key => $group) {
            $topic = $this->graph->groups[(int) substr($key, 6)]['topic'];
            Dataset::ensure(Communities::TOPICS[$topic][5] <= $group['total'] - $group['deleted'], "Not enough visible messages in {$key}.");
        }
        Dataset::ensure($history['group'] >= 15000 && $history['ordinary_private'] >= 10000
            && $history['saved'] >= 500 && $history['longest_private'] >= 2000
            && $history['edits'] >= 500 && $history['days'] >= $s->days, 'STANDARD history thresholds failed.');
        Dataset::ensure(($s->reactions < 24 || $history['reactions'] >= 5000) && ($s->replies < 17 || $history['replies'] >= 3000),
            'Insufficient reactions or replies.');
        Dataset::ensure(! $s->media || ($media['portraits'] === 100 && $media['pictures'] >= 500
            && $media['documents'] >= 100 && $media['videos'] >= 50), 'STANDARD media thresholds failed.');
        Dataset::ensure($totals['join_request'] >= 50 && $totals['message_request'] >= 40 && $chats['disappearing'] >= 3, 'Incomplete request or timer coverage.');
    }

    /** @param array<int,User> $users */
    private function profiles(array $users): void
    {
        $directory = $this->graph->directory;
        $slugs = $addresses = [];
        foreach (array_chunk($users, 250, true) as $batch) {
            $settings = Wirechat::settingsManager()->forMany($batch);
            $profiles = $this->m->models['profile']->newQuery()->whereIn('user_id', array_column($batch, 'id'))->get()->keyBy('user_id');
            foreach ($batch as $number => $user) {
                $person = $directory->people[$number];
                $address = strtolower(trim($user->email));
                $profile = $profiles[$user->id] ?? null;
                $key = "person/{$number} (#{$user->id})";
                Dataset::ensure($user->name === $person['name'] && $address === $person['email']
                    && ! isset($addresses[$address]) && $user->hasVerifiedEmail() && $user->email_verified_at >= $user->created_at
                    && ! $user->isAdministrator() && $user->canAccessWirechatPanel(Wirechat::getPanel('chats'))
                    && password_get_info($user->getAuthPassword())['algo'] !== null, "Invalid identity or access at {$key}.");
                Dataset::ensure($profile && $profile->username === $person['username'] && ! isset($slugs[$profile->username])
                    && $profile->city === $person['city'] && $profile->occupation === $person['occupation']
                    && $profile->timezone === $person['timezone'] && $profile->locale === $person['locale']
                    && $profile->country_code === $person['country_code'] && $profile->bio === $person['bio']
                    && $profile->interests === array_map(trim(...), explode(',', $person['interests'])), "Incomplete profile for {$key}.");
                Dataset::ensure((ProfilePhoto::path($user) !== null) === $this->s->media, "Photo state mismatch for {$key}.");
                Dataset::ensure($settings[$user->getMorphClass().'|'.$user->getKey()]->toArray() === $directory->settings($number)->toArray(),
                    "Effective settings differ at {$key}.");
                $addresses[$address] = $slugs[$profile->username] = true;
            }
        }
    }

    private function conversations(array $users, array $stats, bool $initial): void
    {
        $s = $this->s;
        $degrees = array_fill_keys(array_keys($users), 0);
        $memberships = $seen = [];
        $fixture = $this->m->records('conversation')->pluck('fixture', 'record_id');
        $keys = [];
        foreach ($users as $n => $user) {
            $keys[$user->getKey()] = $n;
        }
        $upper = $initial ? $s->reference : now();
        $chats = $this->m->models['conversation']->newQuery()->whereIn('id', $this->m->ids('conversation'))
            ->with(['participants', 'group.cover'])->withLastMessageId()->lazyById(100);
        foreach ($chats as $chat) {
            $key = $fixture[$chat->getKey()];
            [$category, $index] = explode('/', $key);
            $n = (int) $index;
            $error = "{$key} (#{$chat->id})";
            $members = [];
            Dataset::ensure($chat->wirechat_last_message_id !== null && $chat->created_at <= $chat->updated_at
                && $chat->updated_at <= $upper, "Invalid preview or time in {$error}.");
            foreach ($chat->participants as $participant) {
                $person = $keys[$participant->participantable_id] ?? null;
                Dataset::ensure($person && $participant->participantable_type === $users[$person]->getMorphClass()
                    && ! isset($members[$person]) && $participant->created_at >= $users[$person]->email_verified_at
                    && $participant->created_at >= $chat->created_at && $participant->last_active_at <= $upper
                    && ($participant->conversation_read_at === null || ($participant->conversation_read_at >= $participant->created_at
                        && $participant->conversation_read_at <= $upper)), "Invalid membership #{$participant->id} in {$error}.");
                $members[$person] = $participant->role;
            }

            if ($category === 'group') {
                $plan = $this->graph->groups[$n];
                $this->group($chat, $key, $plan, $members, $users, $stats['moderation'][$key] ?? []);
                $memberships += $members;

                continue;
            }

            Dataset::ensure($chat->type === ($category === 'self' ? ConversationType::SELF : ConversationType::PRIVATE), "Incorrect type for {$error}.");
            if ($category === 'self') {
                Dataset::ensure(array_keys($members) === [$n], "Incorrect saved thread {$error}.");

                continue;
            }
            $data = $category === 'request' ? $this->graph->requests[$n] : $this->graph->pairs[$n];
            $a = $data['a'];
            $b = $data['b'];
            $pair = min($a, $b).'-'.max($a, $b);
            Dataset::ensure(! isset($seen[$pair]), "Duplicate pair in {$error}.");
            $seen[$pair] = true;
            if ($category === 'request') {
                Dataset::ensure(! $data['dismissed'] && array_keys($members) === [$a], "Invalid first contact {$error}.");

                continue;
            }
            Dataset::ensure(count($members) === 2 && isset($members[$a], $members[$b]), "Incorrect peers in {$error}.");
            $degrees[$a]++;
            $degrees[$b]++;
        }

        Dataset::ensure(count($memberships) === $s->users, 'A demo user has no active group.');
        if ($s->profile === 'standard' && $s->originalSize()) {
            Dataset::ensure(min($degrees) >= 2 && $degrees[1] >= 35, 'Insufficient individual contacts.');
        }
    }

    private function group(Conversation $chat, string $key, array $plan, array $members, array $users, array $history): void
    {
        $group = $chat->group;
        $topic = $plan['topic'];
        $index = (int) substr($key, 6);
        Dataset::ensure($chat->isGroup() && $group && $group->name === Communities::name($index)
            && $group->description === Communities::TOPICS[$topic][6]
            && count($members) === count($plan['members']) && ! array_diff($plan['members'], array_keys($members))
            && filled($group->coverImageUrl()) === $this->s->media, "Invalid group or members in {$key} (#{$chat->id}).");
        $permissions = [
            'type' => $group->type,
            GroupPermission::SEND_MESSAGES->value => $group->allowsMembersToSendMessages(),
            GroupPermission::ADD_OTHERS->value => $group->allowsMembersToAddOthers(),
            GroupPermission::INVITE_VIA_LINK->value => $group->allowsMembersToInviteOthersViaLink(),
            GroupPermission::EDIT_GROUP_INFO->value => $group->allowsMembersToEditGroupInfo(),
            GroupPermission::APPROVE_NEW_MEMBERS->value => $group->requiresInviteApproval(),
        ];
        foreach (Communities::flags($topic) as $flag => $value) {
            Dataset::ensure($value === $permissions[$flag], "Permission {$flag} differs for {$key} (#{$group->id}).");
        }
        foreach ($members as $id => $role) {
            $expected = $id === $plan['owner'] ? ParticipantRole::OWNER
                : (in_array($id, $plan['admins'], true) ? ParticipantRole::ADMIN : ParticipantRole::PARTICIPANT);
            Dataset::ensure($role === $expected, "Incorrect role in {$key} for person/{$id}.");
        }
        foreach (['exit', 'removed', 'banned'] as $event) {
            if (isset($history[$event])) {
                $person = $users[$history[$event]];
                $member = $chat->participant($person, true);
                $flag = match ($event) {
                    'exit' => $member?->hasExited(),
                    'removed' => $member?->isRemovedByAdmin(),
                    'banned' => $member?->isBannedByAdmin(),
                };
                Dataset::ensure($flag && ! Access::viewChat($person, $chat), "Invalid {$event} in {$key} for user #{$person->id}.");
            }
        }
    }

    private function requests(array $users, array $moderation): void
    {
        $m = $this->m;
        $userIds = array_fill_keys(array_column($users, 'id'), true);
        $type = $users[1]->getMorphClass();
        $groups = $m->records('group')->pluck('fixture', 'record_id');
        $groupIds = $m->rows('group')->pluck('conversation_id', 'id');
        $links = $m->models['invite']->newQuery()->whereIn('id', $m->ids('invite'))->get()->keyBy('id');
        $linkKeys = $m->records('invite')->pluck('fixture', 'record_id');
        $uses = [];
        foreach ($links as $link) {
            $key = $groups[$link->inviteable_id] ?? '';
            $plan = $this->graph->groups[(int) substr($key, 6)] ?? null;
            $fixture = $linkKeys[$link->id];
            $variant = basename($fixture);
            $transitions = array_intersect(['exit', 'removed', 'banned', 'ban_lifted_and_rejoined'], array_keys($moderation[$key] ?? []));
            $joined = count($plan['members'] ?? []) - 1;
            $expected = match ($variant) {
                'one' => (int) ($joined >= 1),
                'week' => (int) ($joined >= 2),
                'primary' => max(0, $joined - 2) + count($transitions),
                'expired', 'revoked' => 0,
                default => -1,
            };
            Dataset::ensure(dirname($fixture) === $key && $link->usages === $expected
                && (bool) $link->is_primary === ($variant === 'primary')
                && $link->isExpired() === ($variant === 'expired') && ($link->revoked_at !== null) === ($variant === 'revoked')
                && $link->hasReachedUsageLimit() === ($variant === 'one' && $expected === 1)
                && $link->isActive() === (in_array($variant, ['primary', 'week'], true) || ($variant === 'one' && ! $expected)),
                "Unexpected usage or status at {$fixture} (#{$link->id}).");
            Dataset::ensure($plan && $link->inviteable_type === $m->models['group']->getMorphClass()
                && $link->created_by_type === $type && $link->created_by_id === $users[$plan['owner']]->id
                && $link->panel_id === 'chats' && filled($link->token) && filled($link->url('chats'))
                && ($link->expires_at === null || $link->expires_at > $link->created_at)
                && ($link->revoked_at === null || $link->revoked_at >= $link->created_at)
                && ($link->limit === null || $link->limit >= $link->usages)
                && ($link->usages > 0) === ($link->last_used_at !== null)
                && (! $link->last_used_at || ($link->last_used_at >= $link->created_at && $link->last_used_at <= $this->s->reference)),
                "Invalid invitation #{$link->id} at {$key}.");
        }

        $active = $historical = [];
        foreach ($m->rows('participant')->select('conversation_id', 'participantable_id')->cursor() as $member) {
            $historical[$member->conversation_id][$member->participantable_id] = true;
        }
        foreach ($m->models['participant']->newQuery()->whereIn('id', $m->ids('participant'))->toBase()->cursor() as $member) {
            $active[$member->conversation_id][$member->participantable_id] = $member->role;
        }
        foreach ($m->models['join_request']->newQuery()->whereIn('id', $m->ids('join_request'))->cursor() as $request) {
            $group = $request->joinable_id;
            $key = $groups[$group] ?? '';
            $invite = $links[$request->invite_id] ?? null;
            $members = $active[$groupIds[$group] ?? ''] ?? [];
            $pending = $request->status === JoinRequestStatus::PENDING;
            Dataset::ensure($invite && $invite->inviteable_id === $group && $request->requester_type === $type
                && $request->joinable_type === $m->models['group']->getMorphClass()
                && isset($userIds[$request->requester_id]) && $request->created_at >= $invite->created_at
                && $request->created_at <= $this->s->reference && $request->reviewed_at <= $this->s->reference
                && ($pending ? ! isset($members[$request->requester_id]) && $request->reviewed_at === null
                    : $request->reviewed_by_type === $type && $request->reviewed_at > $request->created_at
                    && in_array($members[$request->reviewed_by_id] ?? null, [ParticipantRole::OWNER->value, ParticipantRole::ADMIN->value], true)),
                "Invalid join request #{$request->id} for {$key}.");
            if ($request->status === JoinRequestStatus::ACCEPTED) {
                Dataset::ensure(isset($historical[$groupIds[$group]][$request->requester_id]),
                    "Approved request #{$request->id} without membership at {$key}.");
                $uses[$invite->id] = ($uses[$invite->id] ?? 0) + 1;
            }
        }
        foreach ($uses as $id => $count) {
            Dataset::ensure($links[$id]->usages === $count, "Usage mismatch for invitation #{$id}.");
        }

        $panel = Wirechat::getPanel('chats');
        $requests = $m->records('message_request')->pluck('fixture', 'record_id');
        foreach ($m->models['message_request']->newQuery()->whereIn('id', $m->ids('message_request'))->with('conversation')->get() as $request) {
            $key = $requests[$request->getKey()];
            $plan = $this->graph->requests[(int) substr($key, 8)];
            $valid = $request->sender_type === $type && $request->recipient_type === $type
                && $request->sender_id === $users[$plan['a']]->id && $request->recipient_id === $users[$plan['b']]->id;
            if ($plan['dismissed']) {
                $valid = $valid && $request->status === MessageRequestStatus::DISMISSED && $request->conversation_id === null
                    && $request->reviewed_by_id === $request->recipient_id && $request->reviewed_at > $request->created_at;
            } else {
                $chat = $request->conversation;
                $valid = $valid && $chat && $request->status === MessageRequestStatus::PENDING
                    && $request->usedPendingMessages() === $chat->messages()->count()
                    && $request->usedPendingMessages() <= $chat->pendingMessageLimit($panel)
                    && $chat->hidesAttachmentsFrom($users[$plan['b']], $panel);
            }
            Dataset::ensure($valid, "Invalid message request at {$key} (#{$request->id}).");
        }
    }
}
