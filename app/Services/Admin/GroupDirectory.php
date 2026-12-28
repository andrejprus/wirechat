<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Moderation\GroupSettings;
use App\Moderation\Removal;
use App\Moderation\Report;
use App\Moderation\Restriction;
use App\Services\Account\ProfileDetails;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;

/** The groups an administrator looks through, their numbers and statistics. No message text is read. */
class GroupDirectory
{
    public const array SORTS = ['newest', 'oldest', 'name', 'members', 'messages', 'activity'];

    public const array STATES = ['public', 'private', 'empty', 'ownerless', 'abandoned', 'crowded', 'reported', 'restricted'];

    private const int ABANDONED_DAYS = 90;

    /** @param array<string, string> $filters only values the caller has checked */
    public function query(string $needle, array $filters, string $sort): Builder
    {
        $value = static fn (string $name): string => $filters[$name] ?? '';
        $table = (new (Wirechat::groupModelClass()))->getTable();
        $correlated = fn (QueryBuilder|Builder $query) => $query->whereColumn('conversation_id', "{$table}.conversation_id");
        $members = fn () => $correlated(Wirechat::participantModelClass()::query());
        $messages = fn () => $correlated($this->messages());

        // What waits in the bin is managed there only.
        $query = Wirechat::groupModelClass()::query()->whereHas('conversation')->whereKeyNot(Removal::held('group'))
            ->when($needle !== '', static fn (Builder $groups) => $groups->where(static function (Builder $match) use ($needle, $table): void {
                $match->where(static fn (Builder $text) => $text->scopes(['matchingText' => [$needle]]));

                if (ctype_digit($needle)) {
                    $match->orWhere("{$table}.id", (int) $needle);
                }
            }));

        match ($value('state')) {
            'public', 'private' => $query->scopes(['ofType' => [$value('state')]]),
            'empty' => $query->whereNotExists($messages()->toBase()),
            'ownerless' => $query->whereNotExists($members()->where('role', 'owner')->toBase()),
            'abandoned' => $query->where("{$table}.created_at", '<', now()->subDays(self::ABANDONED_DAYS))
                ->whereNotExists($messages()->where('created_at', '>=', now()->subDays(self::ABANDONED_DAYS))->toBase()),
            'crowded' => $query->whereRaw('('.($count = $members()->selectRaw('count(*)')->toBase())->toSql().') >= coalesce((select member_limit from group_settings where group_settings.group_id = '.$query->getQuery()->getGrammar()->wrap("{$table}.id").'), ?)',
                [...$count->getBindings(), Wirechat::getDefaultPanel()->getMaxGroupMembers()]),
            'reported' => $query->whereIn("{$table}.id", Report::query()->whereNotNull('reported_group_id')->select('reported_group_id')),
            'restricted' => $query->whereIn("{$table}.id", Restriction::query()->scopes(['active'])->where('subject_type', 'group')->select('subject_id')),
            default => null,
        };

        $query->when($value('from') !== '', static fn (Builder $groups) => $groups->where("{$table}.created_at", '>=', $value('from').' 00:00:00'))
            ->when($value('to') !== '', static fn (Builder $groups) => $groups->where("{$table}.created_at", '<=', $value('to').' 23:59:59'));

        foreach (['min_members' => $members, 'min_messages' => $messages] as $name => $counted) {
            if ($value($name) !== '') {
                $count = $counted()->selectRaw('count(*)')->toBase();
                $query->whereRaw('('.$count->toSql().') >= ?', [...$count->getBindings(), (int) $value($name)]);
            }
        }

        match ($sort) {
            'oldest' => $query->oldest("{$table}.id"),
            'name' => $query->orderBy('name')->orderBy("{$table}.id"),
            'members' => $query->orderByDesc($members()->selectRaw('count(*)'))->latest("{$table}.id"),
            'messages' => $query->orderByDesc($messages()->selectRaw('count(*)'))->latest("{$table}.id"),
            'activity' => $query->orderByDesc($messages()->selectRaw('max(created_at)'))->latest("{$table}.id"),
            default => $query->latest("{$table}.id"),
        };

        return $query;
    }

