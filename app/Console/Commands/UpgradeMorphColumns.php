<?php

namespace Wirechat\Wirechat\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

class UpgradeMorphColumns extends Command
{
    #[\Override]
    protected $signature = 'wirechat:upgrade-morph-columns {--dry-run : Show what would change without applying}';

    #[\Override]
    protected $description = 'Convert numeric action and attachment morph columns to strings';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $schema = Schema::connection(null);
        $driver = $schema->getConnection()->getDriverName();

        $this->line("<info>Driver:</info> {$driver}");
        $this->line('<info>Dry run:</info> '.($dry ? 'yes' : 'no'));

        // Membership, settings and request identities have separate contracts.
        $plans = [
            Wirechat::actionModelTable() => ['actionable_id', 'actionable_type', 'actor_id', 'actor_type'],
            Wirechat::attachmentModelTable() => ['attachable_id', 'attachable_type'],
        ];

        $changes = [];
        $unchanged = [];

        foreach ($plans as $table => $columns) {
            if (! $schema->hasTable($table)) {
                $this->warn("Skipping: {$table} does not exist.");

                continue;
            }

            $this->info("Table: {$table}");
            $definitions = array_column($schema->getColumns($table), null, 'name');

            foreach ($columns as $column) {
                if (! isset($definitions[$column])) {
                    $this->warn("  - {$column} missing, skip.");

                    continue;
                }

                $definition = $definitions[$column];
                $current = $definition['type_name'];
                if (in_array($current, ['string', 'varchar', 'char', 'bpchar', 'text', 'longtext', 'mediumtext', 'tinytext'], true)) {
                    $this->line("  - {$column}: {$current} (ok)");

                    continue;
                }

                $length = str_ends_with($column, '_id') ? 64 : 100;
                $this->line("  - {$column}: {$current} → varchar({$length})");

                if ($driver === 'sqlite') {
                    $this->warn('    SQLite: in-place ALTER not supported; consider a table rebuild.');
                    $unchanged[] = "{$table}.{$column}";

                    continue;
                }

                // change() drops omitted modifiers. Leave custom definitions to the host.
                if (! in_array($current, ['tinyint', 'smallint', 'mediumint', 'int', 'integer', 'bigint', 'int2', 'int4', 'int8'], true)
                    || $definition['auto_increment'] || $definition['generation'] !== null
                    || $definition['default'] !== null || $definition['comment'] !== null) {
                    $this->warn('    Custom definition requires a reviewed migration.');
                    $unchanged[] = "{$table}.{$column}";

                    continue;
                }

                if ($driver === 'pgsql' && ($parent = $this->incompatibleParent($schema, $column)) !== null) {
                    $this->warn("    PostgreSQL cannot safely join {$table}.{$column} as text to {$parent}.id. Migrate the related keys together.");
                    $unchanged[] = "{$table}.{$column}";

                    continue;
                }

                $changes[$table][$column] = [$length, $definition['nullable']];
            }
        }

        // Inspect both tables before the first DDL. Only the migrations own indexes.
        if ($dry) {
            return self::SUCCESS;
        }

        if ($unchanged !== []) {
            $this->error('Not converted: '.implode(', ', $unchanged));

            return self::FAILURE;
        }

        foreach ($changes as $table => $columns) {
            $schema->table($table, function (Blueprint $blueprint) use ($columns, $driver) {
                foreach ($columns as $column => [$length, $nullable]) {
                    $field = $blueprint->string($column, $length)->nullable($nullable)->change();
                    if ($driver === 'pgsql') {
                        // Only the fixed column names above are used in this expression.
                        $field->using($column.'::text');
                    } elseif (in_array($driver, ['mysql', 'mariadb'], true) && str_ends_with($column, '_id')) {
                        $field->charset('ascii')->collation('ascii_bin');
                    }
                }
            });
            foreach (array_keys($columns) as $column) {
                $this->info("    Updated {$column}.");
            }
        }

        $this->info('Done.');

        return self::SUCCESS;
    }

    // A one-sided conversion breaks correlated lookups on PostgreSQL (42883).
    private function incompatibleParent(Builder $schema, string $column): ?string
    {
        $targets = match ($column) {
            'actionable_id' => [Wirechat::messageModelTable(), Wirechat::participantModelTable(), Wirechat::conversationModelTable()],
            'actor_id' => [Wirechat::participantModelTable()],
            'attachable_id' => [Wirechat::messageModelTable(), Wirechat::groupModelTable()],
            default => [],
        };
        foreach ($targets as $target) {
            $id = array_find($schema->getColumns($target), fn ($part) => $part['name'] === 'id');
            if ($id && ! in_array($id['type_name'], ['varchar', 'bpchar', 'text'], true)) {
                return $target;
            }
        }

        return null;
    }
}
