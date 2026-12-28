<?php

namespace App\Services\Admin;

use App\Admin\RoleAssignment;
use App\Models\User;
use App\Moderation\Removal;
use App\Moderation\Report;
use App\Moderation\Restriction;
use App\Moderation\SignIn;
use App\Services\Account\ProfileDetails;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\Like;

/** The accounts an administrator looks through, and the numbers shown beside them. */
class UserDirectory
{
    public const array SORTS = ['newest', 'oldest', 'name', 'seen', 'messages', 'files'];

    public const array STATUSES = ['active', 'blocked', 'limited', 'unverified', 'binned'];

    /** @param array<string, string> $filters only values the caller has checked */
    public function query(string $needle, array $filters, string $sort): Builder
    {
        $cases = static fn (?bool $blocking) => Restriction::query()->scopes(['active'])->where('subject_type', 'user')
            ->when($blocking !== null, static fn (Builder $query) => $query->whereIn('type', $blocking ? Restriction::BLOCKING : array_diff(Restriction::TYPES, Restriction::BLOCKING)))
            ->select('subject_id');
        $value = static fn (string $name): string => $filters[$name] ?? '';
        $profiles = ProfileDetails::available();

        $query = User::query()
            ->when($needle !== '', fn (Builder $users) => $users->where(function (Builder $match) use ($needle): void {
                Like::orWhereContains($match, 'name', $needle);
                Like::orWhereContains($match, 'email', $needle);
                (new User)->applyWirechatUsernameSearch($match, $needle);

                if (ctype_digit($needle)) {
                    $match->orWhere('users.id', (int) $needle);
                }
            }));

        match ($value('status')) {
            'active' => $query->whereNotNull('email_verified_at')->whereNotIn('users.id', $cases(null)),
            'blocked' => $query->whereIn('users.id', $cases(true)),
            'limited' => $query->whereIn('users.id', $cases(false)),
            'unverified' => $query->whereNull('email_verified_at'),
            'binned' => $query->whereIn('users.id', Removal::held('user')),
            default => null,
        };

        $role = $value('role');
        $query->when($role === 'owner', static fn (Builder $users) => $users->whereIn('email', (array) config('admin.emails', [])))
            ->when(ctype_digit($role), static fn (Builder $users) => $users->whereIn('users.id', RoleAssignment::query()->scopes(['current'])->where('role_id', (int) $role)->select('user_id')))
            ->when($value('verified') !== '', static fn (Builder $users) => $value('verified') === 'yes' ? $users->whereNotNull('email_verified_at') : $users->whereNull('email_verified_at'))
            ->when($profiles && $value('country') !== '', static fn (Builder $users) => $users->whereHas('profile', static fn (Builder $profile) => $profile->where('country_code', $value('country'))))
            ->when($profiles && $value('language') !== '', static fn (Builder $users) => $users->whereHas('profile', static fn (Builder $profile) => $profile->where('locale', $value('language'))))
            ->when($value('from') !== '', static fn (Builder $users) => $users->where('users.created_at', '>=', $value('from').' 00:00:00'))
            ->when($value('to') !== '', static fn (Builder $users) => $users->where('users.created_at', '<=', $value('to').' 23:59:59'))
            ->when($value('complaints') === 'yes', static fn (Builder $users) => $users->whereIn('users.id', Report::query()->whereNotNull('reported_user_id')->select('reported_user_id')))
            ->when($value('restrictions') === 'yes', static fn (Builder $users) => $users->whereIn('users.id', $cases(null)));

        if (($days = (int) $value('inactive')) > 0) {
            $since = now()->subDays($days);
            $query->where('users.created_at', '<', $since)
                ->whereNotIn('users.id', SignIn::query()->where('succeeded', true)->whereNotNull('user_id')->where('created_at', '>=', $since)->select('user_id'))
                ->whereNotIn('users.id', DB::table(Wirechat::formatTableName('presences'))->where('owner_type', (new User)->getMorphClass())->where('last_seen_at', '>=', $since)->select('owner_id'));
        }

        match ($sort) {
            'oldest' => $query->oldest('users.id'),
            'name' => $query->orderBy('name')->orderBy('users.id'),
            'seen' => $query->orderByDesc(SignIn::query()->selectRaw('max(created_at)')->where('succeeded', true)->whereColumn('user_id', 'users.id'))->latest('users.id'),
            'messages' => $query->orderByDesc($this->sentBy()->selectRaw('count(*)'))->latest('users.id'),
            'files' => $query->orderByDesc($this->filesBy()->selectRaw("coalesce(sum(json_extract(file.meta, '$.size')), 0)"))->latest('users.id'),
            default => $query->latest('users.id'),
        };

        return $query;
    }

