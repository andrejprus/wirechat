<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Support\Str;
use Symfony\Component\Mime\MimeTypes;

/**
 * A name somebody else gave a file, fit to be shown and to be saved under:
 * nothing in it reorders or hides what is read, and it ends as what it holds.
 */
final class FileName
{
    /** Control characters, marks that turn the direction of text, and breaks that are not seen. */
    private const string UNSEEN = '/[\x{0000}-\x{001F}\x{007F}-\x{009F}\x{061C}\x{200B}\x{200E}\x{200F}\x{2028}\x{2029}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u';

    /** What plain text is ordinarily kept as. */
    private const array TEXT = ['txt', 'text', 'md', 'markdown', 'csv', 'tsv', 'log', 'json', 'srt', 'vtt', 'vcf', 'ics'];

    /** Containers whose content is detected as the key while these name what is inside. */
    private const array ALSO = [
        'application/zip' => ['docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp', 'epub'],
        'application/x-ole-storage' => ['doc', 'xls', 'ppt', 'msg'],
        'application/CDFV2' => ['doc', 'xls', 'ppt', 'msg'],
        'video/mp4' => ['m4a', 'mov'],
        'video/webm' => ['weba'],
        'application/ogg' => ['ogg', 'oga', 'ogv', 'opus'],
    ];

    /** Types that say nothing about the content, so they vouch for no extension. */
    private const array UNKNOWN = ['', 'application/octet-stream', 'application/x-empty', 'inode/x-empty'];

    /** The name without any path and without what is not seen in it. */
    public static function clean(string $name): string
    {
        $name = (string) preg_replace(self::UNSEEN, '', mb_scrub($name, 'UTF-8'));
        // Trailing dots and spaces are dropped by some systems, which would change the extension.
        $name = trim(rtrim(Str::afterLast(str_replace('\\', '/', $name), '/'), '. '));

        return $name === '' ? 'attachment' : $name;
    }

    /**
     * The cleaned name, ending in an extension that fits the stored file. A name
     * that claims something else keeps its words and gets the real ending.
     *
     * @param  string|null  $mimeType  as detected from the content; null takes it from the stored file's name
     * @param  string|null  $storedPath  the name the file is stored under
     */
    public static function safe(string $name, ?string $mimeType, ?string $storedPath): string
    {
        $name = self::clean($name);
        $stored = Str::lower(pathinfo((string) $storedPath, PATHINFO_EXTENSION));
        $mimeType ??= $stored === '' ? null : (MimeTypes::getDefault()->getMimeTypes($stored)[0] ?? null);

        // Nothing is known about the file: there is nothing to hold the name against.
        if ($stored === '' && $mimeType === null) {
            return $name;
        }

        $extension = Str::lower(pathinfo($name, PATHINFO_EXTENSION));

        if ($extension !== '' && ($extension === $stored || self::fits($extension, (string) $mimeType))) {
            return $name;
        }

        return $name.'.'.($stored !== '' ? $stored : (MimeTypes::getDefault()->getExtensions((string) $mimeType)[0] ?? 'bin'));
    }

    private static function fits(string $extension, string $mimeType): bool
    {
        if (in_array($mimeType, self::UNKNOWN, true)) {
            return false;
        }

        if ($mimeType === 'text/plain') {
            return in_array($extension, self::TEXT, true);
        }

        return in_array($extension, self::ALSO[$mimeType] ?? [], true)
            || in_array($extension, MimeTypes::getDefault()->getExtensions($mimeType), true)
            || in_array($mimeType, MimeTypes::getDefault()->getMimeTypes($extension), true);
    }
}
