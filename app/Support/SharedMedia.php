<?php

namespace Wirechat\Wirechat\Support;

use Wirechat\Wirechat\Enums\SharedMediaKind;

/** The tabs of shared media and the pictures of its file rows. */
class SharedMedia
{
    /** In the order of the tabs. Each is a type of MessageSearch. */
    public const KINDS = [SharedMediaKind::MEDIA->value, SharedMediaKind::FILES->value, SharedMediaKind::VOICE->value, SharedMediaKind::LINKS->value, SharedMediaKind::MUSIC->value];

    private const CATEGORIES = [
        'pdf' => ['pdf'],
        'archive' => ['zip', 'rar', '7z', 'tar', 'gz', 'bz2', 'xz'],
        'sheet' => ['xls', 'xlsx', 'csv', 'ods', 'numbers'],
        'document' => ['doc', 'docx', 'odt', 'rtf', 'txt', 'md', 'pages'],
        'slides' => ['ppt', 'pptx', 'odp', 'key'],
    ];

    /** The group a file's extension is coloured by. */
    public static function category(string $extension): string
    {
        foreach (self::CATEGORIES as $category => $extensions) {
            if (in_array($extension, $extensions, true)) {
                return $category;
            }
        }

        return 'other';
    }

    /** @return list<array{kind: string, label: string}> */
    public static function tabs(): array
    {
        return array_map(static fn (string $kind): array => [
            'kind' => $kind,
            'label' => (string) __('wirechat::chat.search.'.$kind),
        ], self::KINDS);
    }
}
