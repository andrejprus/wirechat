<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * @property int $id
 * @property string $kind
 * @property string $title
 * @property array<string, string> $texts language => text
 */
class Template extends Model
{
    public const array KINDS = ['appeal', 'report', 'restriction'];

    #[\Override]
    protected $table = 'admin_templates';

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = ['texts' => 'array'];

    /** The text in the language, else the English one, else any. */
    public function text(string $locale): string
    {
        return $this->texts[$locale] ?? $this->texts['en'] ?? (string) reset($this->texts);
    }

    /** @return array<int, string> id => title */
    public static function options(string $kind): array
    {
        return once(static fn (): bool => Schema::hasTable('admin_templates'))
            ? self::query()->where('kind', $kind)->orderBy('title')->pluck('title', 'id')->all()
            : [];
    }
}
