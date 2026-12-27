<?php

namespace Wirechat\Wirechat\Livewire\Attributes;

use Livewire\Attribute;
use ReflectionNamedType;
use ReflectionProperty;

/** Allow whole fields and individual entries of a flat array, before Livewire tries to traverse a scalar or upload. */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class FlatInput extends Attribute
{
    public function update(string $path, mixed $value): void
    {
        $field = $this->getName();
        $type = (new ReflectionProperty($this->getComponent(), $field))->getType();
        $name = $type instanceof ReflectionNamedType ? $type->getName() : null;

        if ($path !== $field) {
            abort_unless($name === 'array' && substr_count($path, '.') === 1, 422);

            return;
        }

        if ($value === null && $type?->allowsNull()) {
            return;
        }

        // Livewire has already hydrated numeric input. Mixed fields keep their own validation rules.
        $valid = match ($name) {
            'array' => is_array($value),
            'int' => is_int($value),
            'bool', 'string' => is_scalar($value),
            default => true,
        };

        abort_unless($valid, 422);
    }
}
