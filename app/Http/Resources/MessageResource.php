<?php

namespace Wirechat\Wirechat\Http\Resources;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Wirechat\Wirechat\Models\Message;

/**
 * @mixin Message
 */
class MessageResource extends JsonResource
{
    private ?int $previewBudget = null;

    private ?Model $recipient = null;

    private bool $hideBody = false;

    public function for(?Model $recipient): self
    {
        $this->recipient = $recipient;

        return $this;
    }

    /** For a recipient who turned message previews off. */
    public function withoutBody(): self
    {
        $this->hideBody = true;

        return $this;
    }

    public function asReverbPreview(int $requestBytes): self
    {
        // The HTTP headers, route, participant, group and notification settings
        // share Reverb's request buffer with the encoded preview.
        $this->previewBudget = max(intdiv($requestBytes, 2), $requestBytes - 4096);

        return $this;
    }

    private function serializedBody(): ?string
    {
        $body = $this->hideBody ? null : $this->body;
        // Even a control byte expands to at most seven bytes after both encodings.
        if ($body === null || $this->previewBudget === null || strlen($body) * 7 + 6 <= $this->previewBudget) {
            return $body;
        }

        // The Pusher client nests a JSON string inside the JSON event envelope.
        $encoded = json_encode(json_encode($body, JSON_THROW_ON_ERROR), JSON_THROW_ON_ERROR);
        if (strlen($encoded) <= $this->previewBudget) {
            return $body;
        }

        // One non-BMP character can use two escaped UTF-16 code units (14 bytes).
        $length = min(160, intdiv($this->previewBudget, 14) - 1);

        return $length > 0 ? mb_substr($body, 0, $length).'…' : '';
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'body' => $this->serializedBody(),
            'type' => $this->type,
            'conversation' => $this->when($this->conversation !== null, fn () => new ConversationResource($this->conversation)),
            'user' => $this->when($this->user, fn () => (new WirechatUserResource($this->user))->for($this->recipient)),
            'sendable' => $this->when($this->user, fn () => (new WirechatUserResource($this->user))->for($this->recipient)), // backwards compatibility
            'participant' => $this->whenLoaded('participant', fn () => (new ParticipantResource($this->participant))->for($this->recipient)),
            'has_attachment' => $this->hasAttachment(),
            'attachment' => $this->whenLoaded('attachment', fn () => new AttachmentResource($this->attachment)),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
