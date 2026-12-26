<?php

namespace Wirechat\Wirechat\Queries;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Support\Like;

/** Shared by the peer and self branches of one search, never by subsequent requests. */
final class ParticipantSearch
{
    /** @var array<string, array<string, list<string>>> */
    private array $columns = [];

    /** @param array<array-key, string> $fields */
    public function __construct(
        private readonly array $fields,
        private readonly string $needle,
        private readonly ?Closure $columnExists = null,
    ) {}

    /** @param Builder<covariant Model> $query */
    public function apply(Builder $query): void
    {
        $connection = $query->getModel()->getConnection();
        $table = $query->getModel()->getTable();
        $key = spl_object_id($connection).':'.$connection->getDatabaseName().':'.$connection->getTablePrefix();
        $this->columns[$key][$table] ??= $connection->getSchemaBuilder()->getColumnListing($table);

        $query->where(function (Builder $where) use ($key, $table): void {
            $searched = false;

            foreach ($this->fields as $field) {
                $present = $this->columnExists
                    ? ($this->columnExists)($table, $field, $this->columns[$key])
                    : in_array($field, $this->columns[$key][$table], true);

                if ($present) {
                    Like::orWhereContains($where, $field, $this->needle);
                    $searched = true;
                }
            }

            // Laravel drops an empty group, which would match every account.
            if (! $searched) {
                $where->whereRaw('0 = 1');
            }
        });
    }
}