    /**
     * The numbers of one page of groups, with one query each.
     *
     * @param  EloquentCollection<int, Model>  $groups
     * @return array{members: Collection<array-key, mixed>, admins: Collection<array-key, mixed>, owners: Collection<array-key, User>, messages: Collection<array-key, mixed>, activity: Collection<array-key, mixed>, bytes: Collection<array-key, mixed>, complaints: Collection<array-key, mixed>, restrictions: Collection<array-key, mixed>, settings: Collection<array-key, GroupSettings>}
     */
    public function numbers(EloquentCollection $groups): array
    {
        $ids = $groups->pluck('conversation_id')->all();
        $members = fn () => Wirechat::participantModelClass()::query()->whereIn('conversation_id', $ids);
        $counted = static fn (Builder $query): Collection => $query->toBase()->groupBy('conversation_id')->selectRaw('conversation_id, count(*) as total')->pluck('total', 'conversation_id');
        $owners = $members()->where('role', 'owner')->with('participantable')->get()->keyBy('conversation_id')
            ->map(static fn ($member) => $member->getRelationValue('participantable'))->filter(static fn ($account): bool => $account instanceof User);

        return [
            'members' => $counted($members()),
            'admins' => $counted($members()->whereIn('role', ['admin', 'owner'])),
            'owners' => $owners,
            'messages' => $counted($this->messages()->whereIn('conversation_id', $ids)),
            'activity' => $this->messages()->whereIn('conversation_id', $ids)->toBase()->groupBy('conversation_id')->selectRaw('conversation_id, max(created_at) as at')->pluck('at', 'conversation_id'),
            'bytes' => $this->files($ids)->groupBy('message.conversation_id')->selectRaw("message.conversation_id as id, sum(json_extract(file.meta, '$.size')) as total")->pluck('total', 'id'),
            'complaints' => Report::query()->whereIn('reported_group_id', $groups->modelKeys())->toBase()->groupBy('reported_group_id')->selectRaw('reported_group_id as id, count(*) as total')->pluck('total', 'id'),
            'restrictions' => Restriction::query()->scopes(['active'])->where('subject_type', 'group')->whereIn('subject_id', $groups->modelKeys())->orderBy('id')->pluck('type', 'subject_id'),
            'settings' => GroupSettings::query()->whereIn('group_id', $groups->modelKeys())->get()->keyBy('group_id'),
        ];
    }

