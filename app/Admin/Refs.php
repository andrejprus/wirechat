<?php

declare(strict_types=1);

namespace App\Admin;

use App\Models\User;
use App\Moderation\AccountRequest;
use App\Moderation\Announcement;
use App\Moderation\Appeal;
use App\Moderation\JournalEntry;
use App\Moderation\Reasons;
use App\Moderation\Removal;
use App\Moderation\Report;
use App\Moderation\Restriction;
use App\Moderation\SignIn;
use App\Moderation\SubjectType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Group;

/**
 * References between the records of the administration: what a record is called
 * and where it opens. A reference the viewer may not follow, or to a record that
 * is gone, has no address and is shown as plain text.
 *
 * @phpstan-type Ref array{label: string, url: ?string, icon: string, avatar: array{src: ?string, group: bool}|null}
 */
class Refs
{
    /** kind => the right that opens it and its picture */
    public const array KINDS = [
        'user' => ['users.view', 'user'],
        'group' => ['groups.view', 'users'],
        'report' => ['reports.view', 'flag'],
        'case' => ['users.view', 'ban'],
        'appeal' => ['appeals.handle', 'reply'],
        'entry' => ['journal.view', 'list'],
        'signin' => ['users.view', 'login'],
        'session' => ['users.view', 'lock'],
        'conversation' => ['users.view', 'chat'],
        'file' => ['users.view', 'file'],
        'invite' => ['groups.view', 'link'],
        'join' => ['groups.view', 'user-plus'],
        'removal' => ['users.view', 'trash'],
        'request' => ['users.view', 'inbox'],
        'announcement' => ['announcements.manage', 'megaphone'],
        'role' => ['roles.manage', 'shield'],
        'reason' => ['reasons.manage', 'list'],
        'approval' => ['users.restrict', 'check'],
    ];

    /** @var array<string, array<int|string, array{0: string, 1?: array{src: ?string, group: bool}|null, 2?: string}|null>> what was looked up, per kind; null when gone */
    private array $known = [];

    public function __construct(private readonly User $viewer) {}

    /** One per viewer and request, so that a list asks for each record once. */
    public static function for(User $viewer): self
    {
        $name = self::class.':'.$viewer->getKey();
        app()->scopedIf($name, static fn (): self => new self($viewer));

        return app($name);
    }

    /**
     * Looks up at once what rows will ask for one by one.
     *
     * @param  iterable<mixed>  $ids
     */
    public function prime(string $kind, iterable $ids): void
    {
        $known = $this->known[$kind] ?? [];
        $wanted = collect($ids)->filter()->unique()->reject(static fn (mixed $id): bool => array_key_exists($id, $known))->values()->all();

        if ($wanted !== []) {
            $found = $this->find($kind, $wanted);

            foreach ($wanted as $id) {
                $this->known[$kind][$id] = $found[$id] ?? null;
            }
        }
    }

    /** @return Ref|null nothing when there is no reference at all */
    public function one(string $kind, mixed $id): ?array
    {
        return $id === null || $id === '' || $id === 0 ? null : $this->many($kind, [$id])[$id];
    }

    /**
     * One query for all of them.
     *
     * @param  iterable<mixed>  $ids
     * @return array<int|string, Ref> by id, in the order asked for
     */
    public function many(string $kind, iterable $ids): array
    {
        [$ability, $icon] = self::KINDS[$kind];
        $ids = collect($ids)->filter()->unique()->values()->all();
        $this->prime($kind, $ids);
        $refs = [];

        foreach ($ids as $id) {
            $record = $this->known[$kind][$id] ?? null;
            $refs[$id] = [
                'label' => $record[0] ?? __('account::records.gone', ['kind' => __('account::records.kinds.'.$kind), 'id' => $id]),
                'url' => $record !== null && $this->viewer->canAdminister($record[2] ?? $ability) ? self::url($kind, $id) : null,
                'icon' => $icon,
                'avatar' => $record[1] ?? null,
            ];
        }

        return $refs;
    }

    public static function url(string $kind, int|string $id): string
    {
        return match ($kind) {
            'user' => route('admin.users', ['open' => $id]),
            'group' => route('admin.groups', ['open' => $id]),
            'report' => route('admin.reports', ['open' => $id]),
            default => route('admin.record', ['kind' => $kind, 'record' => $id]),
        };
    }

