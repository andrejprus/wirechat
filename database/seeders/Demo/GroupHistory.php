<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Enums\GroupPermission;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Participant;

final readonly class GroupHistory
{
    /** @param array<int,User> $users */
    public function __construct(private Manifest $m, private array $users, private Attachments $media) {}

    public function create(int $index, array $plan): array
    {
        ['topic' => $topic, 'owner' => $owner, 'members' => $members, 'admins' => $admins] = $plan;
        $s = $this->m->spec;
        $base = $s->reference->subDays($s->days + 12)->subMinutes($s->number("opened:{$index}", 1440));
        Carbon::setTestNow($base);
        $host = $this->users[$owner];
        $chat = $host->createGroup(Communities::name($index), Communities::TOPICS[$topic][6]);
        $group = $chat->group;
        $group->setRelation('conversation', $chat);
        // An open discussion can switch to announcements after its recorded history.
        $group->forceFill([...Communities::flags($topic), GroupPermission::SEND_MESSAGES->value => true])->saveOrFail();
        $key = "group/{$index}";
        $this->m->own('conversation', $key, $chat);
        $this->m->own('group', $key, $group);
        $member = $chat->participant($host);
        $this->m->own('participant', "{$key}/{$owner}", $member);
        $slots = [$owner => $member->id];
        if ($s->media) {
            $this->media->cover($group, $index, $topic);
        }

        Carbon::setTestNow($base->addMinutes(15));
        $links = $this->invitations($group, $host, $key);
        $ordinary = array_values(array_diff($members, [$owner], $admins));
        foreach (array_values(array_diff($members, [$owner])) as $offset => $n) {
            $at = $base->addHours(4)->addMinutes(60 * $offset + $s->number("minute:{$index}:{$n}", 31));
            $invite = match ($offset) {
                0 => $links['one'],
                1 => $links['week'],
                default => $links['primary'],
            };
            $participant = $this->join($chat, $host, $n, $invite, $at, "{$key}/{$n}");
            if (in_array($n, $admins, true)) {
                Carbon::setTestNow($at->addMinutes(35));
                $participant->forceFill(['role' => ParticipantRole::ADMIN])->saveOrFail();
            }
            $slots[$n] = $participant->id;
            $this->m->own('participant', "{$key}/{$n}", $participant);
        }
        Carbon::setTestNow($base->addDays(6));
        $links['revoked']->revoke();
        $outsiders = array_values(array_diff(array_keys($this->users), $members));
        $history = [];
        if ($s->moderation && $index <= 2 && count($members) < 100) {
            [$history, $outsiders] = $this->moderate($chat, $host, $key, $links['primary'], $base->addDays(7), $outsiders, $ordinary);
        }
        if ($group->requiresInviteApproval()) {
            $this->applications($group, $host, $key, $links['primary'], $outsiders);
        }

        return [
            'id' => $chat->getKey(), 'topic' => $topic, 'members' => $slots, 'history' => $history,
            'links' => array_map(fn ($invite) => $invite->id, $links),
        ];
    }

    private function invitations(Group $group, User $host, string $key): array
    {
        $at = $this->m->spec->reference;
        $links = [];
        foreach ([
            'primary' => [null, null, null],
            'one' => ['Для коллеги', 1, null],
            'week' => ['Ближайшая встреча', 10, $at->addWeek()],
            'expired' => ['Прошлая встреча', null, $at->subDay()],
            'revoked' => ['Первая рассылка', null, null],
        ] as $name => [$label, $limit, $expires]) {
            $link = $group->inviteLinks()->create([
                'panel_id' => 'chats', 'created_by_type' => $host->getMorphClass(), 'created_by_id' => $host->getKey(),
                'name' => $label, 'token' => Wirechat::inviteModelClass()::generateToken(), 'is_primary' => $name === 'primary',
                'limit' => $limit, 'expires_at' => $expires,
            ]);
            $this->m->own('invite', "{$key}/{$name}", $link);
            $links[$name] = $link;
        }

        return $links;
    }

    private function join(Conversation $chat, User $host, int $n, Invite $invite, CarbonImmutable $at, string $key): Participant
    {
        Carbon::setTestNow($at);
        $user = $this->users[$n];
        if ($chat->group->requiresInviteApproval()) {
            $request = $chat->group->requestToJoin($user, $invite);
            $this->m->own('join_request', $key, $request);
            Carbon::setTestNow($at->addMinutes(12));

            return $chat->join($user, $host);
        }

        // A self-initiated join is also valid for people who disallow direct additions.
        $member = $chat->join($user);
        $invite->markUsed();

        return $member;
    }

    private function applications(Group $group, User $host, string $key, Invite $invite, array $outsiders): void
    {
        $s = $this->m->spec;
        foreach (array_slice($outsiders, 0, 7) as $offset => $id) {
            $user = $this->users[$id];
            $at = $s->reference->subHours(40 - $offset * 6)->subMinutes($s->number("apply:{$key}:{$id}", 45));
            Carbon::setTestNow($at);
            $request = $group->requestToJoin($user, $invite);
            $this->m->own('join_request', "{$key}/apply/{$id}", $request);
            if ($offset < 3) {
                Carbon::setTestNow($at->addMinutes(38));
                $group->dismissPendingJoinRequest($user, $host);
            }
            if ($offset === 0) {
                Carbon::setTestNow($at->addDay());
                $again = $group->requestToJoin($user, $invite);
                $this->m->own('join_request', "{$key}/again/{$id}", $again);
            }
        }
    }

    /** Exercise real transitions. Wirechat exposes a block as a ban. */
    private function moderate(Conversation $chat, User $host, string $key, Invite $link, CarbonImmutable $at, array $outsiders, array $ordinary): array
    {
        $history = [];
        $language = ($this->m->spec->locales['ru'] ?? 0) > 0 ? 'ru' : $this->m->spec->locale("departure/{$key}");
        $farewells = match ($language) {
            'en' => ['exit' => 'Moving away next week. Thanks for all the help!', 'removed' => 'Sorry, I posted the same invitation twice.', 'banned' => 'I shared the ad under the other thread as well.'],
            'lt' => ['exit' => 'Kraustausi į kitą miestą. Ačiū už pagalbą!', 'removed' => 'Atsiprašau, kvietimą įkėliau du kartus.', 'banned' => 'Skelbimą įkėliau ir kitoje temoje.'],
            'uk' => ['exit' => 'Переїжджаю до іншого міста. Дякую за допомогу!', 'removed' => 'Перепрошую, двічі надіслано те саме запрошення.', 'banned' => 'Моя реклама є також в іншій темі.'],
            'pl' => ['exit' => 'Przeprowadzam się do innego miasta. Dzięki za pomoc!', 'removed' => 'Przepraszam za podwójne zaproszenie.', 'banned' => 'Moje ogłoszenie jest też w drugim wątku.'],
            default => [
                'exit' => $key === 'group/1' ? 'Переезжаю в другой город. Спасибо всем за компанию, ещё увидимся!' : 'Беру паузу в разработке. Спасибо за помощь с очередями!',
                'removed' => $key === 'group/1' ? 'Кажется, приглашение ушло дважды. Уберу повтор.' : 'Уже вижу объявление про вакансию в соседней теме. Удалю дубль.',
                'banned' => $key === 'group/1' ? 'Объявления здесь тоже нельзя? Загляну в правила.' : 'Да, ту же ссылку на курс оставляю под каждой темой.',
            ],
        };
        foreach ($farewells as $action => $text) {
            $id = array_shift($outsiders);
            if ($id === null) {
                break;
            }
            $at = $at->addHours(2);
            $participant = $this->join($chat, $host, $id, $link, $at, "{$key}/previous/{$id}");
            $this->m->own('participant', "{$key}/previous/{$id}", $participant);
            Carbon::setTestNow($at->addMinutes(34));
            $message = $chat->messages()->create(['participant_id' => $participant->id, 'body' => $text]);
            $this->m->own('message', "{$key}/departure/{$id}", $message, $language);
            Carbon::setTestNow($at->addMinutes(58));
            match ($action) {
                'exit' => $participant->exitConversation(),
                'removed' => $participant->removeByAdmin($host),
                'banned' => $key === 'group/1' ? $participant->banByAdmin($host) : $participant->blockByAdmin($host),
            };
            foreach ($participant->actions()->get() as $row) {
                $this->m->own('action', "{$key}/{$id}/{$row->type->value}", $row);
            }
            $history[$action] = $id;
        }

        if ($ordinary) {
            $id = end($ordinary);
            $at = $at->addHours(10);
            Carbon::setTestNow($at);
            $member = $chat->participant($this->users[$id]);
            $member->forceFill(['role' => ParticipantRole::ADMIN])->saveOrFail();
            Carbon::setTestNow($at->addHour());
            $member->forceFill(['role' => ParticipantRole::PARTICIPANT])->saveOrFail();
            $history['promotion_then_demotion'] = $id;
            Carbon::setTestNow($at->addHours(3));
            $key === 'group/1' ? $member->banByAdmin($host) : $member->blockByAdmin($host);
            Dataset::ensure($member->isBlockedByAdmin(), "Ban failed in {$key}.");
            Carbon::setTestNow($at->addHours(4));
            $key === 'group/1' ? $member->liftBanByAdmin() : $member->liftBlockByAdmin();
            $restored = $this->join($chat, $host, $id, $link, $at->addDay(), "{$key}/return/{$id}");
            Dataset::ensure(! $restored->hasExited() && ! $restored->isBannedByAdmin(), "Rejoin failed in {$key}.");
            $history['ban_lifted_and_rejoined'] = $id;
        }

        return [$history, $outsiders];
    }
}
