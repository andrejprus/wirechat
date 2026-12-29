<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Illuminate\Validation\ValidationException;
use Wirechat\Wirechat\Enums\WriteState;

/** What a write of the composer came to, and what its sender is told about it. */
final readonly class Written
{
    private function __construct(
        public WriteState $state,
        public ?string $warning = null,
        public ?ValidationException $invalid = null,
    ) {}

    public static function done(): self
    {
        return new self(WriteState::Done);
    }

    public static function repeated(): self
    {
        return new self(WriteState::Repeated);
    }

    public static function unchanged(): self
    {
        return new self(WriteState::Unchanged);
    }

    public static function invalid(ValidationException $invalid): self
    {
        return new self(WriteState::Invalid, $invalid->validator->errors()->first(), $invalid);
    }

    public static function full(string $warning): self
    {
        return new self(WriteState::Full, $warning);
    }

    public static function incomplete(): self
    {
        return new self(WriteState::Incomplete);
    }
}
