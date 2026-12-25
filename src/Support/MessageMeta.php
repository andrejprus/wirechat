<?php

namespace Wirechat\Wirechat\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Contracts\TypedColumn;

/**
 * The `meta` column of a message. Keys it does not know are kept.
 */
final readonly class MessageMeta implements TypedColumn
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

    public function isEdited(): bool
    {
        return isset($this->data['edited_at']);
    }

    /**
     * A copy marked as edited. The encryption details describe the old text and are
     * dropped; saving the new text adds them again.
     */
    public function edited(DateTimeInterface $at): self
    {
        $data = $this->data;
        $data['edited_at'] = Carbon::instance($at)->toIso8601String();
        unset($data['encryption']);

        return new self($data);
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
