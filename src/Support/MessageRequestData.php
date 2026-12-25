<?php

namespace Wirechat\Wirechat\Support;

use Wirechat\Wirechat\Contracts\TypedColumn;

/**
 * The `data` column of a message request. Keys it does not know are kept.
 */
final readonly class MessageRequestData implements TypedColumn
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

    /** Messages the sender has claimed while the request was pending. */
    public function pendingMessages(): int
    {
        return (int) ($this->data['pending_messages'] ?? 0);
    }

    public function withPendingMessages(int $count): self
    {
        return new self(array_merge($this->data, ['pending_messages' => $count]));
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
