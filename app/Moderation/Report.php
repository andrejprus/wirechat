<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * What somebody reported: a message, a person or a group.
 *
 * @property int $id
 * @property int $reporter_id
 * @property string $target_type
 * @property int $target_id
 * @property int|null $reported_user_id
 * @property int|null $reported_group_id
 * @property string $reason_code
 * @property string|null $comment
 * @property string|null $excerpt
 * @property string|null $screenshot_path
 * @property int $priority
 * @property string $status
 * @property int|null $assignee_id
 * @property Carbon|null $due_at
 * @property string|null $note
 * @property string|null $decision
 * @property string|null $answer_reporter
 * @property string|null $answer_reported
 * @property bool $unfounded
 * @property int|null $handled_by
 * @property Carbon|null $handled_at
 * @property Carbon $created_at
 */
class Report extends Model
{
    public const array STATUSES = [ReportStatus::New->value, ReportStatus::Working->value, ReportStatus::Resolved->value, ReportStatus::Rejected->value];

    public const array TARGETS = ['message', 'user', 'group'];

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = [
        'due_at' => 'datetime', 'handled_at' => 'datetime', 'unfounded' => 'boolean',
        'comment' => 'encrypted', 'excerpt' => 'encrypted', 'note' => 'encrypted', 'decision' => 'encrypted', 'answer_reporter' => 'encrypted', 'answer_reported' => 'encrypted',
    ];

    public static function available(): bool
    {
        return once(static fn (): bool => Schema::hasTable('reports'));
    }

    /** @param Builder<Report> $query */
    public function scopeWaiting(Builder $query): void
    {
        $query->whereIn('status', [ReportStatus::New->value, ReportStatus::Working->value]);
    }

    /** @param Builder<Report> $query */
    public function scopeWithStatus(Builder $query, string $status): void
    {
        $query->where('status', $status);
    }

    /** @param Builder<Report> $query */
    public function scopeUnhandled(Builder $query): void
    {
        $query->whereNull('handled_at');
    }

    /** @param Builder<Report> $query */
    public function scopeHandledSince(Builder $query, \DateTimeInterface $since): void
    {
        $query->where('handled_at', '>', $since);
    }

    /** @param Builder<Report> $query */
    public function scopeUnfounded(Builder $query): void
    {
        $query->where('unfounded', true);
    }
}
