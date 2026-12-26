<?php

namespace Wirechat\Wirechat\Tests\Performance\Schema;

use App\Models\User;
use Illuminate\Auth\RequestGuard;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;

/** Compare the real relation, list, history and unread paths with an authenticated reader. */
final class ConversationProbe
{
    public static function run(Connection $db, string $prefix, bool $uuid): array
    {
        $schema = $db->getSchemaBuilder();
        $schema->create('users', fn (Blueprint $table) => $table->id());
        $db->table('users')->insert([['id' => 11], ['id' => 12]]);
        $viewer = User::query()->findOrFail(12);
        app()->instance('auth', new RequestGuard(fn () => $viewer, Request::create('/')));
        $id = $uuid ? (new Conversation)->newUniqueId() : 2;
        $db->table($prefix.'conversations')->insert(['id' => $id, 'type' => 'group']);
        foreach ([11, 12] as $user) {
            $db->table($prefix.'participants')->insert([
                'id' => $user + 10, 'conversation_id' => $id, 'role' => 'participant',
                'participantable_id' => $user, 'participantable_type' => $viewer->getMorphClass(),
            ]);
        }
        foreach ([1 => '2026-03-02', 2 => '2026-03-02', 3 => '2026-03-01'] as $key => $date) {
            $db->table($prefix.'messages')->insert([
                'id' => $key, 'conversation_id' => $id, 'participant_id' => 21,
                'created_at' => $date.' 10:00:00',
            ]);
        }
        $cases = [];
        foreach (['tie' => [2, 3], 'hidden' => [1, 2], 'read' => [1, 1], 'cleared' => [null, 0]] as $stage => [$last, $unread]) {
            if ($stage === 'hidden') {
                $db->table($prefix.'actions')->insert([
                    'id' => 2, 'actionable_id' => 2, 'actionable_type' => (new Message)->getMorphClass(),
                    'actor_id' => 22, 'actor_type' => (new Participant)->getMorphClass(), 'type' => 'delete',
                ]);
            } elseif ($stage === 'read') {
                $db->table($prefix.'participants')->where('id', 22)->update(['conversation_read_at' => '2026-03-01 10:00:00']);
            } elseif ($stage === 'cleared') {
                $db->table($prefix.'participants')->where('id', 22)->update(['conversation_cleared_at' => '2026-03-02 10:00:00']);
            }

            $listed = Conversation::query()->withLastMessageId()->withUnreadCountFor($viewer)
                ->withUnreadExistsFor($viewer)->whereKey($id)->get();
            Conversation::loadLastMessages($listed);
            $chat = $listed->sole();
            $history = $chat->messages()->orderByDesc('created_at')->orderByDesc('id')->first();
            $eager = Conversation::query()->with('lastMessage')->findOrFail($id);
            $lazy = Conversation::query()->findOrFail($id);
            $latest = [
                'history' => $history?->getKey(), 'list' => $chat->lastMessage?->getKey(),
                'lazy' => $lazy->lastMessage?->getKey(), 'eager' => $eager->lastMessage?->getKey(),
            ];
            $counts = [
                'list' => (int) $chat->getAttribute('unread_messages_count'),
                'count' => $chat->getUnreadCountFor($viewer),
                'unread_messages' => $chat->unreadMessages($viewer)->count(),
                'total' => Conversation::getTotalUnreadCountFor($viewer),
            ];
            $exists = (bool) $chat->getAttribute('has_unread_messages');
            Fixture::check(array_all($latest, fn ($value) => $value === $last), 'Latest mismatch at '.$stage);
            Fixture::check(array_all($counts, fn ($value) => $value === $unread) && $exists === ($unread > 0), 'Unread mismatch at '.$stage);
            if ($last !== null) {
                Fixture::check($chat->lastMessage->participant->participantable->getKey() === 11, 'Wrong sender');
            }
            $cases[$stage] = ['latest' => $latest, 'unread' => $counts, 'exists' => $exists];
        }
        $schema->drop('users');

        return $cases;
    }
}
