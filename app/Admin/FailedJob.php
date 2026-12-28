<?php

declare(strict_types=1);

namespace App\Admin;

use Illuminate\Database\Eloquent\Model;

/**
 * A queued job that gave up.
 *
 * @property int $id
 * @property string $uuid
 * @property string $queue
 * @property string $payload
 * @property string $exception
 * @property string $failed_at
 */
class FailedJob extends Model
{
    #[\Override]
    protected $table = 'failed_jobs';

    #[\Override]
    public $timestamps = false;
}
