<?php

namespace App\Livewire\Admin;

use App\Admin\AdminAddresses;
use App\Admin\Approval;
use App\Admin\Avatars;
use App\Admin\Device;
use App\Admin\Icons;
use App\Admin\Person;
use App\Admin\Refs;
use App\Admin\Role;
use App\Admin\RoleAssignment;
use App\Admin\SessionRegistry;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Moderation\AccountRequest;
use App\Moderation\Announcement;
use App\Moderation\Appeal;
use App\Moderation\JournalEntry;
use App\Moderation\Reasons;
use App\Moderation\RegistrationBan;
use App\Moderation\Removal;
use App\Moderation\Report;
use App\Moderation\Restriction;
use App\Moderation\SignIn;
use App\Moderation\SubjectType;
use App\Moderation\ViewerZone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;
use Wirechat\Wirechat\Support\FileName;

/**
 * One record that has no card of its own elsewhere: what it says about itself
 * and what it is related to. Never the text or the name of anything sent.
 */
class Record extends Component
{
    #[Locked]
    public string $kind = '';

    #[Locked]
    public string $record = '';

    private Refs $refs;

    private string $zone = 'UTC';

    public function mount(string $kind, string $record): void
    {
        abort_unless(isset(Refs::KINDS[$kind]), 404);
        abort_unless($kind === 'reason' ? Reasons::has($record) : ctype_digit($record), 404);
        $this->kind = $kind;
        $this->record = $record;
    }

    public function render(): View
    {
        $viewer = $this->viewer($this->right());
        $this->refs = Refs::for($viewer);
        $this->zone = ViewerZone::of($viewer);
        $data = $this->{$this->kind}();

        return view('app::admin.record', $data + [
            'icon' => Refs::KINDS[$this->kind][1],
            'avatar' => null,
            'facts' => [],
            'related' => [],
            'download' => null,
        ]);
    }

    /** A group's case is for whoever may see the group. */
    private function right(): string
    {
        if ($this->kind === 'case' && Restriction::query()->whereKey($this->record)->value('subject_type') === SubjectType::Group->value) {
            return 'groups.view';
        }

        return Refs::KINDS[$this->kind][0] ?? '';
    }

    /** The id of an account among the many kinds a record can point at. */
    private function account(mixed $type, mixed $id): mixed
    {
        return $type === (new User)->getMorphClass() ? $id : null;
    }

