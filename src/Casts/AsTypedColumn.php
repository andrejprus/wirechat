<?php

namespace Wirechat\Wirechat\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Wirechat\Wirechat\Contracts\TypedColumn;

/**
 * Exposes a JSON column as a value object under a second attribute name, e.g.
 * `typed_meta` for `meta`. The column itself keeps its own cast and stays an array.
 *
 * Reading and writing go through the model, so a subclass that casts the column
 * differently (encrypted, `AsArrayObject`, an accessor) keeps working.
 *
 * @implements CastsAttributes<TypedColumn, TypedColumn|array<array-key, mixed>|null>
 */
class AsTypedColumn implements CastsAttributes
{
    /**
     * Without this Eloquent would write every object that was read back to the
     * column on save, rewriting stored data that nobody changed.
     */
    public bool $withoutObjectCaching = true;

    /**
     * @param  class-string<TypedColumn>  $type
     */
    public function __construct(protected string $type, protected string $column) {}

    public function get(Model $model, string $key, mixed $value, array $attributes): TypedColumn
    {
        return $this->type::fromArray($this->columnData($model));
    }

    /**
     * @return array<string, mixed>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value !== null) {
            if (is_array($value)) {
                $value = $this->type::fromArray($value);
            }

            if (! $value instanceof $this->type) {
                throw new InvalidArgumentException("The [{$key}] attribute takes {$this->type}, an array or null.");
            }

            $current = $this->columnData($model);
            $data = $value->toColumn($current);

            // Equal data is not written, so what is stored stays as it is.
            if ($data === $current) {
                return [];
            }

            $value = $data === [] ? null : $data;
        }

        $model->setAttribute($this->column, $value);

        // Eloquent replaces the attributes it held before this call with what is returned.
        return [$this->column => $model->getAttributes()[$this->column] ?? null];
    }

    /**
     * @return array<array-key, mixed>
     */
    protected function columnData(Model $model): array
    {
        $data = $model->getAttributeValue($this->column);

        if ($data instanceof Arrayable) {
            return $data->toArray();
        }

        if (is_object($data)) {
            $data = json_decode((string) json_encode($data), true);
        }

        return is_array($data) ? $data : [];
    }
}
