<?php

namespace Wirechat\Wirechat\Tests\Support;

use App\Models\User;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Models\Conversation;

/** Same synthetic users, actions and measurement boundaries for benchmarks and budgets. */
final class ChatWorkloads
{
    public const array DATASETS = [
        'small' => ['privateChats' => 3, 'groups' => 1, 'groupSize' => 5, 'mainMembers' => 10, 'messages' => 60, 'pastMembers' => 3],
        'large' => ['privateChats' => 30, 'groups' => 10, 'groupSize' => 40, 'mainMembers' => 200, 'messages' => 300, 'pastMembers' => 30],
    ];

    private static function user(string $name): User
    {
        static $count = 0;
        $count++;

        return User::factory()->create(['name' => $name, 'email' => "perf{$count}@example.test"]);
    }

    private static function message(Conversation $conversation, int $participantId, Carbon $at, array $attributes = [])
    {
        return Wirechat::messageModelClass()::forceCreate($attributes + [
            'conversation_id' => $conversation->id,
            'participant_id' => $participantId,
            'body' => 'Message '.$at->toDateTimeString(),
            'type' => MessageType::TEXT,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    /**
     * The main group has four messages a day. Of every ten: one has an attachment,
     * one replies to the message before it, one replies to an attachment (a parent
     * without a body).
     */
    public static function seed(array $size): array
    {
        PerformanceFixtures::guard();
        Storage::fake(Wirechat::storage()->disk());
        testPanelProvider()->attachments()->groupInvitations()->deleteChatAction()->maxGroupMembers(500)->registerRoutes(true);
        // Queued jobs run in a worker: they are not part of the request.
        Queue::fake();

        fake()->seed(1234);
        Carbon::setTestNow('2026-06-30 12:00:00');

        $me = self::user('Perf Me');
        $people = collect(range(1, max($size['mainMembers'], $size['groupSize'], $size['privateChats'])))
            ->map(fn (int $i) => self::user("Person {$i}"));

        $private = null;

        foreach ($people->take($size['privateChats']) as $i => $peer) {
            Carbon::setTestNow(Carbon::parse('2026-06-01 10:00:00')->addMinutes($i));
            $conversation = $me->createConversationWith($peer);
            $mine = $conversation->participant($me)->id;
            $theirs = $conversation->participant($peer)->id;

            foreach (range(1, 12) as $n) {
                self::message($conversation, $n % 2 ? $mine : $theirs, Carbon::parse('2026-06-01 10:00:00')->addHours($n * 6)->addMinutes($i));
            }

            $private ??= $conversation;
        }

        foreach (range(1, $size['groups']) as $g) {
            Carbon::setTestNow(Carbon::parse('2026-06-10 10:00:00')->addMinutes($g));
            $group = $me->createGroup("Side group {$g}");

            foreach ($people->take($size['groupSize'] - 1) as $member) {
                $group->addParticipant($member);
            }

            self::message($group, $group->participant($me)->id, now());
        }

        Carbon::setTestNow('2026-05-01 10:00:00');
        $main = $me->createGroup('Main group');
        $participants = [$main->participant($me)->id];

        foreach ($people->take($size['mainMembers'] - 1) as $member) {
            $participants[] = $main->addParticipant($member)->id;
        }

        foreach (range(1, $size['pastMembers']) as $i) {
            $main->addParticipant(self::user("Past {$i}"))->removeByAdmin($me);
        }

        $start = Carbon::parse('2026-06-29 09:00:00')->subDays(intdiv($size['messages'], 4));
        $previous = $attachmentMessage = null;

        foreach (range(0, $size['messages'] - 1) as $n) {
            $at = $start->copy()->addDays(intdiv($n, 4))->addMinutes($n % 4);
            $sender = $participants[$n % min(count($participants), 7)];
            $attributes = match (true) {
                $n % 10 === 3 => ['body' => null, 'type' => MessageType::ATTACHMENT],
                $n % 10 === 5 && $previous !== null => ['reply_id' => $previous->id],
                $n % 10 === 7 && $attachmentMessage !== null => ['reply_id' => $attachmentMessage->id],
                default => [],
            };
            $previous = self::message($main, $sender, $at, $attributes);

            if ($n % 10 === 3) {
                $attachmentMessage = $previous;
                Storage::disk(Wirechat::storage()->disk())->put("attachments/perf-{$n}.txt", str_repeat('x', 1024));
                $previous->attachment()->create([
                    'file_path' => "attachments/perf-{$n}.txt",
                    'file_name' => "perf-{$n}.txt",
                    'original_name' => "perf-{$n}.txt",
                    'mime_type' => 'text/plain',
                    'url' => "/storage/attachments/perf-{$n}.txt",
                ]);
            }
        }

        // Only contacts can be added to a group while message requests are on.
        $newcomers = collect(range(1, 5))->map(fn (int $i) => self::user("Newcomer {$i}"));
        $newcomers->each(fn (User $user) => $me->createConversationWith($user));

        Carbon::setTestNow('2026-06-30 12:00:00');
        $main->touch();

        $invite = $main->group->inviteLinks()->create([
            'panel_id' => testPanelProvider()->getId(),
            'token' => str_repeat('p', 22),
            'created_by_id' => $me->getKey(),
            'created_by_type' => $me->getMorphClass(),
            'is_primary' => true,
        ]);

        return [
            'me' => $me,
            'private' => $private,
            'main' => $main->fresh(),
            'invite' => $invite,
            'outsider' => self::user('Outsider'),
            'newcomers' => $newcomers,
            'attachment' => $attachmentMessage->attachment,
        ];
    }

    public static function scenarios(array $data): array
    {
        ['me' => $me, 'private' => $private, 'main' => $main, 'invite' => $invite, 'outsider' => $outsider, 'newcomers' => $newcomers, 'attachment' => $attachment] = $data;

        $lastSeedId = $main->messages()->max('id');
        $nothing = fn () => null;
        $chats = fn () => Livewire::test(Chats::class);
        $group = fn () => Livewire::test(Chat::class, ['conversation' => $main->id]);
        $direct = fn () => Livewire::test(Chat::class, ['conversation' => $private->id]);
        $deep = function () use ($group) {
            $chat = $group();
            foreach (range(1, 3) as $i) {
                $chat->call('loadOlder');
            }

            return $chat;
        };
        $members = fn () => Livewire::test(Members::class, ['conversation' => $main]);
        $past = fn () => Livewire::test(PastMembers::class, ['conversation' => $main]);
        $add = function () use ($main, $newcomers) {
            $dialog = Livewire::test(AddMembers::class, ['conversation' => $main]);
            // Members are picked from search results.
            $dialog->set('search', 'Newcomer');
            foreach ($newcomers as $user) {
                $dialog->call('toggleMember', $user->getKey(), $user->getMorphClass());
            }

            expect($dialog->get('selectedMembers'))->toHaveCount(count($newcomers));

            return $dialog;
        };
        $refresh = fn (Testable $component) => $component->call('$refresh');

        return [
            'chat list: open' => [$me, $nothing, $chats],
            'chat list: refresh' => [$me, $chats, $refresh],
            'chat list: search' => [$me, $chats, fn ($c) => $c->set('search', 'Person 1')],
            'chat list: load more' => [$me, $chats, fn ($c) => $c->call('loadMore')],
            'private chat: open' => [$me, $nothing, $direct],
            'private chat: refresh' => [$me, $direct, $refresh],
            'group chat: open' => [$me, $nothing, $group],
            'group chat: refresh' => [$me, $group, $refresh],
            'group chat: send message' => [
                $me, fn () => $group()->set('body', 'Perf send'), fn ($c) => $c->call('sendMessage'),
                // Only synthetic messages created here, after the response. Do not
                // wrap the measured send in an outer transaction (after-commit hooks).
                fn () => $main->messages()->where('id', '>', $lastSeedId)->forceDelete(),
            ],
            'group chat: load older' => [$me, $group, fn ($c) => $c->call('loadOlder')],
            'group chat, 40 messages: refresh' => [$me, $deep, $refresh],
            'group chat: download attachment' => [$me, $group, fn ($c) => $c->call('download', encrypt($attachment->id))],
            'group info: open' => [$me, $nothing, fn () => Livewire::test(Info::class, ['conversation' => $main])],
            'members: open' => [$me, $nothing, $members],
            'members: refresh' => [$me, $members, $refresh],
            'members: search' => [$me, $members, fn ($c) => $c->set('search', 'Person 1')],
            'members: load more' => [$me, $members, fn ($c) => $c->call('loadMore')],
            'past members: open' => [$me, $nothing, $past],
            'past members: refresh' => [$me, $past, $refresh],
            'add members, 5 selected: refresh' => [$me, $add, $refresh],
            'invite dialog (lobby): open' => [$outsider, $nothing, fn () => Livewire::test(Lobby::class, ['token' => $invite->token, 'panel' => testPanelProvider()->getId()])],
            'invite page: GET' => [$outsider, $nothing, fn () => test()->get(testPanelProvider()->inviteRouteIfRegistered($invite->token))],
        ];
    }

    public static function once(User $actor, Closure $prepare, Closure $act, bool $profile = false): array
    {
        $probe = app(QueryProbe::class);
        // Search is remembered on remount. A measured search must not filter
        // the next preparation or the subsequent load-more scenario.
        session()->flush();
        test()->actingAs(User::query()->findOrFail($actor->getKey()));
        $state = $prepare();
        test()->actingAs(User::query()->findOrFail($actor->getKey()));

        return $probe->measure(fn () => $act($state), $profile);
    }
}
