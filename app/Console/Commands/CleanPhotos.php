<?php

namespace Wirechat\Wirechat\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Support\AttachmentMeta;
use Wirechat\Wirechat\Support\MediaOptimizer;
use Wirechat\Wirechat\Support\MessageSignatures;
use Wirechat\Wirechat\Support\Thumbnails;

/**
 * Takes the metadata out of pictures stored before photoMetadataStripping():
 * each becomes a clean WebP (an animation keeps its kind) and the original is
 * deleted. Only counts unless --force is given; a second run finds nothing left.
 */
class CleanPhotos extends Command
{
    #[\Override]
    protected $signature = 'wirechat:clean-photos
        {--force : Rewrite the files and delete the originals, which cannot be undone}';

    #[\Override]
    protected $description = 'Re-encodes stored pictures that still carry metadata (dry run unless --force)';

    public function handle(MessageSignatures $signatures): int
    {
        $quality = MediaOptimizer::cleaningQuality();

        if ($quality === null) {
            $this->error('No panel has photoMetadataStripping() on.');

            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        $counts = array_fill_keys([$force ? 'rewritten' : 'to rewrite', 'already clean', 'missing', 'unreadable', 'failed signature', 'failed'], 0);

        Wirechat::attachmentModelClass()::query()->withoutGlobalScopes()->where('mime_type', 'like', 'image/%')->lazyById(100)
            ->each(function (Attachment $attachment) use ($signatures, $quality, $force, &$counts): void {
                try {
                    $outcome = $this->cleanOne($attachment, $signatures, $quality, $force);
                } catch (Throwable $failure) {
                    report($failure);
                    $outcome = 'failed';
                }

                $counts[$outcome]++;

                if (in_array($outcome, ['missing', 'unreadable', 'failed signature', 'failed'], true)) {
                    $this->warn("Attachment {$attachment->getKey()}: {$outcome}");
                }
            });

        $this->table(['Pictures', 'Count'], array_map(null, array_keys($counts), array_values($counts)));

        return $counts['failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function cleanOne(Attachment $attachment, MessageSignatures $signatures, int $quality, bool $force): string
    {
        $old = (string) $attachment->file_path;
        $disk = Storage::disk(Wirechat::storage()->diskOf($old));

        if (! $disk->exists($old)) {
            return 'missing';
        }

        $bytes = (string) $disk->get($old);

        if (MediaOptimizer::isClean($bytes)) {
            return 'already clean';
        }

        // A replaced file must not get a signature of this application's.
        if (! $signatures->fileIntact($attachment)) {
            return 'failed signature';
        }

        $image = MediaOptimizer::clean($bytes, null, $quality);

        if ($image === null) {
            return 'unreadable';
        }

        if (! $force) {
            return 'to rewrite';
        }

        $name = Str::random(40).'.'.$image['extension'];
        $path = trim(dirname($old).'/'.$name, './');

        if (! $disk->put($path, $image['bytes'])) {
            $disk->delete($path);

            return 'failed';
        }

        $signatures->hashFile($path);
        $original = pathinfo((string) $attachment->getRawOriginal('original_name'), PATHINFO_FILENAME);

        $replaced = $attachment->getConnection()->transaction(function () use ($attachment, $old, $path, $name, $original, $image, $disk): bool {
            $current = $attachment->newQueryWithoutScopes()->lockForUpdate()->find($attachment->getKey());

            return $current !== null && (string) $current->file_path === $old && $current->update([
                'file_path' => $path,
                'file_name' => $name,
                'original_name' => ($original === '' ? 'photo' : $original).'.'.$image['extension'],
                'mime_type' => $image['mime'],
                'url' => $disk->url($path),
                'meta' => AttachmentMeta::fromBytes($image['bytes'], $image['mime'])->toArray() + (array) $current->meta,
            ]);
        });

        if (! $replaced) {
            $disk->delete($path);

            return 'failed';
        }

        // Another row may name the same file.
        if (! $attachment->newQueryWithoutScopes()->where('file_path', $old)->exists()) {
            $disk->delete($old);
            Thumbnails::delete($old);
        }

        return 'rewritten';
    }
}