    private function viewer(string $ability): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->canAdminister($ability) && AdminAddresses::allows($user, request()->ip()), 403);

        return $user;
    }

    private function may(string $ability): bool
    {
        return (bool) auth()->user()?->canAdminister($ability);
    }

    private function time(mixed $at): ?string
    {
        return $at === null ? null : Carbon::parse($at)->setTimezone($this->zone)->isoFormat('LLL');
    }

    /** @return array{label: string, value: ?string, refs: list<array<string, mixed>>, icon: string} */
    private function fact(string $name, mixed $value): array
    {
        return ['label' => __('account::records.fields.'.$name), 'value' => $value === null || $value === '' ? null : (string) $value, 'refs' => [], 'icon' => Icons::field($name, $this->kind)];
    }

    /** @return array{label: string, value: null, refs: list<array<string, mixed>>, icon: string} */
    private function link(string $name, string $kind, mixed ...$ids): array
    {
        // What a record is about has the picture of its kind.
        return ['label' => __('account::records.fields.'.$name), 'value' => null, 'refs' => array_values($this->refs->many($kind, $ids)), 'icon' => $name === 'subject' ? Icons::kind($kind) : Icons::field($name, $this->kind)];
    }

    /** @return array{heading: string, refs: list<array<string, mixed>>, icon: string} */
    private function section(string $name, string $kind, iterable $ids): array
    {
        return ['heading' => __('account::records.related.'.$name), 'refs' => $this->may(Refs::KINDS[$kind][0]) ? array_values($this->refs->many($kind, $ids)) : [], 'icon' => Icons::kind($kind)];
    }

    /** @return array{label: string, value: ?string, refs: list<array<string, mixed>>, icon: string} the address stored beside a name, saying whose it is */
    private function address(string $of, ?string $email): array
    {
        return ['label' => __('account::records.fields.'.$of).' · '.__('account::records.fields.email'), 'value' => $email, 'refs' => [], 'icon' => Icons::field('email')];
    }

    private function yes(mixed $value): string
    {
        return __($value ? 'account::users.yes' : 'account::users.no');
    }

    /**
     * Accounts, groups and reports have cards of their own; this is the short
     * form the side card of a list shows.
     *
     * @return array<string, mixed>
     */
    private function user(): array
    {
        $user = User::query()->findOrFail($this->record);
        $id = (int) $user->getKey();

        return [
            'title' => Person::name($user),
            'avatar' => Avatars::user($user),
            'facts' => [
                $this->fact('email', $user->email),
                $this->fact('state', __('account::users.statuses.'.match (true) {
                    Removal::query()->scopes(['open'])->where('kind', 'user')->where('subject_id', $id)->exists() => 'binned',
                    $user->isBlocked() => 'blocked',
                    $user->cases()->isNotEmpty() => 'limited',
                    ! $user->hasVerifiedEmail() => 'unverified',
                    default => 'active',
                })),
                $this->fact('created', $this->time($user->created_at)),
            ],
            'related' => [
                $this->section('cases', 'case', Restriction::query()->scopes(['about' => [SubjectType::User, $id]])->latest('id')->limit(5)->pluck('id')),
                $this->section('reports', 'report', Report::query()->where('reported_user_id', $id)->latest('id')->limit(5)->pluck('id')),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function group(): array
    {
        $group = Wirechat::groupModelClass()::query()->with('cover', 'conversation')->whereHas('conversation')->findOrFail($this->record);
        $owner = $group->conversation->participants()->where('role', ParticipantRole::OWNER)->first();

        return [
            'title' => (string) $group->name,
            'avatar' => Avatars::group($group),
            'facts' => [
                $this->fact('type', __('account::groups.states.'.($group->isPublic() ? 'public' : 'private'))),
                $this->fact('participants', $group->conversation->participants()->count()),
                $this->link('by', 'user', $owner === null ? null : $this->account($owner->participantable_type, $owner->participantable_id)),
                $this->fact('created', $this->time($group->created_at)),
                $this->fact('text', $group->description),
            ],
            'related' => [
                $this->section('cases', 'case', Restriction::query()->scopes(['about' => [SubjectType::Group, $group->getKey()]])->latest('id')->limit(5)->pluck('id')),
                $this->section('reports', 'report', Report::query()->where('reported_group_id', $group->getKey())->latest('id')->limit(5)->pluck('id')),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function report(): array
    {
        $report = Report::query()->findOrFail($this->record);

        return [
            'title' => __('account::reports.number', ['number' => $report->id]),
            'facts' => [
                $this->fact('state', __('account::users.report_states.'.$report->status)),
                $this->fact('reason', Reasons::has($report->reason_code) ? Reasons::label($report->reason_code) : $report->reason_code),
                $this->link('by', 'user', $report->reporter_id),
                $this->link('account', 'user', $report->reported_user_id),
                $this->link('group', 'group', $report->reported_group_id),
                $this->fact('comment', $report->getAttribute('comment')),
                $this->fact('created', $this->time($report->getAttribute('created_at'))),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function case(): array
    {
        $case = Restriction::query()->findOrFail($this->record);
        $others = Restriction::query()->where('subject_type', $case->subject_type)->where('subject_id', $case->subject_id)->whereKeyNot($case->id)->latest('id')->limit(20)->pluck('id');

        return [
            'title' => __('account::restrictions.case', ['number' => $case->id]),
            'facts' => [
                $this->link('subject', $case->subject_type, $case->subject_id),
                $this->fact('type', __('account::restrictions.types.'.$case->type)),
                $this->fact('state', __('account::restrictions.states.'.$case->state())),
                ! Reasons::has($case->reason_code) ? $this->fact('reason', $case->reason()) : $this->link('reason', 'reason', $case->reason_code),
                $this->fact('actions', implode(', ', array_map(static fn (string $action): string => __('account::restrictions.actions.'.$action), $case->actions ?? []))),
                $this->fact('comment', $case->comment),
                $this->fact('note', $case->note),
                $this->fact('starts', $this->time($case->starts_at)),
                $this->fact('ends', $this->time($case->ends_at) ?? __('account::restrictions.forever')),
                $this->link('by', 'user', $case->created_by),
                $this->fact('lifted', $this->time($case->lifted_at)),
                $this->link('lifted_by', 'user', $case->lifted_by),
                $this->fact('lift_reason', $case->lift_reason),
                $this->link('report', 'report', $case->report_id),
                $this->fact('appealable', $this->yes($case->appealable)),
                $this->fact('language', $case->locale === null ? null : (SetLocale::LOCALES[$case->locale] ?? $case->locale)),
                $this->fact('bans', RegistrationBan::query()->where('restriction_id', $case->id)->get()->map(fn (RegistrationBan $ban): string => $ban->kind.': '.$ban->value)->implode(', ')),
            ],
            'download' => $case->evidence_path === null ? null : ['url' => route('admin.evidence', ['case' => $case->id]), 'label' => __('account::restrictions.evidence').': '.FileName::safe((string) $case->evidence_name, null, $case->evidence_path)],
            'related' => [
                $this->section('appeals', 'appeal', Appeal::query()->where('restriction_id', $case->id)->pluck('id')),
                $this->section('cases', 'case', $others),
                $this->section('journal', 'entry', JournalEntry::query()->where('subject_type', $case->subject_type)->where('subject_id', $case->subject_id)->latest('id')->limit(20)->pluck('id')),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function appeal(): array
    {
        $appeal = Appeal::query()->with('restriction')->findOrFail($this->record);
        $case = $appeal->restriction;

        return [
            'title' => __('account::records.kinds.appeal').' #'.$appeal->id,
            'facts' => [
                $this->link('case', 'case', $appeal->restriction_id),
                $this->link('subject', $case->subject_type ?? SubjectType::User->value, $case?->subject_id),
                $this->fact('state', __('account::restrictions.appeal_states.'.$appeal->status)),
                $this->fact('sent', $this->time($appeal->created_at)),
                $this->fact('text', $appeal->body),
                $this->fact('answer', $appeal->answer),
                $this->link('reviewed_by', 'user', $appeal->reviewed_by),
                $this->fact('reviewed', $this->time($appeal->reviewed_at)),
            ],
            'download' => $appeal->file_path === null ? null : ['url' => route('admin.appeal-file', ['appeal' => $appeal->id]), 'label' => FileName::safe((string) $appeal->file_name, null, $appeal->file_path)],
        ];
    }

    /** @return array<string, mixed> */
    private function entry(): array
    {
        $entry = JournalEntry::query()->findOrFail($this->record);
        [$actorName, $actorEmail] = Person::actor($entry);
        [$subjectName, $subjectEmail] = Person::subject($entry);
        $subject = match (true) {
            isset(Refs::KINDS[$entry->subject_type]) && $entry->subject_id !== null && $entry->subject_type !== 'reason' => $this->link('subject', $entry->subject_type, $entry->subject_id),
            default => $this->fact('subject', $subjectName),
        };
        $values = static fn (?array $map): string => collect(Person::values($map))->map(static fn (mixed $value, string $key): string => $key.': '.(is_scalar($value) || $value === null ? var_export($value, true) : json_encode($value, JSON_UNESCAPED_UNICODE)))->implode("\n");

        return [
            'title' => JournalEntry::label($entry->action),
            'facts' => [
                $this->fact('time', $this->time($entry->created_at)),
                $entry->actor_id === null ? $this->fact('actor', $actorName) : $this->link('actor', 'user', $entry->actor_id),
                $this->address('actor', $actorEmail),
                $this->fact('role', $entry->role),
                $subject,
                $this->fact('subject_name', $subjectName),
                $this->address('subject', $subjectEmail),
                $entry->reason_code !== null && Reasons::has($entry->reason_code) ? $this->link('reason', 'reason', $entry->reason_code) : $this->fact('reason', $entry->reason_code),
                $this->fact('before', $values($entry->before)),
                $this->fact('after', $values($entry->after)),
                $this->fact('ip', $entry->ip),
                $this->fact('device', Device::describe($entry->device)),
                $this->fact('result', __('account::journal.results.'.($entry->result === 'success' ? 'success' : 'refused'))),
            ],
            'related' => [
                $this->section('same_subject', 'entry', $entry->subject_id === null ? [] : JournalEntry::query()->where('subject_type', $entry->subject_type)->where('subject_id', $entry->subject_id)->whereKeyNot($entry->id)->latest('id')->limit(20)->pluck('id')),
                $this->section('same_actor', 'entry', $entry->actor_id === null ? [] : JournalEntry::query()->where('actor_id', $entry->actor_id)->whereKeyNot($entry->id)->latest('id')->limit(20)->pluck('id')),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function signin(): array
    {
        $attempt = SignIn::query()->findOrFail($this->record);

        return [
            'title' => __('account::records.kinds.signin').' #'.$attempt->id,
            'facts' => [
                $this->link('account', 'user', $attempt->user_id),
                $this->fact('email', $attempt->email),
                $this->fact('time', $this->time($attempt->created_at)),
                $this->fact('result', __($attempt->succeeded ? 'account::moderation.signins.success' : 'account::moderation.signins.failed')),
                $this->fact('ip', $attempt->ip),
                $this->fact('device', Device::describe($attempt->device)),
            ],
            'related' => [
                $this->section('same_account', 'signin', $attempt->user_id === null ? [] : SignIn::query()->where('user_id', $attempt->user_id)->whereKeyNot($attempt->id)->latest('id')->limit(20)->pluck('id')),
                $this->section('same_address', 'signin', $attempt->ip === null ? [] : SignIn::query()->where('ip', $attempt->ip)->whereKeyNot($attempt->id)->latest('id')->limit(20)->pluck('id')),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function session(): array
    {
        $session = SessionRegistry::readable(DB::table('user_sessions')->where('id', $this->record)->first() ?? abort(404));
        $utc = static fn (mixed $at): mixed => is_numeric($at) ? Carbon::createFromTimestamp((int) $at) : $at;

        return [
            'title' => Device::describe($session->device) ?: __('account::records.kinds.session').' #'.$session->id,
            'facts' => [
                $this->link('account', 'user', $session->user_id),
                $this->fact('device', Device::describe($session->device)),
                $this->fact('ip', $session->ip),
                $this->fact('created', $this->time($utc($session->created_at))),
                $this->fact('seen', $this->time($utc($session->last_seen_at))),
            ],
            'related' => [$this->section('same_account', 'session', DB::table('user_sessions')->where('user_id', $session->user_id)->where('id', '!=', $session->id)->latest('id')->limit(20)->pluck('id'))],
        ];
    }

    /** @return array<string, mixed> */
    private function conversation(): array
    {
        $chat = Wirechat::conversationModelClass()::query()->withoutGlobalScopes()->findOrFail($this->record);
        $participants = Wirechat::participantModelClass()::query()->withoutGlobalScopes()->where('conversation_id', $chat->getKey())
            ->where('participantable_type', (new User)->getMorphClass())->limit(100)->get();
        $messages = Wirechat::messageModelClass()::query()->withoutGlobalScope(WithoutRemovedMessages::class)->where('conversation_id', $chat->getKey());
        $files = Wirechat::attachmentModelClass()::query()->where('attachable_type', Wirechat::messageModel()->getMorphClass())
            ->whereIn('attachable_id', (clone $messages)->select('id'));
        $group = Wirechat::groupModelClass()::query()->where('conversation_id', $chat->getKey())->value('id');

        return [
            'title' => __('account::records.kinds.conversation').' #'.$chat->getKey(),
            'facts' => [
                $this->fact('type', __('account::records.conversation_types.'.$chat->getAttribute('type')->value)),
                $this->link('group', 'group', $group),
                $this->link('participants', 'user', ...$participants->pluck('participantable_id')->all()),
                $this->fact('created', $this->time($chat->getAttribute('created_at'))),
                $this->fact('activity', $this->time((clone $messages)->max('created_at'))),
                $this->fact('messages', (clone $messages)->count()),
                $this->fact('files', (clone $files)->count()),
            ],
            'related' => [$this->section('files', 'file', (clone $files)->latest('id')->limit(50)->pluck('id'))],
        ];
    }

    /** @return array<string, mixed> */
    private function file(): array
    {
        $file = Wirechat::attachmentModelClass()::query()->findOrFail($this->record);
        $message = $file->getAttribute('attachable_type') !== Wirechat::messageModel()->getMorphClass() ? null
            : Wirechat::messageModelClass()::query()->withoutGlobalScope(WithoutRemovedMessages::class)->find($file->getAttribute('attachable_id'));
        $sender = $message === null ? null : Wirechat::participantModelClass()::query()->withoutGlobalScopes()->find($message->getAttribute('participant_id'));
        $path = (string) $file->getAttribute('file_path');
        $disk = Wirechat::storage()->diskOf($path);
        $size = rescue(static fn (): ?string => Storage::disk($disk)->exists($path) ? (string) Number::fileSize(Storage::disk($disk)->size($path), 1) : null, null, false);

        return [
            'title' => __('account::records.kinds.file').' #'.$file->getKey(),
            'facts' => [
                $this->fact('type', $file->getAttribute('mime_type')),
                $this->fact('size', $size),
                $this->fact('created', $this->time($file->getAttribute('created_at'))),
                $this->link('sender', 'user', $this->account($sender?->getAttribute('participantable_type'), $sender?->getAttribute('participantable_id'))),
                $this->link('conversation', 'conversation', $message?->getAttribute('conversation_id')),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function invite(): array
    {
        $invite = Wirechat::inviteModelClass()::query()->withoutGlobalScopes()->findOrFail($this->record);
        $group = $invite->getAttribute('inviteable_type') === Wirechat::groupModel()->getMorphClass() ? $invite->getAttribute('inviteable_id') : null;

        return [
            'title' => $invite->getAttribute('name') ?: __('account::records.kinds.invite').' #'.$invite->getKey(),
            'facts' => [
                $this->link('group', 'group', $group),
                $this->link('by', 'user', $this->account($invite->getAttribute('created_by_type'), $invite->getAttribute('created_by_id'))),
                $this->fact('address', route(Wirechat::getDefaultPanel()->generateRouteName('invite.show'), ['token' => $invite->getAttribute('token')])),
                $this->fact('created', $this->time($invite->getAttribute('created_at'))),
                $this->fact('ends', $this->time($invite->getAttribute('expires_at')) ?? __('account::restrictions.forever')),
                $this->fact('used', $invite->getAttribute('usages').' / '.($invite->getAttribute('limit') ?? '∞')),
                $this->fact('revoked', $this->time($invite->getAttribute('revoked_at'))),
            ],
            'related' => [$this->section('requests', 'join', Wirechat::joinRequestModelClass()::query()->withoutGlobalScopes()->where('invite_id', $invite->getKey())->latest('id')->limit(50)->pluck('id'))],
        ];
    }

    /** @return array<string, mixed> */
    private function join(): array
    {
        $join = Wirechat::joinRequestModelClass()::query()->withoutGlobalScopes()->findOrFail($this->record);
        $group = $join->getAttribute('joinable_type') === Wirechat::groupModel()->getMorphClass() ? $join->getAttribute('joinable_id') : null;
        $status = $join->getAttribute('status');

        return [
            'title' => __('account::records.kinds.join').' #'.$join->getKey(),
            'facts' => [
                $this->link('group', 'group', $group),
                $this->link('account', 'user', $this->account($join->getAttribute('requester_type'), $join->getAttribute('requester_id'))),
                $this->link('invite', 'invite', $join->getAttribute('invite_id')),
                $this->fact('state', __('account::groups.requests.states.'.($status instanceof \BackedEnum ? $status->value : $status))),
                $this->fact('sent', $this->time($join->getAttribute('created_at'))),
                $this->link('reviewed_by', 'user', $this->account($join->getAttribute('reviewed_by_type'), $join->getAttribute('reviewed_by_id'))),
                $this->fact('reviewed', $this->time($join->getAttribute('reviewed_at'))),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function removal(): array
    {
        $removal = Removal::query()->findOrFail($this->record);
        [$name, $email] = Person::removal($removal);

        return [
            'title' => $name,
            'facts' => [
                $this->link('subject', $removal->kind, $removal->subject_id),
                $this->fact('email', $email),
                $this->fact('type', $removal->kind === 'group' ? __('account::admin.nav.groups') : __('account::removal.variants.'.$removal->variant)),
                Reasons::has($removal->reason_code) ? $this->link('reason', 'reason', $removal->reason_code) : $this->fact('reason', $removal->reason_code),
                $this->fact('comment', $removal->comment),
                $this->link('by', 'user', $removal->created_by),
                $this->fact('created', $this->time($removal->created_at)),
                $this->fact('purge', $this->time($removal->purge_at)),
                $this->fact('restored', $this->time($removal->restored_at)),
                $this->link('restored_by', 'user', $removal->restored_by),
                $this->fact('purged', $this->time($removal->purged_at)),
                $this->link('purged_by', 'user', $removal->purged_by),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function request(): array
    {
        $request = AccountRequest::query()->findOrFail($this->record);

        return [
            'title' => __('account::removal.title'),
            'facts' => [
                $this->link('account', 'user', $request->user_id),
                $this->fact('state', __('account::removal.request_states.'.$request->status)),
                $this->fact('sent', $this->time($request->created_at)),
                $this->fact('due', $this->time($request->due_at)),
                $this->link('reviewed_by', 'user', $request->handled_by),
                $this->fact('reviewed', $this->time($request->handled_at)),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function announcement(): array
    {
        $one = Announcement::query()->findOrFail($this->record);

        return [
            'title' => $one->title(),
            'facts' => [
                $this->fact('text', $one->body()),
                $this->link('by', 'user', $one->created_by),
                $this->fact('audience', __('account::announcements.audiences.'.$one->audience).($one->audience === 'group' || $one->audience_value === null ? '' : ': '.$one->audienceValueLabel())),
                $this->link('group', 'group', $one->audience === 'group' ? $one->audience_value : null),
                $this->fact('channels', implode(', ', array_map(static fn (string $channel): string => __('account::announcements.channels.'.$channel), $one->channels))),
                $this->fact('starts', $this->time($one->starts_at)),
                $this->fact('ends', $this->time($one->ends_at)),
                $this->fact('sent', $this->time($one->sent_at)),
                $this->fact('recipients', $one->sent_at === null ? null : $one->recipients),
            ],
            'related' => [$this->section('readers', 'user', DB::table('announcement_reads')->where('announcement_id', $one->id)->orderByDesc('read_at')->limit(100)->pluck('user_id'))],
        ];
    }

    /** @return array<string, mixed> */
    private function role(): array
    {
        $role = Role::query()->findOrFail($this->record);

        return [
            'title' => $role->label(),
            'facts' => [$this->fact('text', $role->getAttribute('description'))],
            'related' => [
                $this->section('members', 'user', RoleAssignment::query()->scopes(['current'])->where('role_id', $role->getKey())->pluck('user_id')),
                $this->section('journal', 'entry', JournalEntry::query()->where('subject_type', 'role')->where('subject_id', $role->getKey())->latest('id')->limit(20)->pluck('id')),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function reason(): array
    {
        return [
            'title' => Reasons::label($this->record),
            'facts' => [$this->fact('code', $this->record)],
            'related' => [
                $this->section('cases', 'case', Restriction::query()->where('reason_code', $this->record)->latest('id')->limit(30)->pluck('id')),
                $this->section('reports', 'report', Report::query()->where('reason_code', $this->record)->latest('id')->limit(30)->pluck('id')),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function approval(): array
    {
        $approval = Approval::query()->findOrFail($this->record);
        $approved = $approval->getAttribute('approved');
        [, $stored, $account] = Person::approval($approval);

        return [
            'title' => $this->refs->one('approval', $approval->getKey())['label'] ?? '',
            'facts' => [
                $this->fact('email', $stored ?? User::query()->whereKey($account)->value('email')),
                $this->link('by', 'user', $approval->getAttribute('requested_by')),
                $this->fact('created', $this->time($approval->getAttribute('created_at'))),
                $this->link('reviewed_by', 'user', $approval->getAttribute('decided_by')),
                $this->fact('reviewed', $this->time($approval->getAttribute('decided_at'))),
                $this->fact('result', $approval->getAttribute('decided_at') === null ? __('account::restrictions.appeal_states.new') : __($approved ? 'account::approvals.approved' : 'account::approvals.refused')),
            ],
        ];
    }
}
