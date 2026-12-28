<?php

namespace Wirechat\Wirechat\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\Thumbnails;

/**
 * Moves message files, their resized copies and leftovers that no record points
 * to from the public disk to wirechat.storage.private_disk. Paths stay the same,
 * so no row is written and no signature changes. Group photos stay unless
 * wirechat.storage.protect_group_photos is on. Safe to run again.
 */
class PrivatizeAttachments extends Command
{
    #[\Override]
    protected $signature = 'wirechat:privatize-attachments
        {--dry-run : Only count what would be moved}
        {--remove : Delete each original once its copy has the same SHA-256}';

    #[\Override]
    protected $description = 'Copies message files to the private disk and, on request, removes the originals';

    public function handle(): int
    {
        $storage = Wirechat::storage();
        $private = $storage->privateDisk();

        if ($private === null) {
            $this->error('Set wirechat.storage.private_disk (WIRECHAT_PRIVATE_DISK) to a disk other than the public one first.');

            return self::FAILURE;
        }

        $from = Storage::disk($storage->disk());
        $to = Storage::disk($private);
        $location = static fn (string $disk): array => array_intersect_key(
            (array) config("filesystems.disks.{$disk}"),
            array_flip(['driver', 'root', 'bucket', 'prefix', 'endpoint', 'host']),
        );

        if ($location($storage->disk()) == $location($private)) {
            $this->error('Both disks point at the same place.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $remove = (bool) $this->option('remove');
        [$paths, $kept, $leftovers] = $this->paths($from);
        $counts = ['to move' => 0, 'copied' => 0, 'removed' => 0, 'already private' => 0, 'kept for groups' => count($kept), 'missing' => 0, 'failed' => 0];

        foreach ($paths as $path => $required) {
            try {
                if (! $from->exists($path)) {
                    if ($to->exists($path)) {
                        $counts['already private']++;
                    } elseif ($required) {
                        $counts['missing']++;
                    }

                    continue;
                }

                // A link from one folder into the other: removing would delete the only copy.
                if (is_file($from->path($path)) && is_file($to->path($path)) && realpath($from->path($path)) === realpath($to->path($path))) {
                    throw new \RuntimeException('Both disks hold one and the same file.');
                }

                if ($dryRun) {
                    $counts['to move']++;

                    continue;
                }

                $hash = $this->hash($from, $path);

                if (! $to->exists($path)) {
                    $this->copy($from, $to, $path, $hash);
                    $counts['copied']++;
                } elseif (! hash_equals($hash, $this->hash($to, $path))) {
                    throw new \RuntimeException('The private disk already holds a different file.');
                }

                if ($remove) {
                    if (! $from->delete($path)) {
                        throw new \RuntimeException('The original could not be removed.');
                    }

                    $counts['removed']++;
                }
            } catch (Throwable $exception) {
                $counts['failed']++;
                $this->warn("{$path}: {$exception->getMessage()}");
            }
        }

        $this->line(($dryRun ? 'Dry run. ' : '').'Files to keep private and leftovers ('.$leftovers.' without a record):');

        foreach ($counts as $label => $count) {
            $this->line("  {$label}: {$count}");
        }

        return $counts['failed'] === 0 && $counts['missing'] === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * What belongs on the private disk (true when a record needs the file), what
     * a group photo keeps public, and how many files no record names.
     *
     * @return array{array<string, bool>, array<string, true>, int}
     */
    private function paths(Filesystem $from): array
    {
        $attachments = Wirechat::attachmentModel();
        $message = Wirechat::messageModel()->getMorphClass();
        $paths = $kept = [];
        $variants = static fn (string $path): array => array_map(
            static fn (string $size): string => Thumbnails::path($path, $size),
            array_keys(Thumbnails::SIZES),
        );

        // The raw table: no model scope may hide a file.
        foreach ($attachments->getConnection()->table($attachments->getTable())->select('id', 'attachable_type', 'file_path')->lazyById(500) as $row) {
            $path = (string) $row->file_path;

            if ($row->attachable_type !== $message && ! Wirechat::storage()->protectsGroupPhotos()) {
                foreach ([$path, ...$variants($path)] as $public) {
                    $kept[$public] = true;
                }

                continue;
            }

            $paths[$path] = true;

            foreach ($variants($path) as $copy) {
                $paths[$copy] ??= false;
            }
        }

        $leftovers = 0;

        foreach ($from->allFiles(Wirechat::storage()->attachmentsDirectory()) as $path) {
            // A newer file may belong to an upload whose record is not stored yet.
            if (! isset($paths[$path]) && ! isset($kept[$path]) && ! str_starts_with(basename($path), '.')
                && $from->lastModified($path) < now()->subHour()->timestamp) {
                $paths[$path] = false;
                $leftovers++;
            }
        }

        $kept = array_filter($kept, static fn (string $path): bool => $from->exists($path), ARRAY_FILTER_USE_KEY);

        return [array_diff_key($paths, $kept), $kept, $leftovers];
    }

    /** Written under another name first, so that half a file is never read. */
    private function copy(Filesystem $from, Filesystem $to, string $path, string $hash): void
    {
        $part = $path.'.part-'.Str::random(8);
        $stream = $from->readStream($path);

        try {
            if (! is_resource($stream) || ! $to->writeStream($part, $stream)
                || ! hash_equals($hash, $this->hash($to, $part)) || ! $to->move($part, $path)) {
                throw new \RuntimeException('The copy did not arrive whole.');
            }
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }

            if ($to->exists($part)) {
                $to->delete($part);
            }
        }
    }

    private function hash(Filesystem $disk, string $path): string
    {
        $stream = $disk->readStream($path);

        if (! is_resource($stream)) {
            throw new \RuntimeException('The file cannot be read.');
        }

        $context = hash_init('sha256');
        hash_update_stream($context, $stream);
        fclose($stream);

        return hash_final($context);
    }
}
