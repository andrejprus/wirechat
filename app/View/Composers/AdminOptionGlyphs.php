<?php

namespace App\View\Composers;

use Illuminate\View\View;

/** The pictures of the choices in the dropdowns of the administration: app::admin.* */
class AdminOptionGlyphs
{
    private const string SKY = 'text-sky-600 dark:text-sky-400';

    private const string GREEN = 'text-emerald-600 dark:text-emerald-400';

    private const string AMBER = 'text-amber-600 dark:text-amber-400';

    private const string ORANGE = 'text-orange-600 dark:text-orange-400';

    private const string RED = 'text-red-600 dark:text-red-400';

    private const string VIOLET = 'text-violet-600 dark:text-violet-400';

    private const string PINK = 'text-pink-600 dark:text-pink-400';

    /**
     * One picture for each value, wherever it is offered. A dropdown draws only those of its own choices.
     * A list whose values are numbers passes its own map, since a number means something else in each.
     */
    private const array VALUES = [
        // What a restriction does, and how long.
        'warning' => ['warning', self::AMBER], 'read_only' => ['lock', self::ORANGE], 'partial' => ['sliders', self::VIOLET],
        'temporary' => ['clock', self::AMBER], 'permanent' => ['ban', self::RED], 'password' => ['unlock', self::SKY],
        'email' => ['send', self::SKY], 'closed' => ['lock', self::RED],
        '1h' => ['clock', self::SKY], '1d' => ['clock', self::GREEN], '3d' => ['clock', self::AMBER], '7d' => ['calendar', self::ORANGE],
        '30d' => ['calendar', self::PINK], '90d' => ['calendar', self::VIOLET], '1y' => ['calendar', self::RED], 'date' => ['edit', self::SKY],
        // States.
        'new' => ['plus', self::SKY], 'waiting' => ['clock', self::AMBER], 'working' => ['wrench', self::VIOLET],
        'resolved' => ['check', self::GREEN], 'done' => ['check', self::GREEN], 'rejected' => ['x', self::RED],
        'upheld' => ['shield', self::GREEN], 'shortened' => ['clock', self::AMBER], 'replaced' => ['reset', self::VIOLET], 'revoked' => ['unlock', self::SKY],
        'active' => ['check', self::GREEN], 'blocked' => ['ban', self::RED], 'limited' => ['lock', self::ORANGE],
        'unverified' => ['warning', self::AMBER], 'binned' => ['trash', self::RED], 'overdue' => ['warning', self::RED],
        'on' => ['check', self::GREEN], 'off' => ['ban', self::RED], 'yes' => ['check', self::GREEN], 'no' => ['x', self::RED],
        'success' => ['check', self::GREEN], 'refused' => ['x', self::RED], 'draft' => ['edit', self::AMBER], 'sent' => ['send', self::GREEN],
        'current' => ['check', self::GREEN], 'left' => ['logout', self::AMBER], 'removed' => ['user-minus', self::ORANGE], 'banned' => ['ban', self::RED],
        'expired' => ['clock', self::AMBER], 'used' => ['select', self::SKY],
        // People, groups and conversations.
        'owner' => ['star', self::AMBER], 'admin' => ['shield', self::VIOLET], 'participant' => ['user', self::SKY],
        'mine' => ['user', self::SKY], 'nobody' => ['user-minus', self::ORANGE], 'user' => ['user', self::SKY], 'group' => ['users', self::GREEN],
        'private' => ['lock', self::ORANGE], 'public' => ['globe', self::SKY], 'self' => ['user', self::VIOLET],
        'hidden' => ['lock', self::VIOLET], 'archived' => ['archive', self::VIOLET], 'verified' => ['shield', self::GREEN],
        'message' => ['chat', self::SKY], 'built_in' => ['lock', self::SKY], 'custom' => ['edit', self::PINK],
        // Kinds of work, files and audiences.
        'appeal' => ['shield', self::VIOLET], 'report' => ['flag', self::RED], 'restriction' => ['ban', self::ORANGE], 'restrict' => ['ban', self::ORANGE],
        'account_remove' => ['user-minus', self::RED], 'group_remove' => ['trash', self::RED], 'group_merge' => ['link', self::SKY],
        'deactivate' => ['pause', self::AMBER], 'anonymise' => ['user-minus', self::VIOLET], 'delete' => ['trash', self::RED],
        'images' => ['photo', self::SKY], 'videos' => ['play', self::VIOLET], 'audio' => ['music', self::PINK], 'documents' => ['file', self::AMBER],
        'all' => ['users', self::SKY], 'locale' => ['globe', self::GREEN], 'country' => ['flag', self::AMBER],
    ];

    /** The picture of a list filter, for the choices without one of their own. */
    private const array FILTERS = [
        'action' => 'wrench', 'assignee' => 'user', 'category' => 'list', 'complaints' => 'flag', 'country' => 'globe',
        'due' => 'calendar', 'kind' => 'list', 'language' => 'globe', 'link_state' => 'link', 'member_role' => 'shield',
        'member_state' => 'users', 'outcome' => 'login', 'priority' => 'flag', 'queue' => 'database', 'reason' => 'flag',
        'restrictions' => 'ban', 'result' => 'check', 'role' => 'shield', 'state' => 'sliders', 'status' => 'sliders',
        'subject' => 'info', 'type' => 'list', 'variant' => 'trash', 'verified' => 'shield',
    ];

    public function compose(View $view): void
    {
        $view->with(['adminGlyphs' => self::VALUES, 'filterGlyphs' => self::FILTERS]);
    }
}
