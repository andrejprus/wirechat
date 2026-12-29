<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Builder;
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

    /** Another text of the same kind already goes by this title. */
    public static function titleTaken(string $kind, string $title, ?int $except = null): bool
    {
        $wanted = mb_strtolower($title);

        return self::query()->scopes(['ofKind' => [$kind]])->when($except !== null, static fn (Builder $others) => $others->whereKeyNot($except))
            ->pluck('title')->contains(static fn (mixed $other): bool => mb_strtolower((string) $other) === $wanted);
    }

    /** @return array<int, string> id => title */
    public static function options(string $kind): array
    {
        return once(static fn (): bool => Schema::hasTable('admin_templates'))
            ? self::query()->scopes(['ofKind' => [$kind]])->orderBy('title')->pluck('title', 'id')->all()
            : [];
    }

    /** @param Builder<Template> $query */
    public function scopeOfKind(Builder $query, string $kind): void
    {
        $query->where('kind', $kind);
    }
}
