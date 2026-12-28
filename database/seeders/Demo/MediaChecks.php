<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Services\Account\ProfilePhoto;
use finfo;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\InteractsWithAttachmentDownloads;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Support\MediaOptimizer;
use Wirechat\Wirechat\Support\Thumbnails;

final readonly class MediaChecks
{
    private Ownership $ownership;

    public function __construct(private Manifest $m)
    {
        $this->ownership = new Ownership($m);
    }

    /** Re-create only an absent, still-owned file with its original exact checksum. */
    public function restoreMissing(MediaLibrary $library): int
    {
        $restored = 0;
        foreach ($this->assets()->cursor() as $file) {
            $path = $this->ownership->path($file);
            if (file_exists($path)) {
                continue;
            }
            $source = $file->source;
            if (str_starts_with($file->fixture, 'portrait/')) {
                $person = (int) substr($file->fixture, 9);
                $bytes = ProfilePhoto::encode($library->portrait($person));
            } elseif (str_starts_with($source, 'documents/')) {
                [, , $bytes] = Documents::fromSource($source);
            } else {
                $bytes = (string) file_get_contents($library->source($source)['path']);
                if (str_starts_with($file->mime, 'image/')) {
                    $bytes = MediaOptimizer::clean($bytes)['bytes'] ?? $bytes;
                }
            }
            Dataset::ensure(hash('sha256', $bytes) === $file->sha256, "Cannot reproduce missing {$file->fixture} from the available sources.");
            Storage::disk($file->disk)->makeDirectory(dirname($file->path));
            $handle = @fopen($path, 'xb');
            Dataset::ensure((bool) $handle, "Refusing to overwrite {$file->fixture}.");
            try {
                Dataset::ensure(fwrite($handle, $bytes) === strlen($bytes), "Failed restoring {$file->fixture}.");
            } finally {
                fclose($handle);
            }
            if ($file->disk === 'local') {
                chmod($path, 0600);
            }
            $restored++;
        }

        return $restored;
    }

    private function assets(): Builder
    {
        return $this->m->files()->where('fixture', 'not like', 'report/%')->where('fixture', '<>', 'access');
    }

    /** @param array<int,User> $users */
    public function validate(array $users): array
    {
        $m = $this->m;
        $reader = new finfo(FILEINFO_MIME_TYPE);
        $avatars = $covers = $sources = [];
        $verified = 0;
        foreach ($this->assets()->cursor() as $file) {
            $path = $this->ownership->path($file);
            $key = $file->fixture;
            $verified++;
            if (! isset($sources[$file->sha256])) {
                $mime = $reader->file($path);
                $dimension = null;
                if ($mime === 'image/jpeg' || $mime === 'image/webp') {
                    $image = @imagecreatefromstring((string) file_get_contents($path));
                    Dataset::ensure((bool) $image, "Undecodable picture at {$key}.");
                    $dimension = [imagesx($image), imagesy($image)];
                    unset($image);
                }
                if ($mime === 'application/pdf') {
                    $pdf = file_get_contents($path);
                    Dataset::ensure(str_starts_with($pdf, '%PDF-1.4') && preg_match('/startxref\n(\d+)\n%%EOF\n\z/', $pdf, $match)
                        && substr($pdf, (int) $match[1], 4) === 'xref', "Malformed PDF at {$key}.");
                }
                if ($mime === 'video/mp4') {
                    $data = file_get_contents($path);
                    Dataset::ensure(str_contains($data, 'moov') && str_contains($data, 'mdat')
                        && $file->width > 0 && $file->height > 0, "Invalid clip at {$key}.");
                }
                $sources[$file->sha256] = [$mime, $dimension];
            }
            [$mime, $dimensions] = $sources[$file->sha256];
            Dataset::ensure($mime === $file->mime && (! $dimensions || $dimensions === [$file->width, $file->height]), "Incorrect MIME or dimensions at {$key}.");
            if (str_starts_with($key, 'portrait/')) {
                $person = (int) substr($key, 9);
                Dataset::ensure(isset($users[$person]) && ProfilePhoto::path($users[$person]) === $file->path
                    && $file->bytes <= 524288 && $dimensions === [512, 512]
                    && ! isset($avatars[$file->sha256]) && filled($users[$person]->wirechat_avatar_url),
                    "Missing account route, invalid or duplicate portrait at {$key}.");
                $avatars[$file->sha256] = $person;
            } elseif (str_starts_with($key, 'cover/') && (int) substr($key, 6) <= 10) {
                Dataset::ensure(! isset($covers[$file->sha256]) && $dimensions !== null, "Duplicate or invalid cover at {$key}.");
                $covers[$file->sha256] = true;
            }
        }
        Dataset::ensure($verified === $m->rows('attachment')->count() + count($avatars)
            && count($avatars) === ($m->spec->media ? $m->spec->users : 0), 'File count differs from the owned attachment and account rows.');

        $sample = $pending = null;
        $panel = Wirechat::getPanel('chats');
        $rows = $m->joined('attachment')
            ->leftJoin('demo_files as files', function ($join): void {
                $join->on('files.dataset', '=', 'ownership.dataset')->on('files.fixture', '=', 'ownership.fixture');
            })->select('item.*', 'files.path as owned_path', 'files.bytes as owned_size', 'files.mime as owned_mime', 'ownership.fixture');
        foreach ($rows->cursor() as $row) {
            /** @var Attachment $attachment */
            $attachment = $m->models['attachment']->newFromBuilder((array) $row);
            $key = $row->fixture;
            $cover = str_starts_with($key, 'cover/');
            $extension = pathinfo($row->file_path, PATHINFO_EXTENSION);
            $expected = ['image/jpeg' => 'jpg', 'image/webp' => 'webp', 'application/pdf' => 'pdf', 'video/mp4' => 'mp4', 'audio/mpeg' => 'mp3', 'text/plain' => 'txt'];
            if ($row->mime_type === 'audio/mpeg') {
                Dataset::ensure($attachment->isVoiceMessage() && $attachment->typed_meta->duration() === match ($row->original_name) {
                    'offline.mp3' => 6, 'query.mp3' => 7, default => -1,
                }, "Invalid voice note at {$key} (#{$row->id}).");
            }
            if ($row->original_name === RecordedNotes::VIDEO) {
                Dataset::ensure($attachment->isVideoMessage() && $attachment->typed_meta->duration() === 5,
                    "Invalid video note at {$key} (#{$row->id}).");
            }
            Dataset::ensure($row->owned_path === $row->file_path && $row->file_name === basename($row->file_path)
                && $row->owned_size === $attachment->typed_meta->size() && $row->owned_mime === $row->mime_type
                && $row->attachable_type === $m->models[$cover ? 'group' : 'message']->getMorphClass()
                && pathinfo($row->original_name, PATHINFO_EXTENSION) === $extension && ($expected[$row->mime_type] ?? null) === $extension
                && filled($attachment->url), "Invalid stored attachment at {$key} (#{$row->id}).");
            if ($attachment->isImage() && $panel->hasImageThumbnails() && Thumbnails::available()) {
                Dataset::ensure(filled($attachment->thumbnailUrl('small', $panel)), "Missing thumbnail route at {$key}.");
            }
            if (str_starts_with($key, 'story/private/1/')) {
                $sample ??= $attachment;
            }
            if (str_starts_with($key, 'request/')) {
                $pending ??= $attachment;
            }
        }

        $checks = 0;
        if ($sample) {
            $this->checkAccess($sample, $users[1], true);
            $this->checkAccess($sample, $users[3], false);
            $checks += 2;
        }
        if ($pending) {
            $source = $pending->attachable;
            $recipient = $source instanceof Message ? $source->conversation?->latestPendingMessageRequest()?->recipient : null;
            if (! $recipient instanceof User) {
                throw new \InvalidArgumentException("Missing request recipient for attachment #{$pending->id}.");
            }
            $this->checkAccess($pending, $recipient, false);
            $checks++;
        }

        return ['validated_files' => $verified, 'download_permissions' => $checks, 'distinct_portraits' => count($avatars)];
    }

    private function checkAccess(Attachment $attachment, User $viewer, bool $allowed): void
    {
        $guard = auth()->guard();
        $previous = $guard->user();
        try {
            $guard->setUser($viewer);
            $check = new class
            {
                use InteractsWithAttachmentDownloads;

                public function test(Attachment $attachment): void
                {
                    $this->authorizeAttachmentDownload($attachment);
                }
            };
            $check->test($attachment);
            Dataset::ensure($allowed, "Unexpected download access for #{$attachment->id}.");
        } catch (HttpExceptionInterface $exception) {
            Dataset::ensure(! $allowed && $exception->getStatusCode() === 404, "Incorrect download denial for #{$attachment->id}.");
        } finally {
            $previous ? $guard->setUser($previous) : $guard->forgetUser();
        }
    }
}