    /**
     * @param  list<mixed>  $ids
     * @return array<int|string, array{0: string, 1?: array{src: ?string, group: bool}|null, 2?: string}> label, photo, another right
     */
    private function find(string $kind, array $ids): array
    {
        $number = static fn (string $key, mixed $id): string => __('account::records.kinds.'.$key).' #'.$id;
        $by = static fn (iterable $records, callable $describe): array => collect($records)
            ->mapWithKeys(static fn (object $record): array => [$record->id => $describe($record)])->all();

        // Nicknames of the nameless are asked for at once, not one record after another.
        if ($kind === 'user') {
            Person::prime($ids);
        }

        return match ($kind) {
            'user' => $by(User::query()->whereKey($ids)->get(), static fn (User $user): array => [Person::name($user), Avatars::user($user)]),
            'group' => $by(Wirechat::groupModelClass()::query()->with('cover')->whereHas('conversation')->whereKey($ids)->get(),
                static fn (Model $group): array => [(string) $group->getAttribute('name'), $group instanceof Group ? Avatars::group($group) : null]),
            'report' => $by(Report::query()->whereKey($ids)->get(), static fn (Report $report): array => [__('account::reports.number', ['number' => $report->id])]),
            'case' => $by(Restriction::query()->whereKey($ids)->get(), static fn (Restriction $case): array => [
                __('account::restrictions.case', ['number' => $case->id]), null, $case->isOf(SubjectType::Group) ? 'groups.view' : 'users.view']),
            'appeal' => $by(Appeal::query()->whereKey($ids)->get(), static fn (Appeal $appeal): array => [$number('appeal', $appeal->id)]),
            'entry' => $by(JournalEntry::query()->whereKey($ids)->get(), static fn (JournalEntry $entry): array => [JournalEntry::label($entry->action).' #'.$entry->id]),
            'signin' => $by(SignIn::query()->whereKey($ids)->get(), static fn (SignIn $attempt): array => [$number('signin', $attempt->id)]),
            'session' => $by(DB::table('user_sessions')->whereIn('id', $ids)->get(), static fn (object $session): array => [Device::describe(SessionRegistry::readable($session)->device) ?: $number('session', $session->id)]),
            'conversation' => $by(Wirechat::conversationModelClass()::query()->withoutGlobalScopes()->whereKey($ids)->get(), static fn (Model $chat): array => [$number('conversation', $chat->getKey())]),
            'file' => $by(Wirechat::attachmentModelClass()::query()->whereKey($ids)->get(), static fn (Model $file): array => [$number('file', $file->getKey())]),
            'invite' => $by(Wirechat::inviteModelClass()::query()->withoutGlobalScopes()->whereKey($ids)->get(), static fn (Model $invite): array => [$invite->getAttribute('name') ?: $number('invite', $invite->getKey())]),
            'join' => $by(Wirechat::joinRequestModelClass()::query()->withoutGlobalScopes()->whereKey($ids)->get(), static fn (Model $join): array => [$number('join', $join->getKey())]),
            'removal' => $by(Removal::query()->whereKey($ids)->get(), static fn (Removal $removal): array => [$number('removal', $removal->id).' · '.Person::removal($removal)[0]]),
            'request' => $by(AccountRequest::query()->whereKey($ids)->get(), static fn (AccountRequest $request): array => [$number('request', $request->id)]),
            'announcement' => $by(Announcement::query()->whereKey($ids)->get(), static fn (Announcement $one): array => [$one->title()]),
            'role' => $by(Role::query()->whereKey($ids)->get(), static fn (Role $role): array => [$role->label()]),
            'reason' => collect($ids)->filter(static fn (mixed $code): bool => Reasons::has((string) $code))
                ->mapWithKeys(static fn (mixed $code): array => [$code => [Reasons::label((string) $code)]])->all(),
            default => $by(tap(Approval::query()->whereKey($ids)->get(), static fn (Collection $all) => Person::primeApprovals($all)), static fn (Approval $approval): array => [
                (Lang::has('account::approvals.kinds.'.$approval->getAttribute('kind')) ? __('account::approvals.kinds.'.$approval->getAttribute('kind')) : $number('approval', $approval->id)).': '.Person::approval($approval)[0]]),
        };
    }
}
