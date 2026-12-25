<?php

namespace Wirechat\Wirechat\Contracts;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

/**
 * A value object for the structured data of one JSON column.
 *
 * @extends Arrayable<string, mixed>
 */
interface TypedColumn extends Arrayable, JsonSerializable
{
    /**
     * Stored rows may hold anything, so this must accept any array.
     *
     * @param  array<array-key, mixed>  $data
     */
    public static function fromArray(array $data = []): self;

    /**
     * What to write to the column.
     *
     * @param  array<array-key, mixed>  $current  what the column holds now
     * @return array<array-key, mixed>
     */
    public function toColumn(array $current): array;
}
