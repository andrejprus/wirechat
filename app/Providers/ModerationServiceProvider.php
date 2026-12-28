<?php

namespace App\Providers;

use App\Models\User;
use App\Moderation\Enforcement;
use App\Moderation\Restriction;
use App\Moderation\Restrictions;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\MessageType;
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
        Gate::before(static fn ($user, string $ability, array $arguments = []) => app(Enforcement::class)->gate($user, $ability, $arguments));

        $refuse = static fn (string $action, ?int $conversation = null) => app(Enforcement::class)->refuse($action, $conversation);

        $this->on('creating', Wirechat::messageModelClass(), static fn (Message $message) => $refuse(
            $message->type === MessageType::ATTACHMENT ? 'attachments' : 'messages', (int) $message->conversation_id));
        $this->on('updating', Wirechat::messageModelClass(), static function (Message $message) use ($refuse): void {
            if ($message->isDirty('body')) {
                $refuse('messages', (int) $message->conversation_id);
            }
        });
        $this->on('saving', Wirechat::messageReactionModelClass(), static fn (MessageReaction $reaction) => $refuse(
            'reactions', (int) $reaction->message?->conversation_id));
        $this->on('creating', Wirechat::attachmentModelClass(), static function (Attachment $file) use ($refuse): void {
            $recording = data_get($file->meta, 'recording');

            if ($file->attachable_type === (new (Wirechat::groupModelClass()))->getMorphClass()) {
                $refuse('groups');
            } elseif ($recording === 'voice') {
                $refuse('voice');
            } elseif ($recording === 'video_message' || str_starts_with((string) $file->mime_type, 'video/')) {
                $refuse('video');
            }
        });
        $this->on('creating', Wirechat::conversationModelClass(), static function (Conversation $conversation) use ($refuse): void {
            if (! $conversation->isSelf()) {
                $refuse($conversation->isGroup() ? 'groups' : 'new_chats');
            }
        });
        $this->on('creating', MessageRequest::class, static fn () => $refuse('new_chats'));
        $this->on('saving', Wirechat::groupModelClass(), static function (Group $group) use ($refuse): void {
            if (array_diff(array_keys($group->getDirty()), ['updated_at']) !== []) {
                $refuse('groups');
            }
        });
        $this->on('creating', Wirechat::inviteModelClass(), static fn (Invite $invite) => $refuse('invitations'));
        $this->on('creating', Pin::class, static fn (Pin $pin) => $refuse('messages', (int) $pin->conversation_id));
        // Adding somebody else to a group. One's own joining is not an invitation.
        $this->on('creating', Wirechat::participantModelClass(), static function (Participant $member) use ($refuse): void {
            $actor = Auth::user();

            if ($member->conversation->type === ConversationType::GROUP) {
                app(Enforcement::class)->refuseClosed((int) $member->conversation_id);
            }

            if ($actor !== null && (string) $member->participantable_id !== (string) $actor->getAuthIdentifier()
                && $member->conversation->type === ConversationType::GROUP) {
                $refuse('invitations');
            }
        });

        // A case waiting for the address to be confirmed ends when it is.
        Event::listen(Verified::class, static function (Verified $event): void {
            if ($event->user instanceof User && Restriction::available()) {
                app(Restrictions::class)->fulfilled($event->user, 'email');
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
