<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Moderation\Removal;
use Illuminate\Database\Eloquent\Builder;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\Like;

/** Search conversation metadata. The message body is never part of this directory. */
final class ConversationDirectory
{
    public function query(User $viewer, string $needle): Builder
    {
        abort_unless($viewer->canAdminister('users.view'), 403);

        $query = Wirechat::conversationModelClass()::query()->withoutGlobalScopes();
        if ($needle === '') {
            return $query;
        }

        if (preg_match('/^#?([0-9]+)$/D', $needle, $number)) {
            return $query->whereKey($number[1]);
        }

        $user = new User;
        $users = User::query()->where(static function (Builder $match) use ($user, $needle): void {
            $match->scopes(['nameOrEmailContains' => [$needle]]);
            $username = str_starts_with($needle, '@') ? substr($needle, 1) : $needle;
            if ($username !== '') {
                $user->applyWirechatUsernameSearch($match, $username);
            }
        });

        // Subqueries keep a chat with several matching members on a single row,
        // and a type or date filter still applies to both kinds of match.
        $members = self::members()->whereIn('participantable_id', $users->select($user->getQualifiedKeyName()));

        return $query->where(static function (Builder $chats) use ($members, $needle, $viewer): void {
            $key = $chats->getModel()->getQualifiedKeyName();
            $chats->whereIn($key, $members->select('conversation_id'));
            if ($viewer->canAdminister('groups.view')) {
                $groups = Wirechat::groupModelClass()::query()->whereKeyNot(Removal::held('group'))
                    ->where(static fn (Builder $name) => Like::orWhereContains($name, 'name', $needle));
                $chats->orWhereIn($key, $groups->select('conversation_id'));
            }
        });
    }

    /** Search and row counts use the same participant identities. */
    public static function members(): Builder
    {
        return Wirechat::participantModelClass()::query()->withoutGlobalScopes()
            ->where('participantable_type', (new User)->getMorphClass());
    }
}
