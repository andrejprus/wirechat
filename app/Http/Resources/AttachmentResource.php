<?php

namespace Wirechat\Wirechat\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Attachment;

/**
 * @mixin Attachment
 */
class AttachmentResource extends JsonResource
{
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
            'attachable_id' => $this->attachable_id,
            'attachable_type' => $this->attachable_type,
            // The stored name is the address of the file on a public disk.
            'file_path' => Wirechat::storage()->protectsAttachments() ? null : $this->file_path,
            'url' => $this->url,
            'mime_type' => $this->mime_type,
            'recording' => $this->when($this->typed_meta->recording() !== null, fn () => $this->typed_meta->recording()),
            'duration' => $this->when($this->typed_meta->recording() !== null, fn () => $this->typed_meta->duration()),
        ];
    }
}