    /**
     * The numbers of one page of accounts, with one query each.
     *
     * @param  list<int>  $ids
     * @return array{profiles: Collection<array-key, covariant \stdClass>, seen: Collection<array-key, covariant mixed>, chats: Collection<array-key, covariant mixed>, groups: Collection<array-key, covariant mixed>, messages: Collection<array-key, covariant mixed>, bytes: Collection<array-key, covariant mixed>, complaints: Collection<array-key, covariant mixed>, violations: Collection<array-key, covariant mixed>}
     */
    public function numbers(array $ids): array
    {
        $participant = new (Wirechat::participantModelClass());
        $conversation = new (Wirechat::conversationModelClass());
        $message = new (Wirechat::messageModelClass());
        $attachment = new (Wirechat::attachmentModelClass());
        $members = $participant->getTable();

        $memberships = fn () => $participant->getConnection()->table($members)
            ->where("{$members}.participantable_type", (new User)->getMorphClass())
            ->whereIn("{$members}.participantable_id", $ids)
            ->groupBy("{$members}.participantable_id");
        // The model's own scopes leave out those who left or were removed by an administrator.
        $current = fn () => Wirechat::participantModelClass()::query()
            ->where("{$members}.participantable_type", (new User)->getMorphClass())
            ->whereIn("{$members}.participantable_id", $ids)
            ->toBase()->groupBy("{$members}.participantable_id");
        $chats = fn (bool $groups) => $current()
            ->join($conversation->getTable().' as chat', 'chat.id', '=', "{$members}.conversation_id")
            ->where('chat.type', $groups ? '=' : '!=', 'group')
            ->selectRaw("{$members}.participantable_id as id, count(*) as total")->pluck('total', 'id');
        $sent = fn () => $memberships()->join($message->getTable().' as message', 'message.participant_id', '=', "{$members}.id")->whereNull('message.deleted_at');

        return [
            'profiles' => ProfileDetails::available()
                ? (new User)->profile()->getRelated()->newQuery()->whereIn('user_id', $ids)->toBase()->get(['user_id', 'username', 'country_code', 'locale'])->keyBy('user_id')
                : collect(),
            'seen' => SignIn::query()->where('succeeded', true)->whereIn('user_id', $ids)->toBase()->groupBy('user_id')->selectRaw('user_id, max(created_at) as at')->pluck('at', 'user_id'),
            'chats' => $chats(false),
            'groups' => $chats(true),
            'messages' => $sent()->selectRaw("{$members}.participantable_id as id, count(*) as total")->pluck('total', 'id'),
            'bytes' => $sent()->join($attachment->getTable().' as file', static fn ($join) => $join->on('file.attachable_id', '=', 'message.id')->where('file.attachable_type', $message->getMorphClass()))
                ->selectRaw("{$members}.participantable_id as id, sum(json_extract(file.meta, '$.size')) as total")->pluck('total', 'id'),
            'complaints' => Report::query()->whereIn('reported_user_id', $ids)->toBase()->groupBy('reported_user_id')->selectRaw('reported_user_id as id, count(*) as total')->pluck('total', 'id'),
            'violations' => Restriction::query()->where('subject_type', 'user')->whereIn('subject_id', $ids)->whereNotIn('type', ['password', 'email'])
                ->toBase()->groupBy('subject_id')->selectRaw('subject_id as id, count(*) as total')->pluck('total', 'id'),
        ];
    }

    /** When each account was last here: its presence, else its last sign-in. */
    public function lastActive(User $user): ?string
    {
        $seen = DB::table(Wirechat::formatTableName('presences'))->where('owner_type', $user->getMorphClass())->where('owner_id', $user->getKey())->value('last_seen_at');

        return $seen ?? SignIn::query()->where('succeeded', true)->where('user_id', $user->getKey())->max('created_at');
    }

    /** @return array<string, array{int, int}> kind of file => count and bytes */
    public function filesByKind(User $user): array
    {
        return $this->filesBy($user->getKey())
            ->selectRaw("case when file.mime_type like 'image/%' then 'images' when file.mime_type like 'video/%' then 'videos' when file.mime_type like 'audio/%' then 'audio' else 'documents' end as kind, count(*) as total, coalesce(sum(json_extract(file.meta, '$.size')), 0) as bytes")
            ->groupBy('kind')->get()->mapWithKeys(static fn (object $row): array => [$row->kind => [(int) $row->total, (int) $row->bytes]])->all();
    }

    /** The messages of one account, or, without an id, of the account of the outer query. */
    private function sentBy(int|string|null $user = null): QueryBuilder
    {
        $message = new (Wirechat::messageModelClass());
        $participant = new (Wirechat::participantModelClass());

        return DB::table($message->getTable().' as message')
            ->join($participant->getTable().' as member', 'member.id', '=', 'message.participant_id')
            ->where('member.participantable_type', (new User)->getMorphClass())
            ->when($user === null, static fn (QueryBuilder $query) => $query->whereColumn('member.participantable_id', 'users.id'), static fn (QueryBuilder $query) => $query->where('member.participantable_id', $user))
            ->whereNull('message.deleted_at');
    }

    private function filesBy(int|string|null $user = null): QueryBuilder
    {
        $attachment = new (Wirechat::attachmentModelClass());

        return $this->sentBy($user)->join($attachment->getTable().' as file', static fn ($join) => $join->on('file.attachable_id', '=', 'message.id')
            ->where('file.attachable_type', (new (Wirechat::messageModelClass()))->getMorphClass()));
    }
}
