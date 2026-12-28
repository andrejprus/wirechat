<?php

namespace Wirechat\Wirechat\Http\Resources;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Settings\UserSettings;

/**
 * @mixin Participant
 */
class ParticipantResource extends JsonResource
{
    private ?Model $recipient = null;

    public function for(?Model $recipient): self
    {
        $this->recipient = $recipient;

        return $this;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(Request $request): array
    {
        // These fields all move when a chat is read or opened, so they are shared together.
        $sharesReadReceipts = $this->sharesReadReceipts();
        // When a chat was cleared, deleted, left or last used is its owner's alone.
        $ofAnother = $this->recipient !== null && ($this->participantable_type !== $this->recipient->getMorphClass()
            || (string) $this->participantable_id !== (string) $this->recipient->getKey());

        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'participantable_id' => $this->participantable_id,
            'participantable_type' => $this->participantable_type,
            'role' => $this->role,
            'exited_at' => $ofAnother ? null : $this->exited_at,
            'conversation_deleted_at' => $ofAnother ? null : $this->conversation_deleted_at,
            'conversation_cleared_at' => $ofAnother ? null : $this->conversation_cleared_at,
            'conversation_read_at' => $sharesReadReceipts ? $this->conversation_read_at : null,
            'last_active_at' => $sharesReadReceipts && ! $ofAnother ? $this->last_active_at : null,
            'conversation' => $this->whenLoaded('conversation', fn () => new ConversationResource($this->conversation)),
            'participantable' => $this->whenLoaded('participantable', fn () => (new WirechatUserResource($this->participantable))->for($this->recipient)),
            'created_at' => $this->created_at,
            'updated_at' => $sharesReadReceipts ? $this->updated_at : null,
        ];
    }

    /**
     * Whether the participant lets others see when they read: false when they turned
     * read receipts off. Stored values are left alone, as unread counts use them.
     *
     * The request user is deliberately ignored: while broadcasting, it is the sender.
     */
    protected function sharesReadReceipts(): bool
    {
        // Resolve without setting the relation, or `participantable` would be added to the payload.
        $owner = $this->resource->relationLoaded('participantable')
            ? $this->resource->participantable
            : $this->resource->participantable()->getResults();

        if (! $owner instanceof Model) {
            return true;
        }

        // Loading the relation keeps this to one query while the same models are
        // serialized for many recipients.
        if (method_exists($owner, 'wirechatSettings')) {
            $owner->loadMissing('wirechatSettings');
            $settings = $owner->getRelationValue('wirechatSettings')->typed_data ?? new UserSettings;
        } else {
            $settings = Wirechat::settings($owner);
        }

        return $settings->read_receipts_enabled;
    }
}
