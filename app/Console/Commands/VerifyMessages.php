<?php

namespace Wirechat\Wirechat\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\MessageSignatures;

/** Checks every stored message and file. Prints counts and ids, never contents. */
class VerifyMessages extends Command
{
    #[\Override]
    protected $signature = 'wirechat:verify-messages
        {--strict : Count unsigned rows as failures}
        {--chunk=500 : Rows per read}';

    #[\Override]
    protected $description = 'Verifies the signatures of all messages and attachments';

    public function handle(MessageSignatures $signatures): int
    {
        $messages = Wirechat::messageModel();
        $attachments = Wirechat::attachmentModel();

        if (! $signatures->ready($messages) || ! $signatures->ready($attachments)) {
            $this->error('Run the migrations first.');

            return self::FAILURE;
        }

        $strict = $this->option('strict') || $signatures->strict();
        $chunk = max(1, (int) $this->option('chunk'));
        $table = $messages->getTable();
        $members = Wirechat::participantModel()->getTable();

        $ok = $unsigned = 0;
        $failed = [];

        $messages->getConnection()->table($table)
            ->leftJoin($members, "{$members}.id", '=', "{$table}.participant_id")
            ->select("{$table}.*", "{$members}.participantable_type as sender_type", "{$members}.participantable_id as sender_id")
            ->chunkById($chunk, function ($rows) use ($signatures, &$ok, &$unsigned, &$failed): void {
                foreach ($rows as $row) {
                    $row = (array) $row;
                    $status = $signatures->messageStatus($row);

                    if ($status === MessageSignatures::OK
                        && $signatures->signedSender($row) !== [(string) $row['sender_type'], (string) $row['sender_id']]) {
                        $status = MessageSignatures::FAILED;
                    }

                    match ($status) {
                        MessageSignatures::OK => $ok++,
                        MessageSignatures::UNSIGNED => $unsigned++,
                        default => $failed[] = $row['id'],
                    };
                }
            }, "{$table}.id", 'id');

        $this->line("Messages ok: {$ok}, unsigned: {$unsigned}, failed: ".count($failed));
        $this->listIds('Failed message ids', $failed);

        $fileOk = $fileUnsigned = $missing = 0;
        $fileFailed = [];
        $disk = Storage::disk(Wirechat::storage()->disk());

        $attachments->getConnection()->table($attachments->getTable())
            ->chunkById($chunk, function ($rows) use ($signatures, $strict, $disk, &$fileOk, &$fileUnsigned, &$missing, &$fileFailed): void {
                foreach ($rows as $row) {
                    $status = $signatures->attachmentStatus((array) $row);

                    if ($status === MessageSignatures::UNSIGNED) {
                        $fileUnsigned++;

                        continue;
                    }

                    $path = (string) $row->file_path;

                    if ($status === MessageSignatures::OK && ! $disk->exists($path)) {
                        $missing++;

                        continue;
                    }

                    // Signed while the file was absent: only strict mode refuses it.
                    if ($status === MessageSignatures::OK && $row->content_hash === null && ! $strict) {
                        $fileUnsigned++;

                        continue;
                    }

                    $hash = $status === MessageSignatures::OK ? $signatures->hashFile($path) : null;
                    $signatures->forgetHash($path);

                    if ($hash !== null && is_string($row->content_hash) && hash_equals($row->content_hash, $hash)) {
                        $fileOk++;
                    } else {
                        $fileFailed[] = $row->id;
                    }
                }
            });

        $this->line("Attachments ok: {$fileOk}, unsigned: {$fileUnsigned}, file missing: {$missing}, failed: ".count($fileFailed));
        $this->listIds('Failed attachment ids', $fileFailed);

        return $failed === [] && $fileFailed === [] && (! $strict || $unsigned + $fileUnsigned === 0)
            ? self::SUCCESS : self::FAILURE;
    }

    /** @param  list<int|string>  $ids */
    private function listIds(string $label, array $ids): void
    {
        if ($ids !== []) {
            $this->line($label.': '.implode(', ', $ids));
        }
    }
}
