<?php

namespace Wirechat\Wirechat\Support;

use Wirechat\Wirechat\Contracts\TypedColumn;
use Wirechat\Wirechat\Models\Invite;

/**
 * The `data` column of a join request: the invite link it came through, as it was then.
 * Keys it does not know are kept.
 */
final readonly class JoinRequestData implements TypedColumn
{
    /**
     * @param  array<array-key, mixed>  $data
     */
    private function __construct(private array $data) {}

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromArray(array $data = []): self
    {
        return new self($data);
    }

    public static function fromInvite(Invite $invite): self
    {
        return new self(['invite_id' => $invite->getKey(), 'token' => $invite->token]);
    }

    public function inviteId(): int|string|null
    {
        $id = $this->data['invite_id'] ?? null;

        return is_int($id) || is_string($id) ? $id : null;
    }

    public function token(): ?string
    {
        $token = $this->data['token'] ?? null;

        return is_string($token) ? $token : null;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function toColumn(array $current): array
    {
        return $this->data;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->data;
    }
}
