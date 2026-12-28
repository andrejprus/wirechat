<?php

namespace App\Admin;

/** What an administration role can be allowed to do. */
class Abilities
{
    public const array ALL = [
        'statistics.view', 'users.view', 'users.edit', 'users.restrict', 'users.remove',
        'groups.view', 'groups.manage', 'groups.remove', 'reports.view', 'reports.handle',
        'appeals.handle', 'reasons.manage', 'journal.view', 'settings.manage', 'storage.manage',
        'jobs.manage', 'announcements.manage', 'roles.manage',
    ];

    /** The roles every installation starts with, and what each may do. */
    public const array ROLES = [
        'moderator' => ['statistics.view', 'users.view', 'users.restrict', 'groups.view', 'reports.view', 'reports.handle'],
        'senior' => ['statistics.view', 'users.view', 'users.edit', 'users.restrict', 'groups.view', 'groups.manage', 'reports.view', 'reports.handle', 'appeals.handle', 'journal.view'],
        'administrator' => self::ALL,
    ];
}