    /**
     * What happened in one group over the last thirty days, and what it holds.
     *
     * @return array{members: array<string, int>, left: array<string, int>, perDay: array<string, int>, perHour: array<int, int>, active: list<array{user: ?User, total: int}>, languages: array<string, int>, files: array<string, array{int, int}>, risks: array<string, int>}
     */
    public function statistics(Group $group, string $zone): array
    {
        $conversation = (int) $group->conversation_id;
        $since = now($zone)->subDays(29)->startOfDay();
        $days = [];

        for ($day = $since->copy(); $day <= now($zone); $day->addDay()) {
            $days[$day->toDateString()] = 0;
        }

        // Grouped in the viewer's zone, so in PHP.
        $local = static fn (mixed $time): Carbon => Carbon::parse($time, 'UTC')->setTimezone($zone);
        /** @param iterable<Carbon> $times */
        $byDay = static function (iterable $times) use ($days): array {
            foreach ($times as $time) {
                $key = $time->toDateString();

                if (isset($days[$key])) {
                    $days[$key]++;
                }
            }

            return $days;
        };
        $everyone = Wirechat::participantModelClass()::query()->withoutGlobalScopes()->where('conversation_id', $conversation);
        $joined = (clone $everyone)->toBase()->pluck('created_at', 'id');
        // Who left, by their own choice or removed by an administrator, with the first such time.
        $removed = Wirechat::actionModelClass()::query()->where('actionable_type', (new (Wirechat::participantModelClass()))->getMorphClass())
            ->whereIn('actionable_id', $joined->keys()->all())->where('type', Actions::REMOVED_BY_ADMIN)->toBase()->pluck('created_at', 'actionable_id');
        $gone = (clone $everyone)->scopes(['exited'])->toBase()->pluck('exited_at', 'id')->union($removed);
        $messages = $this->messages()->where('conversation_id', $conversation);
        $recent = (clone $messages)->where('created_at', '>=', $since->copy()->utc())->toBase()->pluck('created_at')->map($local);
        $perHour = array_fill(0, 24, 0);

        foreach ($recent as $time) {
            $perHour[$time->hour]++;
        }

        $message = new (Wirechat::messageModelClass());
        $participant = new (Wirechat::participantModelClass());
        $top = DB::table($message->getTable().' as message')->join($participant->getTable().' as member', 'member.id', '=', 'message.participant_id')
            ->where('message.conversation_id', $conversation)->whereNull('message.deleted_at')->where('member.participantable_type', (new User)->getMorphClass())
            ->groupBy('member.participantable_id')->orderByRaw('count(*) desc')->limit(10)->selectRaw('member.participantable_id as id, count(*) as total')->pluck('total', 'id');
        $accounts = User::query()->whereKey($top->keys()->all())->get()->keyBy('id');
        $memberIds = Wirechat::participantModelClass()::query()->where('conversation_id', $conversation)->where('participantable_type', (new User)->getMorphClass())->pluck('participantable_id');
        $files = $this->files([$conversation])
            ->selectRaw("case when file.mime_type like 'image/%' then 'images' when file.mime_type like 'video/%' then 'videos' when file.mime_type like 'audio/%' then 'audio' else 'documents' end as kind, count(*) as total, coalesce(sum(json_extract(file.meta, '$.size')), 0) as bytes")
            ->groupBy('kind')->get();

        return [
            'members' => $this->membersByDay($joined, $gone, array_keys($days), $zone),
            'left' => $byDay($gone->values()->map($local)),
            'perDay' => $byDay($recent),
            'perHour' => $perHour,
            'active' => $top->map(static fn (mixed $total, mixed $id): array => ['user' => $accounts->get($id), 'total' => (int) $total])->values()->all(),
            'languages' => ProfileDetails::available()
                ? DB::table('user_profiles')->whereIn('user_id', $memberIds)->whereNotNull('locale')->groupBy('locale')->selectRaw('locale, count(*) as total')->orderByDesc('total')->pluck('total', 'locale')->map(static fn (mixed $total): int => (int) $total)->all()
                : [],
            'files' => $files->mapWithKeys(static fn (object $row): array => [$row->kind => [(int) $row->total, (int) $row->bytes]])->all(),
            'risks' => [
                'reports' => Report::query()->where('reported_group_id', $group->getKey())->where('created_at', '>=', now()->subDays(30))->count(),
                'restrictions' => Restriction::query()->where('subject_type', 'group')->where('subject_id', $group->getKey())->count(),
                'restricted_members' => Restriction::query()->scopes(['active'])->where('subject_type', 'user')->whereIn('subject_id', $memberIds)->distinct()->count('subject_id'),
                'new_accounts' => User::query()->whereKey($memberIds->all())->where('created_at', '>=', now()->subDays(7))->count(),
            ],
        ];
    }

    /**
     * How many belonged to the group at the end of each day.
     *
     * @param  Collection<array-key, mixed>  $joined  participant => time
     * @param  Collection<array-key, mixed>  $gone  participant => time
     * @param  list<string>  $days
     * @return array<string, int>
     */
    private function membersByDay(Collection $joined, Collection $gone, array $days, string $zone): array
    {
        $counts = [];

        foreach ($days as $day) {
            $end = Carbon::parse($day, $zone)->endOfDay()->utc()->toDateTimeString();
            $counts[$day] = $joined->filter(static fn (mixed $at, mixed $id): bool => $at <= $end && (! $gone->has($id) || $gone->get($id) > $end))->count();
        }

        return $counts;
    }

    /** Messages of everybody, whatever the viewer deleted for themselves. */
    private function messages(): Builder
    {
        return Wirechat::messageModelClass()::query()->withoutGlobalScope(WithoutRemovedMessages::class);
    }

    /** @param list<mixed> $conversations */
    private function files(array $conversations): QueryBuilder
    {
        $message = new (Wirechat::messageModelClass());
        $attachment = new (Wirechat::attachmentModelClass());

        return DB::table($attachment->getTable().' as file')
            ->join($message->getTable().' as message', 'message.id', '=', 'file.attachable_id')
            ->where('file.attachable_type', $message->getMorphClass())->whereNull('message.deleted_at')
            ->whereIn('message.conversation_id', $conversations);
    }
}
