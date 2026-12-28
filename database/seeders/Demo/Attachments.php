<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Support\AttachmentMeta;
use Wirechat\Wirechat\Support\MediaOptimizer;

final class Attachments
{
    private const array NAMES = [
        1 => 'bernardine-garden cathedral-square uzupis neris vilnius-roofs autumn-path city-bus exhibition gediminas-frost',
        2 => 'laptop keyboard workbench architecture network-rack pairing chat-mockup morning-build meetup',
        3 => 'blue-hatchback lake-road charging tyres luggage car-interior car-meet winter trakai-castle',
        4 => 'porto-waterfront italian-street polish-square beach greek-island lisbon-tram baltic-forest packing italy-map',
        5 => 'kitchen-light kitchen-dark pendant shelving floor-plan paint-samples oak-floor bedroom signs-sketchbook',
        6 => 'bruno-park luna oliver moka simba bella toys dog-park sleepy-bruno',
        7 => 'sunset monochrome lens fog facades shadows prints tripod contact-sheet',
        8 => 'syrniki pizza pasta cappuccino dessert cold-beet-soup bread brunch pastel-de-nata',
        9 => 'workstation vision chip chart documents embeddings gpu robot red-mug',
        10 => 'office-chair city-bike camera books laptop vase guitar table four-cups',
    ];

    private array $metadata = [];

    public function __construct(private readonly Manifest $m, private readonly MediaLibrary $library) {}

    public function hasVideoNote(): bool
    {
        $panel = Wirechat::getPanel('chats');

        return $this->m->spec->usesBundledScenes() && $panel->hasVideoMessages() && $panel->getVideoMessageMaxDuration() >= 5
            && $this->library->source('Scenes/2/motion.mp4')['bytes'] <= $panel->getVideoMessageMaxUploadSize() * 1024;
    }

    public function cover(Group $group, int $number, int $topic): void
    {
        $id = "Scenes/{$topic}/cover.jpg";
        $source = $this->library->source($id);
        $file = new UploadedFile($source['path'], "cover-{$topic}.jpg", 'image/jpeg', test: true);
        $cover = $group->storeCoverPhoto($file);
        // The application may recompress a cover, so its size is read from the stored file.
        $disk = Storage::disk(Wirechat::storage()->groupPhotoDisk());
        $cover->meta = AttachmentMeta::fromLocalPath(
            $disk->path($cover->file_path), $cover->mime_type, $disk->size($cover->file_path)
        )->toArray();
        $cover->saveOrFail();
        $this->m->own('attachment', "cover/{$number}", $cover);
        $this->m->file("cover/{$number}", Wirechat::storage()->groupPhotoDisk(), $cover->file_path, $id,
            $cover->mime_type, $source['width'], $source['height']);
    }

    private function meta(array $source): array
    {
        return $this->metadata[$source['id']] ??= AttachmentMeta::fromLocalPath(
            $source['path'], $source['mime'], $source['bytes']
        )->toArray();
    }

    /** Each attachment gets its own file so that deleting one never affects another. */
    public function deliver(Message $message, string $key, int $topic, string $file, ?object $repair = null, string $locale = 'ru'): void
    {
        $owned = $repair ? $this->m->files()->where('fixture', $key)->first() : null;
        if ($file === 'notes.txt' || $file === 'report.pdf') {
            $date = $message->created_at->copy()->setTimezone('Europe/Vilnius')->toDateString();
            $pdf = $file === 'report.pdf' || $this->m->spec->number("document:{$key}", 2) === 0;
            $id = $owned->source ?? "documents/{$topic}/{$date}/".($pdf ? 'pdf' : 'txt')
                ."/{$locale}/".$this->m->spec->number("edition:{$key}", 1000000);
            [$name, $mime, $bytes] = Documents::fromSource($id);
            $meta = AttachmentMeta::fromArray(['size' => strlen($bytes)])->toArray();
            $source = [];
        } else {
            $voice = str_ends_with($file, '.mp3');
            $video = $file === RecordedNotes::VIDEO;
            $album = str_starts_with($file, 'album/');
            $id = match (true) {
                $voice => "Recordings/{$file}",
                $video => 'Scenes/2/motion.mp4',
                $album => "Albums/{$topic}/".basename($file),
                default => "Scenes/{$topic}/{$file}",
            };
            $source = $this->library->source($id);
            $name = match (true) {
                $voice, $video => $file,
                str_starts_with($file, 'album/listing-') => substr(basename($file), 8),
                $file === 'motion.mp4' => 'sketch-'.$topic.'.mp4',
                default => explode(' ', self::NAMES[$topic])[(int) basename($file) - 1].($album ? '-02.jpg' : '.jpg'),
            };
            $bytes = file_get_contents($source['path']);
            $mime = $source['mime'];
            $meta = $this->meta($source);
            // Stored as every other picture is: drawn anew, without what it says about itself.
            if (str_starts_with($mime, 'image/')) {
                $image = MediaOptimizer::clean($bytes);
                Dataset::ensure($image !== null, "Unreadable picture at {$key}.");
                [$bytes, $mime] = [$image['bytes'], $image['mime']];
                $name = pathinfo($name, PATHINFO_FILENAME).'.'.$image['extension'];
                $meta = AttachmentMeta::fromBytes($bytes, $mime)->toArray();
            }
            if ($voice || $video) {
                $meta = AttachmentMeta::fromArray($meta)
                    ->withRecording($voice ? 'voice' : 'video_message', $voice ? (int) round($source['seconds']) : 5)->toArray();
            }
        }

        $storage = Wirechat::storage();
        $disk = Storage::disk($storage->messageDisk());
        if ($repair) {
            Dataset::ensure($owned && $owned->source === $id && hash_equals($owned->sha256, hash('sha256', $bytes)),
                "The original source changed at {$key}.");
            $path = $owned->path;
            $basename = basename($path);
        } else {
            $basename = bin2hex(random_bytes(20)).'.'.pathinfo($name, PATHINFO_EXTENSION);
            $path = trim($storage->attachmentsDirectory().'/'.$this->m->directory().'/'.$basename, '/');
            Dataset::ensure(! $disk->exists($path), "Storage collision for {$key}.");
            $message->getConnection()->afterRollBack(static fn () => $disk->delete($path));
            Dataset::ensure($disk->put($path, $bytes, $storage->visibility()), "Unable to store {$key}.");
        }
        $attachment = $message->attachment()->make([
            'file_path' => $path, 'file_name' => $basename, 'original_name' => $name,
            'mime_type' => $mime, 'url' => $disk->url($path), 'meta' => $meta,
        ])->forceFill(['created_at' => $message->created_at, 'updated_at' => $message->created_at]);
        if ($repair) {
            $attachment->forceFill(['id' => $repair->record_id])->saveOrFail();

            return;
        }
        $attachment->saveOrFail();
        $this->m->own('attachment', $key, $attachment);
        $this->m->file($key, $storage->messageDisk(), $path, $id, $mime, $source['width'] ?? null, $source['height'] ?? null);
    }
}
