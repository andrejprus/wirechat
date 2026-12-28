<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Models\Group;

/**
 * What an administrator set on one group. A group without a row follows the panel.
 *
 * @property int $group_id
 * @property int $conversation_id
 * @property int|null $member_limit
 * @property int $slow_mode seconds between two messages of a member
 * @property bool $allow_links
 * @property bool $allow_files
 * @property bool $allow_voice
 * @property bool $archived
 * @property bool $hidden
 * @property bool $verified
 * @property string|null $announcement
 * @property string|null $tags
 * @property string|null $notes
 */
class GroupSettings extends Model
{
    public const null CREATED_AT = null;

    public const array SLOW_MODES = [0, 10, 30, 60, 300, 900, 3600];

    #[\Override]
    protected $primaryKey = 'group_id';

    #[\Override]
    public $incrementing = false;

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $attributes = ['slow_mode' => 0, 'allow_links' => true, 'allow_files' => true, 'allow_voice' => true, 'archived' => false, 'hidden' => false, 'verified' => false];

    #[\Override]
    protected $casts = [
        'member_limit' => 'integer', 'slow_mode' => 'integer', 'allow_links' => 'boolean', 'allow_files' => 'boolean',
        'allow_voice' => 'boolean', 'archived' => 'boolean', 'hidden' => 'boolean', 'verified' => 'boolean',
        'tags' => 'encrypted', 'notes' => 'encrypted',
    ];

    public static function available(): bool
    {
        return once(static fn (): bool => Schema::hasTable('group_settings'));
    }

    public static function of(Group $group): self
    {
        return self::query()->find($group->getKey())
            ?? new self(['group_id' => $group->getKey(), 'conversation_id' => $group->conversation_id]);
    }
}
