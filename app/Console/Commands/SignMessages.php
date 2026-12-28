<?php

namespace Wirechat\Wirechat\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\MessageSignatures;

/** Signs the rows written before signatures existed. Only the new columns are written. */
class SignMessages extends Command
{
    #[\Override]
    protected $signature = 'wirechat:sign-messages
        {--chunk=200 : Rows per transaction}
        {--force : Sign unsigned rows although strict mode already calls them tampered}';

    #[\Override]
    protected $description = 'Signs unsigned messages and attachments';

    public function handle(MessageSignatures $signatures): int
    {
        $messages = Wirechat::messageModel();
        $attachments = Wirechat::attachmentModel();

        if (! $signatures->ready($messages) || ! $signatures->ready($attachments)) {
            $this->error('Run the migrations first.');

            return self::FAILURE;
        }

        // In strict mode an unsigned row was not written by the application.
        if ($signatures->strict() && ! $this->option('force')) {
            $this->error('Strict mode is on. Signing now would approve rows nobody verified; pass --force to do it anyway.');

            return self::FAILURE;
        }

        $chunk = max(1, (int) $this->option('chunk'));
        $signed = $missing = 0;
        $failed = [];

        $messages->getConnection()->table($messages->getTable())->whereNull('signature')
            ->chunkById($chunk, function ($rows) use ($messages, $signatures, &$signed, &$failed): void {
                $messages->getConnection()->transaction(function () use ($rows, $messages, $signatures, &$signed, &$failed): void {
                    foreach ($rows as $row) {
                        try {
                            $sender = $signatures->sender($messages, $row->participant_id);
                            $signed += $messages->getConnection()->table($messages->getTable())
                                ->where('id', $row->id)->whereNull('signature')
                                ->update($signatures->signMessage((array) $row, $sender));
                        } catch (Throwable) {
                            $failed[] = $row->id;
                        }
                    }
                });
            });

        $this->line("Messages signed: {$signed}, failed: ".count($failed));
        $this->listIds('Failed message ids', $failed);

        $signedFiles = 0;
        $disk = Storage::disk(Wirechat::storage()->disk());

        $attachments->getConnection()->table($attachments->getTable())->whereNull('signature')
            ->chunkById($chunk, function ($rows) use ($attachments, $signatures, $disk, &$signedFiles, &$missing): void {
                // Files are read before the write lock is taken.
                $values = [];
                foreach ($rows as $row) {
                    $hash = $signatures->hashFile((string) $row->file_path);
                    $missing += $hash === null && ! $disk->exists((string) $row->file_path) ? 1 : 0;
                    $values[$row->id] = $signatures->signAttachment((array) $row, $hash);
                    $signatures->forgetHash((string) $row->file_path);
                }

                $attachments->getConnection()->transaction(function () use ($values, $attachments, &$signedFiles): void {
                    foreach ($values as $id => $columns) {
                        $signedFiles += $attachments->getConnection()->table($attachments->getTable())
                            ->where('id', $id)->whereNull('signature')->update($columns);
                    }
                });
            });

        $this->line("Attachments signed: {$signedFiles}, of them without a file: {$missing}");

        return $failed === [] ? self::SUCCESS : self::FAILURE;
    }

    /** @param  list<int|string>  $ids */
    private function listIds(string $label, array $ids): void
    {
        if ($ids !== []) {
            $this->line($label.': '.implode(', ', $ids));
        }
    }
}
