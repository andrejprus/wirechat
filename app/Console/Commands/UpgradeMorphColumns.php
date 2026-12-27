<?php

namespace Wirechat\Wirechat\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

class UpgradeMorphColumns extends Command
{
    #[\Override]
    protected $signature = 'wirechat:upgrade-morph-columns {--dry-run : Show what would change without applying}';

    #[\Override]
    protected $description = 'Inspect SQLite morph columns and report any required table rebuilds';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $schema = Schema::connection(null);
        $connection = $schema->getConnection();
        $driver = $connection->getDriverName();

        $this->line("<info>Driver:</info> {$driver}");
        $this->line('<info>Dry run:</info> '.($dry ? 'yes' : 'no'));

        // Membership, settings and request identities have separate contracts.
        $plans = [
            Wirechat::actionModelTable() => ['actionable_id', 'actionable_type', 'actor_id', 'actor_type'],
            Wirechat::attachmentModelTable() => ['attachable_id', 'attachable_type'],
        ];

        $unchanged = [];

        foreach ($plans as $table => $columns) {
            if (! $schema->hasTable($table)) {
                $this->warn("Skipping: {$table} does not exist.");

                continue;
            }

            $this->info("Table: {$table}");
            $definitions = $connection->usingWritePdo(fn () => $schema->getColumns($table));
            $definitions = array_column($definitions, null, 'name');

            foreach ($columns as $column) {
                if (! isset($definitions[$column])) {
                    $this->warn("  - {$column} missing, skip.");

                    continue;
                }

                $definition = $definitions[$column];
                $current = $definition['type_name'];
                // SQLite checks INT before its text rules, even for CHARINT.
                $declared = $definition['type'];
                if (stripos($declared, 'int') === false && preg_match('/char|clob|text/i', $declared)) {
                    $this->line("  - {$column}: {$current} (ok)");

                    continue;
                }

                $length = str_ends_with($column, '_id') ? 64 : 100;
                $this->line("  - {$column}: {$current} → varchar({$length})");

                $this->warn('    SQLite requires a reviewed table rebuild for this change.');
                $unchanged[] = "{$table}.{$column}";
            }
        }

        if ($dry) {
            return self::SUCCESS;
        }

        if ($unchanged !== []) {
            $this->error('Not converted: '.implode(', ', $unchanged));

            return self::FAILURE;
        }

        $this->info('Done.');

        return self::SUCCESS;
    }
}
