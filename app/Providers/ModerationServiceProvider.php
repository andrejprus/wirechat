<?php

namespace App\Providers;

use App\Livewire\GroupMembers;
use App\Livewire\ReportDialog;
use App\Models\User;
use App\Moderation\Appeal;
use App\Moderation\Enforcement;
use App\Moderation\GroupSettings;
use App\Moderation\InviteJoins;
use App\Moderation\Restriction;
use App\Moderation\RestrictionAction;
use App\Moderation\Restrictions;
use App\Moderation\RestrictionType;
use App\Moderation\SubjectType;
use App\Services\Admin\Alerts;
use App\Services\Admin\CreationRights;
use App\Services\Admin\GroupManagement;
use App\Services\Admin\Settings;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Events\MemberJoinedByInvite;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\MessageReaction;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Models\Pin;
use Wirechat\Wirechat\Models\ReplyMark;

/**
 * Holds restricted accounts and groups to their cases. Writes are refused where
 * they are stored, so every way of making one is covered.
 */
class ModerationServiceProvider extends ServiceProvider
{
    #[\Override]
    public function register(): void
    {
        $this->app->scoped(Enforcement::class);
    }

    public function boot(): void
    {
        Livewire::component('app.report', ReportDialog::class);
        // The member list with "Report" in a member's menu.
        Livewire::component('wirechat.chat.group.members', GroupMembers::class);
        Livewire::component('wirechat.chat.group.members.list', GroupMembers::class);

        Gate::before(static fn ($user, string $ability, array $arguments = []) => app(Enforcement::class)->gate($user, $ability, $arguments));

        $refuse = static fn (RestrictionAction $action, ?int $conversation = null) => app(Enforcement::class)->refuse($action, $conversation);

        $rules = static fn (int $conversation, string $kind, ?string $body = null) => app(Enforcement::class)->refuseByGroupRules($conversation, $kind, $body);
        $this->on('creating', Wirechat::messageModelClass(), static function (Message $message) use ($refuse, $rules): void {
            // Written by the group itself: a restriction must not stop somebody from joining.
            if ($message->isMembershipMessage()) {
                return;
            }

            $attachment = $message->type === MessageType::ATTACHMENT;
            $refuse($attachment ? RestrictionAction::Attachments : RestrictionAction::Messages, (int) $message->conversation_id);

            $rules((int) $message->conversation_id, $attachment ? 'attachment' : 'message', $message->body);
        });
        $this->on('updating', Wirechat::messageModelClass(), static function (Message $message) use ($refuse, $rules): void {
            if ($message->isDirty('body')) {
                $refuse(RestrictionAction::Messages, (int) $message->conversation_id);
                $rules((int) $message->conversation_id, 'edit', $message->body);
            }
        });
        $this->on('saving', Wirechat::messageReactionModelClass(), static fn (MessageReaction $reaction) => $refuse(
            RestrictionAction::Reactions, (int) $reaction->message?->conversation_id));
        $this->on('creating', Wirechat::attachmentModelClass(), static function (Attachment $file) use ($refuse, $rules): void {
            $recording = data_get($file->meta, 'recording');

            if ($file->attachable_type === (new (Wirechat::groupModelClass()))->getMorphClass()) {
                $refuse(RestrictionAction::Groups);
            } else {
                if ($recording === 'voice') {
                    $refuse(RestrictionAction::Voice);
                } elseif ($recording === 'video_message' || str_starts_with((string) $file->mime_type, 'video/')) {
                    $refuse(RestrictionAction::Video);
                }

                if ($file->attachable instanceof Message) {
                    $rules((int) $file->attachable->conversation_id, $recording === 'voice' ? 'voice' : 'file');
                }
            }
        });
        $this->on('creating', Wirechat::conversationModelClass(), static function (Conversation $conversation) use ($refuse): void {
            if (! $conversation->isSelf()) {
                $refuse($conversation->isGroup() ? RestrictionAction::Groups : RestrictionAction::NewChats);
            }
        });
        $this->on('creating', MessageRequest::class, static fn () => $refuse(RestrictionAction::NewChats));
        // Who may start chats and groups at all, when an administrator narrowed it.
        // On creation only: chats that exist keep opening.
        $this->on('creating', Wirechat::conversationModelClass(), static function (Conversation $conversation): void {
            if (! $conversation->isSelf()) {
                CreationRights::refuse($conversation->isGroup() ? 'groups' : 'chats');
            }
        });
        $this->on('creating', MessageRequest::class, static fn () => CreationRights::refuse('chats'));
        // Daily limits an administrator may set. Off until then.
        $daily = static function (string $key): void {
            $limit = (int) app(Settings::class)->get($key, 0);
            $user = Auth::user();

            if ($limit > 0 && $user instanceof User && ! $user->isStaff()) {
                abort_unless(RateLimiter::attempt($key.':'.$user->getKey(), $limit, static fn () => true, 86400), 429, __('wirechat::chat.messages.rate_limit'));
            }
        };
        $this->on('creating', Wirechat::conversationModelClass(), static function (Conversation $conversation) use ($daily): void {
            if (! $conversation->isSelf()) {
                $daily('limits.new_chats_per_day');
            }
        });
        $this->on('creating', Wirechat::inviteModelClass(), static fn () => $daily('limits.invites_per_day'));
        $this->on('saving', Wirechat::groupModelClass(), static function (Group $group) use ($refuse): void {
            if (array_diff(array_keys($group->getDirty()), ['updated_at']) !== []) {
                $refuse(RestrictionAction::Groups);
            }
        });
        $this->on('creating', Wirechat::inviteModelClass(), static fn (Invite $invite) => $refuse(RestrictionAction::Invitations));
        $this->on('creating', Pin::class, static fn (Pin $pin) => $refuse(RestrictionAction::Messages, (int) $pin->conversation_id));
        $this->on('creating', ReplyMark::class, static fn (ReplyMark $mark) => $refuse(RestrictionAction::Messages, (int) $mark->conversation_id));
        // Adding somebody else to a group. One's own joining is not an invitation.
        $this->on('creating', Wirechat::participantModelClass(), static function (Participant $member) use ($refuse): void {
            $actor = Auth::user();

            if ($member->conversation->type === ConversationType::GROUP) {
                app(Enforcement::class)->refuseClosed((int) $member->conversation_id);
                app(Enforcement::class)->refuseJoin((int) $member->conversation_id,
                    $actor !== null && (string) $member->participantable_id === (string) $actor->getAuthIdentifier());
            }

            if ($actor !== null && (string) $member->participantable_id !== (string) $actor->getAuthIdentifier()
                && $member->conversation->type === ConversationType::GROUP) {
                $refuse(RestrictionAction::Invitations);
            }
        });

        // Whose link a member came in through: directly, or after a request was accepted.
        Event::listen(MemberJoinedByInvite::class, static fn (MemberJoinedByInvite $joined) => InviteJoins::record($joined->participant, $joined->invite));
        $this->on('updated', Wirechat::joinRequestModelClass(), InviteJoins::approved(...));
        // Back after leaving: how they came in this time replaces the old answer.
        $this->on('updated', Wirechat::participantModelClass(), static function (Participant $member): void {
            if ($member->wasChanged('exited_at') && $member->exited_at === null) {
                InviteJoins::forget($member);
            }
        });

        // Who brought a member in.
        $this->on('created', Wirechat::participantModelClass(), static function (Participant $member): void {
            $actor = Auth::user();

            if ($actor instanceof User && (string) $member->participantable_id !== (string) $actor->getKey()
                && $member->conversation->type === ConversationType::GROUP && GroupSettings::available()) {
                DB::table('group_member_adds')->updateOrInsert(['participant_id' => $member->getKey()], ['added_by' => $actor->getKey(), 'created_at' => now()]);
            }
        });

        $this->on('created', Appeal::class, static function (Appeal $appeal): void {
            if (app(Settings::class)->get('admins.notify_new', false)) {
                app(Alerts::class)->send('appeals.handle', 'account::alerts.appeal_subject', [['account::alerts.appeal_line', ['number' => $appeal->restriction_id]]]);
            }
        });
        // Off by default: the groups of a blocked owner go to another of their members.
        $this->on('created', Restriction::class, static function (Restriction $case): void {
            $administrator = Auth::user();

            if ($case->isOf(SubjectType::User) && in_array($case->type, Restriction::BLOCKING, true) && $administrator instanceof User
                && app(Settings::class)->get('groups.reassign_blocked_owner', false)) {
                app(GroupManagement::class)->reassignFrom($administrator, (int) $case->subject_id);
            }
        });

        // A case waiting for the address to be confirmed ends when it is.
        Event::listen(Verified::class, static function (Verified $event): void {
            if ($event->user instanceof User && Restriction::available()) {
                app(Restrictions::class)->fulfilled($event->user, RestrictionType::Email->value);
            }
        });
    }

    /** @param class-string<Model> $model */
    private function on(string $event, string $model, callable $listener): void
    {
        Event::listen("eloquent.{$event}: {$model}", static function (Model $record) use ($listener): void {
            $listener($record);
        });
    }
}
