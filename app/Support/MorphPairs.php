<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Eloquent\Model;

final class MorphPairs
{
    /**
     * Limits a query to the rows that point at one model.
     *
     * @param  Builder  $query
     */
    public static function one($query, Model|Authenticatable $model, string $name): void
    {
        $query->where("{$name}_id", $model->getKey())
            ->where("{$name}_type", $model->getMorphClass());
    }

    /**
     * Limits a query to the rows that point at one of the models.
     *
     * One condition per morph type, not per model: databases limit how deep an
     * expression may be, and search results have no upper bound.
     *
     * @param  Builder  $query
     * @param  iterable<Model>  $models
     */
    public static function constrain($query, iterable $models, string $name): void
    {
        $query->where(function ($query) use ($models, $name): void {
            foreach (collect($models)->groupBy(fn (Model $model): string => $model->getMorphClass()) as $type => $ofType) {
                $query->orWhere(fn ($pair) => $pair
                    ->where("{$name}_type", $type)
                    ->whereIn("{$name}_id", $ofType->map->getKey()->all()));
            }
        });
    }
}
