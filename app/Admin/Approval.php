<?php

declare(strict_types=1);

namespace App\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A dangerous action waiting for a second administrator. */
class Approval extends Model
{
    protected $table = 'admin_approvals';

    public $timestamps = false;

    /** @param Builder<Approval> $query */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('decided_at');
    }
}
