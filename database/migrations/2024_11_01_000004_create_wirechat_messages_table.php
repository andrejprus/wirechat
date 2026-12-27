<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $usesUuid = Wirechat::usesUuid();
        Schema::create(Wirechat::messageModelTable(), function (Blueprint $table) use ($usesUuid) {
            $table->id();

            if ($usesUuid) {
                $table->uuid('conversation_id');
            } else {
                $table->unsignedBigInteger('conversation_id');
            }
            $table->foreign('conversation_id')->references('id')->on(Wirechat::conversationModelTable())->cascadeOnDelete();

            $table->foreignId('participant_id')->references('id')->on(Wirechat::participantModelTable())->cascadeOnDelete();

            $table->unsignedBigInteger('reply_id')->nullable();
            $table->foreign('reply_id')->references('id')->on(Wirechat::messageModelTable())->nullOnDelete();

            $table->text('body')->nullable();
            $table->string('type')->default('text');

            $table->timestamp('kept_at')->nullable()->comment('filled when a message is kept from disappearing');

            $table->softDeletes();
            $table->timestamps();

            // Indexes for optimization
            $table->index(['conversation_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());
        $connection = $schema->getConnection();
        // An unqualified DROP can target a host's same-named temporary table.
        [$namespace, $name] = $schema->parseSchemaAndTable(Wirechat::messageModelTable(), true);
        $table = $namespace.'.'.$name;

        if (! $connection->scalar('pragma foreign_keys', [], false)
            || ! $connection->usingWritePdo(fn () => $schema->hasColumn($table, 'reply_id'))) {
            $schema->dropIfExists($table);

            return;
        }

        // SQLite deletes each row during DROP. The later reply index is already
        // gone, so SET NULL would scan every remaining message for each parent.
        // Exclude nulls even if ANALYZE saw a history with no replies. The
        // lookup disappears with the table, or rolls back if a host FK blocks it.
        // A deferred constraint may fail only on COMMIT, leaving SQLite in a
        // transaction. Keep the original depth so we can undo this step alone.
        $level = $connection->transactionLevel();
        $connection->beginTransaction();
        try {
            $grammar = $connection->getQueryGrammar();
            $target = $grammar->wrapTable($name);
            $prefix = $grammar->wrap($namespace).'.';
            $index = 'wc_drop_replies_'.hash('xxh3', $target);
            while ($connection->scalar("select 1 from {$prefix}sqlite_master where name = ? collate nocase", [$index], false)) {
                $index .= '_';
            }

            $connection->statement("create index {$prefix}{$index} on {$target} (reply_id) where reply_id is not null");
            $schema->dropIfExists($table);
            $connection->commit();
        } catch (Throwable $failure) {
            $connection->rollBack($level);

            throw $failure;
        }
    }
};
