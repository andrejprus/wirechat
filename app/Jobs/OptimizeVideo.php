<?php

namespace Wirechat\Wirechat\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Support\AttachmentMeta;
use Wirechat\Wirechat\Support\MediaOptimizer;
use Wirechat\Wirechat\Support\MessageSignatures;

/**
 * Replaces a sent video by its smaller transcode and deletes the original. Until
 * then, and whenever that cannot be done, the original is what people are served.
 */
class OptimizeVideo implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    /**
     * Unlimited: a queue hands a job out again while it still runs, and the lock
     * ends that second run at once instead of recording a failure.
     */
    public int $tries = 0;

    public function __construct(public int|string $attachmentId) {}

    /** Never runs inside the sender's request. */
    public static function for(Attachment $attachment): void
    {
        $connection = (string) config('queue.default');

        if ($connection === 'failover') {
            $connection = (string) config('queue.connections.failover.connections.0');
        }

        // Without a queue the video stays as it is: losing a send to it would be worse.
        rescue(static function () use ($attachment, $connection): void {
            $job = new self($attachment->getKey());

            if (config("queue.connections.{$connection}.driver") === 'sync') {
                dispatch($job)->afterResponse();
            } else {
                dispatch($job->onConnection($connection));
            }
        });
    }

    public function handle(MessageSignatures $signatures): void
    {
        if (MediaOptimizer::binary('ffmpeg') === null) {
            Log::warning('Wirechat cannot make a video smaller: ffmpeg was not found.');

            return;
        }

        $lock = Cache::lock('wirechat:optimize-video:'.$this->attachmentId, $this->timeout + 60);

        if (! $lock->get()) {
            return;
        }

        $directory = storage_path('framework/cache/media-'.Str::random(16));

        try {
            $this->optimize($signatures, $directory);
        } finally {
            File::deleteDirectory($directory);
            $lock->release();
        }
    }

    private function optimize(MessageSignatures $signatures, string $directory): void
    {
        $model = Wirechat::attachmentModelClass();
        $attachment = $model::query()->find($this->attachmentId);

        // A replaced file must not get a signature of this application's.
        if ($attachment === null || ! str_starts_with((string) $attachment->mime_type, 'video/') || ! $signatures->fileIntact($attachment)) {
            return;
        }

        $old = (string) $attachment->file_path;
        $disk = Storage::disk(Wirechat::storage()->diskOf($old));
        File::ensureDirectoryExists($directory);
        $source = $directory.'/source';
        $target = $directory.'/video.mp4';

        if (! $disk->exists($old) || ! file_put_contents($source, $disk->readStream($old))
            || ! MediaOptimizer::video($source, $target) || filesize($target) >= filesize($source)) {
            return;
        }

        $name = Str::random(40).'.mp4';
        $path = trim(Wirechat::storage()->attachmentsDirectory().'/'.$name, '/');
        $stream = fopen($target, 'rb');
        $stored = $stream !== false && $disk->put($path, $stream);

        if (is_resource($stream)) {
            fclose($stream);
        }

        if (! $stored) {
            $disk->delete($path);

            return;
        }

        $signatures->hashFile($path);
        $measured = AttachmentMeta::fromLocalPath($target, 'video/mp4', (int) filesize($target))->toArray();

        $replaced = $attachment->getConnection()->transaction(function () use ($model, $old, $path, $name, $disk, $measured): bool {
            $attachment = $model::query()->lockForUpdate()->find($this->attachmentId);

            // Deleted or changed in the meantime.
            if ($attachment === null || (string) $attachment->file_path !== $old) {
                return false;
            }

            $original = pathinfo((string) $attachment->getRawOriginal('original_name'), PATHINFO_FILENAME);

            return $attachment->update([
                'file_path' => $path,
                'file_name' => $name,
                'original_name' => ($original === '' ? 'video' : $original).'.mp4',
                'mime_type' => 'video/mp4',
                'url' => $disk->url($path),
                'meta' => $measured + (array) $attachment->meta,
            ]);
        });

        $disk->delete($replaced ? $old : $path);
    }
}
