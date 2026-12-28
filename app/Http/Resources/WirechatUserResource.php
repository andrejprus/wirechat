<?php

namespace Wirechat\Wirechat\Http\Resources;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Services\Privacy;

/**
 * @mixin Model
 */
class WirechatUserResource extends JsonResource
{
    private ?Model $recipient = null;

    /**
     * Who the payload is for. Needed where the signed-in user is somebody else,
     * as while broadcasting: a photo hidden from them is left out.
     */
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
        $hidden = $this->recipient !== null && $this->resource instanceof Model
            && ! app(Privacy::class)->allows($this->resource, $this->recipient, PrivacySetting::PROFILE_PHOTO);

        $subtitle = $this->wirechat_subtitle;
        $private = filled($subtitle) && $this->resource instanceof Model && ($this->recipient !== null
            ? ! app(Privacy::class)->allows($this->resource, $this->recipient, PrivacySetting::PROFILE)
            : ! app(Privacy::class)->showsProfile($this->resource));

        return [
            'id' => $this->getKey(),
            'type' => $this->getMorphClass(),
            'wirechat_name' => $this->wirechat_name,
            'wirechat_avatar_url' => $hidden ? null : $this->wirechat_avatar_url,
            'wirechat_subtitle' => $private ? null : $subtitle,
        ];
    }
}
