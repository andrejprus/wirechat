<?php

namespace Wirechat\Wirechat\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Support\MediaOptimizer;
use Wirechat\Wirechat\Support\MessageSignatures;
use Wirechat\Wirechat\Support\Thumbnails;
use Wirechat\Wirechat\Support\VideoMetadata;

/**
 * Takes the metadata out of attachments stored before it was removed on the way
 * in: pictures keep their kind and pixels, videos and audio containers are not
 * encoded again. Only files that carry metadata are written anew, and the old
 * file goes once no row names it. Only counts unless --force is given; a second
 * run finds nothing left.
 */
class CleanPhotos extends Command
{
    #[\Override]
    protected $signature = 'wirechat:clean-photos
        {--force : Rewrite the files and delete the originals, which cannot be undone}';

    #[\Override]
    protected $description = 'Removes metadata from stored pictures, videos and audio that still carry it (dry run unless --force)';

    public function handle(MessageSignatures $signatures): int
    {
        $force = (bool) $this->option('force');
        $counts = array_fill_keys([$force ? 'rewritten' : 'to rewrite', 'clean', 'missing', 'cannot be cleaned', 'failed signature', 'failed'], 0);

        Wirechat::attachmentModelClass()::query()->withoutGlobalScopes()
            ->where(static fn ($query) => $query->where('mime_type', 'like', 'image/%')
                ->orWhere('mime_type', 'like', 'video/%')->orWhere('mime_type', 'like', 'audio/%')
                ->orWhere('mime_type', 'application/ogg'))
            ->lazyById(100)
            ->each(function (Attachment $attachment) use ($signatures, $force, &$counts): void {
                $workspace = VideoMetadata::workspace();

                try {
                    File::ensureDirectoryExists($workspace);
                    $outcome = $this->cleanOne($attachment, $signatures, $workspace, $force);
                } catch (Throwable $failure) {
                    report($failure);
                    $outcome = 'failed';
                } finally {
                    File::deleteDirectory($workspace);
                }

                $counts[$outcome]++;

                if ($outcome !== 'clean' && $outcome !== 'rewritten') {
                    $this->line("Attachment {$attachment->getKey()}: {$outcome}");
                }
            });

        $this->table(['Files', 'Count'], array_map(null, array_keys($counts), array_values($counts)));

        return $counts['failed'] === 0 && $counts['cannot be cleaned'] === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function cleanOne(Attachment $attachment, MessageSignatures $signatures, string $workspace, bool $force): string
    {
        $old = (string) $attachment->file_path;
        $disk = Storage::disk(Wirechat::storage()->diskOf($old));

        if (! $disk->exists($old)) {
            return 'missing';
        }

        $source = $workspace.'/source';
        $target = $workspace.'/clean';
        $stream = $disk->readStream($old);

        if (! is_resource($stream) || file_put_contents($source, $stream) === false) {
            return 'failed';
        }

        $done = MediaOptimizer::withoutMetadata($source, $target);

        if ($done === null) {
            return 'clean';
        }

        // A replaced file must not get a signature of this application's.
        if (! $signatures->fileIntact($attachment)) {
            return 'failed signature';
        }

        if ($done === false) {
            return 'cannot be cleaned';
        }

        if (! $force) {
            return 'to rewrite';
        }

        $extension = pathinfo($old, PATHINFO_EXTENSION);
        $name = Str::random(40).($extension === '' ? '' : '.'.$extension);
        $path = trim(dirname($old).'/'.$name, './');
        $copy = fopen($target, 'rb');

        if ($copy === false || ! $disk->put($path, $copy) || ! hash_equals((string) hash_file('sha256', $target), (string) $signatures->hashFile($path))) {
            $disk->delete($path);

            return 'failed';
        }

        $size = (int) filesize($target);

        // Saving signs the row again, with the hash of the new file.
        $replaced = $attachment->getConnection()->transaction(function () use ($attachment, $old, $path, $name, $size, $disk): bool {
            $current = $attachment->newQueryWithoutScopes()->lockForUpdate()->find($attachment->getKey());

            return $current !== null && (string) $current->file_path === $old && $current->update([
                'file_path' => $path,
                'file_name' => $name,
                'url' => $disk->url($path),
                'meta' => ['size' => $size] + (array) $current->meta,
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
