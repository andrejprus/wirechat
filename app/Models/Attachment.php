<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Mime\MimeTypes;
use Throwable;
use Wirechat\Wirechat\Casts\AsTypedColumn;
use Wirechat\Wirechat\Database\Factories\AttachmentFactory;
use Wirechat\Wirechat\Enums\StorageVisibility;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Concerns\HasTypedColumns;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\AttachmentMeta;
use Wirechat\Wirechat\Support\FileName;
use Wirechat\Wirechat\Support\Like;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\Support\MediaDuration;
use Wirechat\Wirechat\Support\MessageSignatures;
use Wirechat\Wirechat\Support\Thumbnails;

/**
 * @property int $id
 * @property string $attachable_type
 * @property int $attachable_id
 * @property string $file_path
 * @property string $file_name
 * @property string $original_name
 * @property string $url
 * @property string $mime_type
 * @property array<string, mixed>|null $meta
 * @property AttachmentMeta $typed_meta `meta` as a value object
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Model|\Eloquent $attachable
 * @property-read string $clean_mime_type
 * @property-read string $extension
 * @property-read int|null $size
 * @property-read string|null $formatted_size
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Attachment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Attachment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Attachment query()
 * @method static \Illuminate\Database\Eloquent\Builder|Attachment whereAttachableId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Attachment whereAttachableType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Attachment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Attachment whereFileName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Attachment whereFilePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Attachment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Attachment whereMimeType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Attachment whereOriginalName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Attachment whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Attachment whereUrl($value)
 *
 * @mixin \Eloquent
 */
class Attachment extends Model
{
    use HasFactory;
    use HasTypedColumns;

    protected const array GENERIC_MIME_TYPES = [
        'application/octet-stream',
        'application/x-empty',
        'inode/x-empty',
    ];

    protected const array IMAGE_EXTENSIONS = [
        'png',
        'jpg',
        'jpeg',
        'gif',
        'webp',
        'bmp',
        'svg',
        'avif',
        'heic',
        'heif',
    ];

    protected const array VIDEO_EXTENSIONS = [
        'mp4',
        'mov',
        'avi',
        'wmv',
        'webm',
        'm4v',
        'mkv',
    ];

    #[\Override]
    protected $fillable = ['attachable_id', 'attachable_type', 'file_path', 'file_name', 'mime_type', 'url', 'original_name', 'meta'];

    /** @var list<string> */
    #[\Override]
    protected $hidden = ['content_hash', 'signature', 'signature_key'];

    /** The columns whose change needs a new signature. */
    private const array SIGNED = ['attachable_type', 'attachable_id', 'file_path', 'file_name', 'original_name', 'mime_type', 'meta'];

    #[\Override]
    protected $casts = [
        'meta' => 'array',
    ];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('attachments');

