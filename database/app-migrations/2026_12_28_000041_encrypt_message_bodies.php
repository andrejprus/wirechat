<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Services\WirechatEncryption;

/**
 * Encrypts the texts written before this application switched encryption on. Signatures cover
 * the plain text, so they stay as they are. Without the switch nothing is changed.
 */
return new class extends Migration
{
    // VACUUM cannot run inside a transaction; the rows have one of their own.
    public $withinTransaction = false;

    public function up(): void
    {
        $encryption = app(WirechatEncryption::class);
        $table = (new (Wirechat::messageModelClass()))->getTable();

        if (! $encryption->isEnabled() || ! Schema::hasTable($table)) {
            return;
        }

        DB::transaction(function () use ($encryption, $table): void {
            // Only these two columns: no message counts as edited.
            DB::table($table)->select(['id', 'body', 'meta'])->chunkById(200, function ($rows) use ($encryption, $table): void {
                foreach ($rows as $row) {
                    $meta = $row->meta === null ? null : json_decode((string) $row->meta, true);

                    // Meta that is no JSON object cannot carry the mark of an encrypted text.
                    if ($row->meta !== null && ! is_array($meta)) {
                        continue;
                    }

                    $values = [];
                    $changed = $meta;

                    if (is_string($row->body) && $row->body !== ''
                        && ! (isset($meta['encryption']) && str_starts_with($row->body, WirechatEncryption::PREFIX))) {
                        $stored = $encryption->encryptStringForStorage($row->body, $meta);
                        $this->check($encryption->decryptStringFromStorage($stored['body'], $stored['meta']) === $row->body, $row->id);
                        $values['body'] = $stored['body'];
                        $changed = $stored['meta'];
                    }

                    $quote = $changed['quote'] ?? null;

                    if (is_array($quote) && is_string($quote['text'] ?? null) && $quote['text'] !== '' && ! isset($quote['meta']['encryption'])) {
                        $stored = $encryption->encryptStringForStorage($quote['text'], []);
                        $this->check($encryption->decryptStringFromStorage($stored['body'], $stored['meta']) === $quote['text'], $row->id);
                        $changed['quote']['text'] = $stored['body'];
                        $changed['quote']['meta'] = $stored['meta'];
                    }

                    if ($changed !== $meta) {
                        $values['meta'] = json_encode($changed, JSON_THROW_ON_ERROR);
                    }

                    if ($values !== []) {
                        DB::table($table)->where('id', $row->id)->update($values);
                    }
                }
            });
        });

        $this->compact();
    }

    /** The plain texts would stay readable in free pages and in the write-ahead log. */
    private function compact(): void
    {
        if (DB::transactionLevel() > 0 || DB::connection()->getDatabaseName() === ':memory:') {
            return;
        }

        DB::statement('VACUUM');
        DB::statement('PRAGMA wal_checkpoint(TRUNCATE)');
    }

    private function check(bool $readsBack, int|string $id): void
    {
        if (! $readsBack) {
            throw new RuntimeException('Message '.$id.' would not read back; nothing was changed.');
        }
    }
};
