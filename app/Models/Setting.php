<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Casts\AsTypedColumn;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Concerns\HasOwner;
use Wirechat\Wirechat\Models\Concerns\HasTypedColumns;
use Wirechat\Wirechat\Settings\UserSettings;

/**
 * @property int $id
 * @property int $owner_id
 * @property string $owner_type
 * @property array<string, mixed>|null $data
 * @property UserSettings $typed_data `data` with defaults filled in; assign it back to change it
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Model|\Eloquent $owner
 *
 * @mixin \Eloquent
 */
class Setting extends Model
{
    use HasOwner;
    use HasTypedColumns;

    #[\Override]
    protected $fillable = [
        'owner_id',
        'owner_type',
        'data',
    ];

    #[\Override]
    protected $casts = [
        'data' => 'array',
    ];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('settings');

        parent::__construct($attributes);
    }

    #[\Override]
    protected function typedColumns(): array
    {
        return ['typed_data' => AsTypedColumn::class.':'.UserSettings::class.',data'];
    }

    /** @return MorphTo<Model, $this> */
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeWithReadReceiptsOff(Builder $query): void
    {
        $query->whereRaw("json_extract(data, '$.read_receipts_enabled') = 0");
    }
}