        parent::__construct($attributes);
    }

    /** Whether the stored row was changed outside the application. The file is not read. */
    public function isTampered(): bool
    {
        if (! $this->exists) {
            return false;
        }

        $signatures = app(MessageSignatures::class);
        $status = $signatures->attachmentStatus($this->original);
        $tampered = $status === MessageSignatures::FAILED
            || ($status === MessageSignatures::UNSIGNED && $signatures->strict());

        if ($tampered) {
            $signatures->report('attachment', $this->getKey());
        }

        return $tampered;
    }

    /**
     * A name that fails its signature is never shown. The sender chose the rest, so
     * it is shown and saved only in a form that fits what is stored.
     */
    public function getOriginalNameAttribute(?string $value): ?string
    {
        if ($this->isTampered()) {
            return __('wirechat::chat.labels.attachment');
        }

        return $value === null ? null
            : FileName::safe($value, $this->attributes['mime_type'] ?? null, $this->attributes['file_name'] ?? $this->attributes['file_path'] ?? null);
    }

    #[\Override]
    protected function getAttributesForInsert()
    {
        $signatures = app(MessageSignatures::class);

        if ($signatures->ready($this)) {
            $row = $this->attributes + ['meta' => null];
            $this->attributes = $signatures->signAttachment($row, $signatures->hashFile((string) ($row['file_path'] ?? ''))) + $this->attributes;
        }

        return parent::getAttributesForInsert();
    }

    /** Sign a changed row again, but never one that already failed its check. */
    #[\Override]
    protected function getDirtyForUpdate()
    {
        $dirty = parent::getDirtyForUpdate();
        $signatures = app(MessageSignatures::class);

        if (array_intersect_key($dirty, array_flip(self::SIGNED)) === [] || ! $signatures->ready($this)) {
            return $dirty;
        }

        $stored = $this->newQueryWithoutScopes()->whereKey($this->getKey())->toBase()->first();

        if ($stored === null) {
            return $dirty;
        }

        $stored = (array) $stored;
        $status = $signatures->attachmentStatus($stored);

        if ($status === MessageSignatures::FAILED || ($status === MessageSignatures::UNSIGNED && $signatures->strict())) {
            return $dirty;
        }

        $row = $dirty + $stored;
        $hash = isset($dirty['file_path']) || $status === MessageSignatures::UNSIGNED
            ? $signatures->hashFile((string) $row['file_path']) : $stored['content_hash'];
        $columns = $signatures->signAttachment($row, $hash);
        $this->attributes = $columns + $this->attributes;

        return $dirty + $columns;
    }

    #[\Override]
    protected function typedColumns(): array
    {
        return ['typed_meta' => AsTypedColumn::class.':'.AttachmentMeta::class.',meta'];
    }

    /**
     * since you have a non-standard namespace;
     * the resolver cannot guess the correct namespace for your Factory class.
     * so we exlicilty tell it the correct namespace
     */
    protected static function newFactory()
    {
        return AttachmentFactory::new();
    }

    #[\Override]
    protected static function booted(): void
    {
        // A group's cover is an attachment, so a new or removed photo arrives here.
        $coverChanged = static function (Attachment $media): void {
            if ($media->attachable_type === Wirechat::groupModel()->getMorphClass()) {
                $conversationId = Wirechat::groupModelClass()::query()->whereKey($media->attachable_id)->value('conversation_id');

                app(LiveUpdates::class)->conversation($media, $conversationId, 'info');
                app(LiveUpdates::class)->nameOrPhoto($media, $conversationId);
            }
        };

        static::created($coverChanged);
        static::deleted($coverChanged);

        static::deleted(function (Attachment $media) {
            // Both disks: a copy may have been left behind on the public one.
            foreach (Wirechat::storage()->disks() as $disk) {
                if (Storage::disk($disk)->exists($media->file_path)) {
                    Storage::disk($disk)->delete($media->file_path);
                }
            }

            Thumbnails::delete((string) $media->file_path);
        });
    }

    /**
     * Get the full URL of the attachment based on the configured storage disk.
     *
     * This attribute dynamically generates the correct file URL, whether stored locally
     * or on an external disk like S3. If the file path is not set, it returns null.
     */
    protected function url(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attributes) => $this->protectedUrl($attributes)
                ?? $this->generateUrl($attributes['file_path'] ?? null)
        );
    }

    /**
     * The address of a resized copy, or null where the panel, the server or the
     * kind of file leaves only url. The route asks the same as a download.
     */
    public function thumbnailUrl(string $size = 'large', ?Panel $panel = null): ?string
    {
        $panel ??= app(PanelRegistry::class)->getCurrent();

        if (! $panel?->hasImageThumbnails() || ! $this->exists || ! Thumbnails::supports($this) || ! Thumbnails::available()) {
            return null;
        }

        return Wirechat::storage()->fileRoute('wirechat.attachment.image', [
            'attachment' => $this->getKey(),
            'size' => $size,
            'panel' => $panel->getId(),
        ], Wirechat::storage()->linkMinutes());
    }

    /**
     * The membership-checked address of a message attachment, when
     * wirechat.storage.protect_attachments is on. The invite page shows group
     * photos to people who are not members, so with protect_group_photos their
     * address is a short-lived signed one instead of a membership-checked one.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function protectedUrl(array $attributes): ?string
    {
        $key = $attributes[$this->getKeyName()] ?? null;

        $storage = Wirechat::storage();
        $type = $attributes['attachable_type'] ?? null;

        if ($key !== null && $type === Wirechat::groupModel()->getMorphClass() && $storage->protectsGroupPhotos()) {
            return $storage->fileRoute('wirechat.group-photo', ['attachment' => $key], $storage->linkMinutes() ?? 60);
        }

        if ($key === null || ! $storage->protectsAttachments() || $type !== Wirechat::messageModel()->getMorphClass()) {
            return null;
        }

        return $storage->fileRoute('wirechat.attachment', [
            'attachment' => $key,
            'panel' => app(PanelRegistry::class)->getCurrent()?->getId(),
        ], $storage->linkMinutes());
    }

    /**
     * Generate the URL for the attachment.
     *
     * @param  string|null  $path  The file path of the attachment.
     * @return string|null The generated URL for the attachment.
     */
    protected function generateUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $diskVisibility = Wirechat::storage()->visibility();
        $storageDisk = Wirechat::storage()->disk();

        $disk = Storage::disk($storageDisk);

        // If the disk is set to private, generate a temporary URL
        if ($diskVisibility === StorageVisibility::PRIVATE->value) {
            return $disk->temporaryUrl($path, now()->addMinutes(5));
        }

        return $disk->url($path);
    }

    /**
     * Get the attachable model instance.
     *
     * @return MorphTo<Model, $this>
     */
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeNameContains(Builder $query, string $needle): void
    {
        $query->where(fn (Builder $name) => Like::orWhereContains($name, 'original_name', $needle));
    }

    public function scopeRecorded(Builder $query): void
    {
        $query->whereNotNull('meta->recording');
    }

    public function scopeNotRecorded(Builder $query): void
    {
        $query->whereNull('meta->recording');
    }

    /** Images and videos. */
    public function scopeVisual(Builder $query): void
    {
        $query->where(fn (Builder $kind) => $kind->where('mime_type', 'like', 'image/%')->orWhere('mime_type', 'like', 'video/%'));
    }

    public function scopeExceptSvg(Builder $query): void
    {
        $query->where('mime_type', 'not like', '%svg%');
    }

    public function scopeAudio(Builder $query): void
    {
        $query->where('mime_type', 'like', 'audio/%');
    }

    /** What is listed as a file: not an image, video or audio. An SVG counts. */
    public function scopeDocuments(Builder $query): void
    {
        $query->where(fn (Builder $kind) => $kind->where('mime_type', 'image/svg+xml')->orWhere(fn (Builder $other) => $other
            ->where('mime_type', 'not like', 'image/%')
            ->where('mime_type', 'not like', 'video/%')
            ->where('mime_type', 'not like', 'audio/%')));
    }

    public function getCleanMimeTypeAttribute(): string
    {
        return explode('/', $this->mime_type)[1] ?? 'unknown';
    }

    protected function extension(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $name = (string) ($this->original_name ?: $this->file_name);
                $extension = pathinfo($name, PATHINFO_EXTENSION);

                if ($extension !== '') {
                    return Str::lower($extension);
                }

                return MimeTypes::getDefault()->getExtensions((string) $this->mime_type)[0] ?? 'file';
            }
        );
    }

    protected function size(): Attribute
    {
        return Attribute::make(
            get: function (): ?int {
                $size = $this->typed_meta->size();

                if ($size !== null) {
                    return $size;
                }

                $path = (string) $this->file_path;

                if ($path === '') {
                    return null;
                }

                try {
                    $disk = Storage::disk(Wirechat::storage()->diskOf($path));

                    if (! $disk->exists($path)) {
                        return null;
                    }

                    return $disk->size($path);
                } catch (Throwable) {
                    return null;
                }
            }
        );
    }

    protected function formattedSize(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->size === null ? null : static::formatBytes($this->size)
        );
    }

    /**
     * The translated preview text of this attachment. Pass hidden for a viewer
     * who may not see attachments yet, so that its kind is not revealed.
     */
    public static function previewLabel(?Attachment $attachment, bool $hidden = false): string
    {
        return match (true) {
            ! $hidden && $attachment?->isVoiceMessage() => __('wirechat::chat.recording.voice_message'),
            ! $hidden && $attachment?->isVideoMessage() => __('wirechat::chat.recording.video_message'),
            default => __('wirechat::chat.labels.attachment'),
        };
    }

    public static function resolveMimeType(UploadedFile $file, ?string $storedPath = null, ?string $disk = null): string
    {
        $mimeType = $file->getMimeType();

        if (static::hasSpecificMimeType($mimeType)) {
            return $mimeType;
        }

        if ($storedPath && $disk) {
            $storedMimeType = Storage::disk($disk)->mimeType($storedPath);

            if (is_string($storedMimeType) && static::hasSpecificMimeType($storedMimeType)) {
                return $storedMimeType;
            }
        }

        // Never guessed from the name the browser sent: the type decides how a file is served.
        return $mimeType ?: 'application/octet-stream';
    }

    /**
     * The length of a sound or video in seconds. A file stored before lengths
     * were kept is measured once and remembered in the cache; the row stays as it is.
     */
    public function durationSeconds(): ?int
    {
        $stored = $this->typed_meta->duration();

        // Only what was detected as sound or film is opened, whatever it is called.
        if ($stored !== null || ! $this->exists || ! ($this->isVoiceMessage() || $this->isAudio() || $this->isVideo())
            || preg_match('#\A(?:(?:audio|video)/|application/ogg\z)#', (string) $this->mime_type) !== 1) {
            return $stored;
        }

        $key = 'wirechat:length:'.$this->getKey().':'.hash('xxh64', (string) $this->file_path);
        $seconds = Cache::get($key);

        if ($seconds === null) {
            try {
                $path = (string) $this->file_path;
                $seconds = MediaDuration::probe(Storage::disk(Wirechat::storage()->diskOf($path))->path($path)) ?? 0;
            } catch (Throwable) {
                $seconds = 0;
            }

            // A failure is asked again later: the server may learn to read it.
            Cache::put($key, $seconds, $seconds > 0 ? null : now()->addHour());
        }

        return $seconds > 0 ? $seconds : null;
    }

    /** A sound file that was attached; recordings have their own check. */
    public function isAudio(): bool
    {
        return Str::startsWith((string) $this->mime_type, 'audio/')
            || $this->hasExtension(['mp3', 'm4a', 'aac', 'wav', 'ogg', 'oga', 'opus', 'flac']);
    }

    public function isImage(): bool
    {
        return Str::startsWith((string) $this->mime_type, 'image/')
            || $this->hasExtension(static::IMAGE_EXTENSIONS);
    }

    public function isVoiceMessage(): bool
    {
        return $this->typed_meta->recording() === 'voice';
    }

    public function isVideoMessage(): bool
    {
        return $this->typed_meta->recording() === 'video_message';
    }

    public function isVideo(): bool
    {
        // Audio-only WebM and MP4 are detected as video, so the marker decides first.
        if ($this->isVoiceMessage()) {
            return false;
        }

        return Str::startsWith((string) $this->mime_type, 'video/')
            || $this->hasExtension(static::VIDEO_EXTENSIONS);
    }

    protected static function hasSpecificMimeType(?string $mimeType): bool
    {
        return filled($mimeType) && ! in_array($mimeType, static::GENERIC_MIME_TYPES, true);
    }

    protected function hasExtension(array $extensions): bool
    {
        $extension = Str::of($this->original_name ?: $this->file_name)
            ->afterLast('.')
            ->lower()
            ->value();

        return $extension !== '' && in_array($extension, $extensions, true);
    }

    protected static function formatBytes(int $bytes): string
    {
        $size = max(0, $bytes);
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        if ($unit === 0) {
            return $size.' '.$units[$unit];
        }

        $precision = $size >= 10 || (float) (int) $size === (float) $size ? 0 : 1;

        return number_format($size, $precision).' '.$units[$unit];
    }
}
