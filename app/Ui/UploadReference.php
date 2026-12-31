<?php

namespace Wirechat\Wirechat\Ui;

use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Wirechat\Wirechat\Panel;

/**
 * What the browser holds of a file it has uploaded: sealed, and good for one
 * account, panel and field of the composer.
 */
final class UploadReference
{
    /** A temporary file is kept for as long. */
    private const int SECONDS = 86400;

    public static function seal(string $name, string $field, Panel $panel, Model $viewer): string
    {
        return Cursor::seal('upload', $viewer, $panel->getId().':'.$field, [
            'name' => $name,
            'until' => now()->addSeconds(self::SECONDS)->getTimestamp(),
        ]);
    }

    /**
     * The file that a reference names, which may be gone, and whether the reference has
     * run out. What another account, panel or field was given is refused. An expired one
     * still names its file, so that a send that was stored already is recognised.
     *
     * @return array{file: TemporaryUploadedFile, expired: bool}
     */
    public static function open(mixed $reference, string $field, Panel $panel, Model $viewer): array
    {
        abort_unless(is_string($reference) && strlen($reference) <= 4000, 422);
        $place = Cursor::open($reference, 'upload', $viewer, $panel->getId().':'.$field);
        abort_unless(is_string($place['name'] ?? null) && is_int($place['until'] ?? null), 422);
        // Only a file of the temporary folder itself.
        abort_unless($place['name'] !== '' && $place['name'] !== '.' && $place['name'] !== '..'
            && strpbrk($place['name'], "/\\\0") === false, 422);

        return [
            'file' => TemporaryUploadedFile::createFromLivewire($place['name']),
            'expired' => $place['until'] < now()->getTimestamp(),
        ];
    }
}
