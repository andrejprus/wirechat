<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Moderation\Restriction;
use App\Moderation\SignIn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\Like;

/** The accounts an administrator looks through, and the numbers shown beside them. */
class UserDirectory
{
    public const array SORTS = ['newest', 'oldest', 'name', 'seen'];

    public const array FILTERS = ['all', 'blocked', 'limited', 'unverified', 'administrators'];

    public const array PAGE_SIZES = [20, 50, 100];

    /** @return Builder<User> */
    public function query(string $needle, string $filter, string $sort): Builder
    {
        $cases = static fn (bool $blocking) => Restriction::query()->scopes(['active'])->where('subject_type', 'user')
            ->whereIn('type', $blocking ? Restriction::BLOCKING : array_diff(Restriction::TYPES, Restriction::BLOCKING))->select('subject_id');

        $query = User::query()
            ->when($needle !== '', fn (Builder $users) => $users->where(function (Builder $match) use ($needle): void {
                Like::orWhereContains($match, 'name', $needle);
                Like::orWhereContains($match, 'email', $needle);
                (new User)->applyWirechatUsernameSearch($match, $needle);
            }))
            ->when($filter === 'blocked', fn (Builder $users) => $users->whereIn('id', $cases(true)))
            ->when($filter === 'limited', fn (Builder $users) => $users->whereIn('id', $cases(false)))
            ->when($filter === 'unverified', fn (Builder $users) => $users->whereNull('email_verified_at'))
            ->when($filter === 'administrators', fn (Builder $users) => $users->whereIn('email', (array) config('admin.emails', [])));

        match ($sort) {
            'oldest' => $query->oldest('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            'seen' => $query->orderByDesc(SignIn::query()->selectRaw('max(created_at)')->where('succeeded', true)->whereColumn('user_id', 'users.id'))->latest('id'),
            default => $query->latest('id'),
        };

        return $query;
    }

    /**
     * The numbers of one page of accounts, with one query each.
     *
     * @param  list<int>  $ids
     * @return array{profiles: Collection<array-key, covariant \stdClass>, seen: Collection<array-key, covariant mixed>, chats: Collection<array-key, covariant mixed>, groups: Collection<array-key, covariant mixed>, messages: Collection<array-key, covariant mixed>}
     */
    public function numbers(array $ids): array
    {
        $participant = new (Wirechat::participantModelClass());
        $conversation = new (Wirechat::conversationModelClass());
        $message = new (Wirechat::messageModelClass());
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

        return [
            'profiles' => (new User)->profile()->getRelated()->newQuery()->whereIn('user_id', $ids)->toBase()->get(['user_id', 'username', 'country_code', 'locale'])->keyBy('user_id'),
            'seen' => SignIn::query()->where('succeeded', true)->whereIn('user_id', $ids)->toBase()->groupBy('user_id')->selectRaw('user_id, max(created_at) as at')->pluck('at', 'user_id'),
            'chats' => $chats(false),
            'groups' => $chats(true),
            'messages' => $memberships()->join($message->getTable().' as message', 'message.participant_id', '=', "{$members}.id")->whereNull('message.deleted_at')
                ->selectRaw("{$members}.participantable_id as id, count(*) as total")->pluck('total', 'id'),
        ];
    }

    /** Bytes of the files an account sent. */
    public function fileBytes(User $user): int
    {
        $message = new (Wirechat::messageModelClass());
        $attachment = new (Wirechat::attachmentModelClass());
        $participant = new (Wirechat::participantModelClass());

        return (int) $attachment->getConnection()->table($attachment->getTable().' as file')
            ->join($message->getTable().' as message', 'message.id', '=', 'file.attachable_id')
            ->join($participant->getTable().' as member', 'member.id', '=', 'message.participant_id')
            ->where('file.attachable_type', $message->getMorphClass())
            ->where('member.participantable_type', $user->getMorphClass())
            ->where('member.participantable_id', $user->getKey())
            ->sum($attachment->getConnection()->raw("json_extract(file.meta, '$.size')"));
    }
}
