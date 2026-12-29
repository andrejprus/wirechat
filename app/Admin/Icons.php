<?php

declare(strict_types=1);

namespace App\Admin;

use Wirechat\Wirechat\Support\Glyphs;

/**
 * The pictures of the administration: one thing has one picture, wherever it is written.
 * A picture is found by the stable key of what it stands for, never by a translated text.
 * The menu keeps its own in AdminPage.
 *
 * @phpstan-type Picture array{0: key-of<Glyphs::PATHS>, 1?: string}
 */
class Icons
{
    private const string SKY = 'text-sky-600 dark:text-sky-400';

    private const string GREEN = 'text-emerald-600 dark:text-emerald-400';

    private const string AMBER = 'text-amber-600 dark:text-amber-400';

    private const string ORANGE = 'text-orange-600 dark:text-orange-400';

    private const string RED = 'text-red-600 dark:text-red-400';

    private const string VIOLET = 'text-violet-600 dark:text-violet-400';

    private const string PINK = 'text-pink-600 dark:text-pink-400';

    /**
     * Field labels, column headers, filters, facts, tick boxes and legends.
     *
     * @var array<string, key-of<Glyphs::PATHS>>
     */
    public const array FIELDS = [
        // What names a record.
        'id' => 'record', 'number' => 'record', 'code' => 'record', 'slug' => 'record', 'subject_id' => 'record', 'number_of_subject' => 'record',
        'name' => 'user', 'username' => 'user', 'admins' => 'shield', 'title' => 'edit', 'titles' => 'edit', 'names' => 'edit', 'confirmName' => 'edit', 'viewName' => 'edit',
        'customReason' => 'edit', 'note' => 'edit', 'notes' => 'edit', 'confirmComment' => 'edit', 'description' => 'quote', 'text' => 'quote',
        'texts' => 'quote', 'body' => 'quote', 'bodies' => 'quote', 'bio' => 'quote', 'about' => 'quote', 'message' => 'quote',
        // People and their accounts.
        'email' => 'send', 'owner_email' => 'send', 'memberEmail' => 'send', 'confirmEmail' => 'send', 'ban_email' => 'send', 'mail' => 'send',
        'email_confirmed' => 'check', 'ban_domain' => 'globe', 'ban_ip' => 'share', 'ip' => 'share', 'address' => 'link', 'device' => 'media',
        'password' => 'lock', 'resetSecret' => 'lock', 'emailSecret' => 'lock', 'confirmSecret' => 'lock',
        'role' => 'shield', 'rights' => 'shield', 'two_factor' => 'shield', 'verified' => 'shield', 'member_role' => 'shield',
        'owner' => 'star', 'owned' => 'star', 'actor' => 'user', 'by' => 'user', 'account' => 'user', 'sender' => 'user', 'assignee' => 'user',
        'reporter' => 'user', 'reported' => 'user', 'reviewed_by' => 'user', 'handled_by' => 'user', 'decider' => 'user', 'reviewer' => 'user',
        'creator' => 'user', 'added_by' => 'user', 'removed_by' => 'user-minus', 'invited_by' => 'link', 'joined' => 'user-plus',
        'new_accounts' => 'user-plus', 'restricted_members' => 'ban',
        // Places and languages.
        'country' => 'globe', 'country_code' => 'globe', 'allowed_countries' => 'globe', 'language' => 'globe', 'languages' => 'globe', 'locale' => 'globe',
        'city' => 'pin', 'timezone' => 'clock',
        // Times.
        'time' => 'clock', 'at' => 'clock', 'sent' => 'clock', 'failed' => 'clock', 'reviewed' => 'clock', 'activity' => 'clock',
        'last_activity' => 'clock', 'waiting' => 'clock', 'duration' => 'clock', 'slow_mode' => 'clock', 'inactive' => 'clock',
        'created' => 'calendar', 'registered' => 'calendar', 'from' => 'calendar', 'to' => 'calendar', 'clearFrom' => 'calendar',
        'clearTo' => 'calendar', 'until' => 'calendar', 'limitUntil' => 'calendar', 'limitEnd' => 'calendar', 'heldUntil' => 'calendar',
        'expires' => 'calendar', 'due' => 'calendar', 'days' => 'calendar', 'banDays' => 'calendar', 'older_than' => 'calendar',
        'newEnd' => 'calendar', 'appealUntil' => 'calendar', 'startsOn' => 'calendar', 'lifetime' => 'calendar',
        'seen' => 'login', 'last_sign_in' => 'login', 'starts' => 'play', 'ends' => 'stop', 'endsAt' => 'stop',
        'figure' => 'chart', 'period' => 'calendar', 'previous' => 'previous', 'day' => 'calendar',
        // States and sorts of things.
        'status' => 'sliders', 'state' => 'sliders', 'member_status' => 'sliders', 'member_state' => 'sliders', 'link_state' => 'sliders',
        'result' => 'check', 'outcome' => 'check', 'confirmed' => 'check', 'needs_confirmation' => 'check', 'enabled' => 'check',
        'type' => 'list', 'kind' => 'list', 'category' => 'list', 'audience_value' => 'list', 'position' => 'list', 'per_page' => 'list',
        'sort' => 'sliders', 'hidden_columns' => 'sliders', 'selected' => 'select', 'row_actions' => 'dots',
        // What people send and belong to.
        'group' => 'users', 'groups' => 'users', 'members' => 'users', 'participants' => 'users', 'audience' => 'users', 'recipients' => 'users',
        'min_members' => 'users', 'member_limit' => 'users', 'chats' => 'chat', 'conversations' => 'chat', 'conversation' => 'chat',
        'comment' => 'chat', 'comment_required' => 'chat', 'messages' => 'send', 'min_messages' => 'send', 'channels' => 'send',
        'banner' => 'megaphone', 'chat' => 'chat', 'announcement' => 'megaphone',
        'files' => 'file', 'attachments' => 'file', 'all_files' => 'file', 'allow_files' => 'file', 'delete_files' => 'file',
        'delete_messages' => 'send', 'allow_voice' => 'voice', 'allow_links' => 'link', 'size' => 'database', 'bytes' => 'database',
        'space' => 'database', 'database' => 'database', 'free' => 'database', 'queue' => 'database',
        'images' => 'photo', 'videos' => 'play', 'audio' => 'music', 'documents' => 'file',
        // Moderation.
        'complaints' => 'flag', 'reports' => 'flag', 'report' => 'flag', 'reportId' => 'flag', 'reason' => 'flag', 'rejectReason' => 'flag',
        'why' => 'flag', 'unfounded' => 'x', 'priority' => 'up', 'importance' => 'warning', 'severity' => 'warning', 'limit' => 'lock',
        'violations' => 'ban', 'restrictions' => 'ban', 'restriction_type' => 'ban', 'bans' => 'ban', 'case' => 'ban', 'actions' => 'ban',
        'action' => 'wrench', 'revoked' => 'ban', 'revoke' => 'ban', 'lifted' => 'unlock', 'lifted_by' => 'unlock', 'lift_reason' => 'unlock',
        'liftReason' => 'unlock', 'appeal' => 'reply', 'appeals' => 'reply', 'appealable' => 'reply', 'answer' => 'reply', 'bulkAnswer' => 'reply',
        'answer_reporter' => 'reply', 'answer_reported' => 'reply', 'decision' => 'check', 'evidence' => 'download', 'evidence_name' => 'download',
        'restored' => 'reset', 'restored_by' => 'reset', 'attempts' => 'reset', 'purge' => 'trash', 'purged' => 'trash', 'purged_by' => 'trash',
        'variant' => 'trash', 'transferTo' => 'forward', 'mergeInto' => 'forward', 'end_sessions' => 'logout', 'endSessions' => 'logout',
        'left' => 'logout', 'notify' => 'bell', 'notifyOwner' => 'bell', 'notifyMembers' => 'bell',
        'subject' => 'info', 'subject_name' => 'info', 'before' => 'previous', 'after' => 'next', 'error' => 'warning', 'uses' => 'chart',
        'used' => 'select', 'read' => 'select', 'q' => 'search', 'search' => 'search', 'reasonSearch' => 'search', 'keywords' => 'search',
        'invite' => 'link', 'link' => 'link',
        // The profile.
        'occupation' => 'wrench', 'workplaces' => 'wrench', 'education' => 'file', 'interests' => 'star', 'social_links' => 'link',
        'tags' => 'list', 'marital_status' => 'heart', 'birth_date' => 'cake', 'age' => 'cake', 'photo' => 'photo', 'cover' => 'photo',
        'status_text' => 'smile', 'hidden' => 'shield-off', 'archived' => 'archive',
        // The rights of a group, and what a restriction forbids.
        'allow_members_to_send_messages' => 'send', 'allow_members_to_add_others' => 'user-plus',
        'allow_members_to_invite_others_via_link' => 'link', 'allow_members_to_edit_group_info' => 'edit', 'admins_must_approve_new_members' => 'shield',
        'voice' => 'voice', 'video' => 'play', 'reactions' => 'smile', 'forwarding' => 'forward', 'new_chats' => 'chat',
        'invitations' => 'user-plus', 'profile' => 'user',
        // The services and the server.
        'scheduler' => 'clock', 'worker' => 'wrench', 'reverb' => 'send', 'php' => 'info', 'laravel' => 'info',
    ];

    /** @var array<string, array<string, key-of<Glyphs::PATHS>>> the lists and records where one name means something else */
    private const array ELSEWHERE = [
        'users' => ['verified' => 'check'],
        'groups' => ['state' => 'list', 'name' => 'users', 'type' => 'list'],
        'group' => ['name' => 'users', 'text' => 'quote'],
        'appeals' => ['type' => 'ban', 'case' => 'record', 'text' => 'reply'],
        'cases' => ['type' => 'ban'],
        'case' => ['type' => 'ban'],
        'bin' => ['kind' => 'list'],
        'group-requests' => ['sent' => 'calendar'],
    ];

    /**
     * The first column of each list, which names its rows.
     *
     * @var array<string, key-of<Glyphs::PATHS>>
     */
    private const array LISTS = [
        'users' => 'user', 'groups' => 'users', 'reports' => 'flag', 'cases' => 'ban', 'appeals' => 'reply', 'journal' => 'list',
        'sign-ins' => 'login', 'bin' => 'trash', 'requests' => 'inbox', 'approvals' => 'check', 'announcements' => 'megaphone',
        'roles' => 'shield', 'reasons' => 'list', 'templates' => 'copy', 'jobs' => 'warning', 'conversations' => 'chat', 'files' => 'file',
        'group-members' => 'user', 'group-invites' => 'link', 'group-requests' => 'user-plus',
    ];

    /**
     * The headings of blocks, their empty states and charts.
     *
     * @var array<string, key-of<Glyphs::PATHS>>
     */
    public const array SECTIONS = [
        'security' => 'lock', 'sessions' => 'lock', 'failed_attempts' => 'warning', 'history' => 'ban', 'complaints' => 'flag',
        'signins' => 'login', 'journal' => 'list', 'groups' => 'users', 'conversations' => 'chat', 'profile' => 'edit', 'birth_date' => 'cake',
        'attached' => 'file', 'similar' => 'copy', 'space' => 'database', 'services' => 'wrench', 'waiting' => 'clock', 'cleanup' => 'broom',
        'by_user' => 'user', 'by_group' => 'users', 'largest' => 'file', 'by_reason' => 'flag', 'by_language' => 'globe',
        'by_country' => 'globe', 'by_day' => 'calendar', 'filters' => 'sliders', 'views' => 'list', 'rights' => 'shield', 'channels' => 'send',
        'forbidden_actions' => 'ban', 'ban_registration' => 'ban', 'hidden_columns' => 'sliders', 'education' => 'file',
        'workplaces' => 'wrench', 'social_links' => 'link', 'sign_in_locks' => 'lock', 'active_members' => 'users',
        // What a search finds.
        'users' => 'user', 'reports' => 'flag', 'cases' => 'ban',
        // The figures at the head of the statistics, and what there needs attention.
        'blocked' => 'ban', 'attachments' => 'file', 'approvals' => 'check', 'jobs' => 'warning', 'disk' => 'database',
        // The figures of the statistics, and their charts.
        'new_users' => 'user-plus', 'active_day' => 'clock', 'active_month' => 'calendar', 'messages' => 'send', 'files' => 'file',
        'bytes' => 'database', 'response_hours' => 'clock', 'restrictions' => 'ban', 'appeals' => 'reply', 'private_chats' => 'user',
        'group_chats' => 'users', 'chats' => 'chat', 'members' => 'users', 'left' => 'logout', 'per_day' => 'calendar', 'per_hour' => 'clock',
        'languages' => 'globe',
    ];

    /**
     * One picture for each value, wherever it is offered or shown. A dropdown draws only those of its own choices.
     *
     * @var array<string, Picture>
     */
    public const array VALUES = [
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
        'success' => ['check', self::GREEN], 'failed' => ['warning', self::RED], 'refused' => ['x', self::RED], 'draft' => ['edit', self::AMBER],
        'sent' => ['send', self::GREEN], 'open' => ['clock', self::AMBER], 'approved' => ['check', self::GREEN], 'pending' => ['clock', self::AMBER],
        'accepted' => ['check', self::GREEN], 'dismissed' => ['x', self::RED], 'inactive' => ['ban', self::RED], 'late' => ['warning', self::RED],
        'current' => ['check', self::GREEN], 'left' => ['logout', self::AMBER], 'removed' => ['user-minus', self::ORANGE], 'banned' => ['ban', self::RED],
        'expired' => ['clock', self::AMBER], 'used' => ['select', self::SKY], 'undone' => ['reply', self::SKY],
        // People, groups and conversations.
        'owner' => ['star', self::AMBER], 'admin' => ['shield', self::VIOLET], 'participant' => ['user', self::SKY],
        'mine' => ['user', self::SKY], 'nobody' => ['user-minus', self::ORANGE], 'user' => ['user', self::SKY], 'group' => ['users', self::GREEN],
        'private' => ['lock', self::ORANGE], 'public' => ['globe', self::SKY], 'self' => ['user', self::VIOLET],
        'empty' => ['inbox', self::SKY], 'ownerless' => ['user-minus', self::ORANGE], 'abandoned' => ['clock', self::AMBER],
        'crowded' => ['users', self::VIOLET], 'reported' => ['flag', self::RED], 'restricted' => ['ban', self::ORANGE],
        'hidden' => ['shield-off', self::VIOLET], 'archived' => ['archive', self::VIOLET], 'verified' => ['shield', self::GREEN],
        'message' => ['chat', self::SKY], 'built_in' => ['lock', self::SKY], 'custom' => ['edit', self::PINK],
        // Kinds of work, files and audiences.
        'appeal' => ['reply', self::VIOLET], 'report' => ['flag', self::RED], 'restriction' => ['ban', self::ORANGE], 'restrict' => ['ban', self::ORANGE],
        'role' => ['shield', self::VIOLET], 'setting' => ['sliders', self::SKY], 'reason' => ['list', self::SKY], 'announcement' => ['megaphone', self::AMBER],
        'account_remove' => ['user-minus', self::RED], 'group_remove' => ['trash', self::RED], 'group_merge' => ['link', self::SKY],
        'deactivate' => ['pause', self::AMBER], 'anonymise' => ['user-minus', self::VIOLET], 'delete' => ['trash', self::RED],
        'images' => ['photo', self::SKY], 'videos' => ['play', self::VIOLET], 'audio' => ['music', self::PINK], 'documents' => ['file', self::AMBER],
        'all' => ['users', self::SKY], 'locale' => ['globe', self::GREEN], 'country' => ['globe', self::AMBER],
        // Who may do something, and how much is asked for.
        'everyone' => ['users', self::SKY], 'staff' => ['wrench', self::VIOLET], 'administrators' => ['shield', self::GREEN],
        'invite' => ['link', self::SKY], 'optional' => ['info', self::AMBER],
    ];

    /**
     * Values that mean something else in one field, most of them numbers.
     *
     * @var array<string, array<int|string, Picture>>
     */
    public const array CHOICES = [
        'priority' => [3 => ['up', self::RED], 2 => ['next', self::AMBER], 1 => ['down', self::SKY]],
        'importance' => [1 => ['down', self::SKY], 2 => ['megaphone', self::AMBER], 3 => ['warning', self::RED]],
        'slow_mode' => [0 => ['ban']],
        'lifetime' => [0 => ['ban']],
        'assignee' => ['' => ['user-minus']],
        'restriction_type' => ['' => ['lock']],
        'case_state' => ['active' => ['ban', self::RED], 'scheduled' => ['clock', self::SKY], 'ended' => ['clock', self::AMBER], 'lifted' => ['unlock', self::GREEN]],
        'registration.mode' => ['open' => ['unlock', self::GREEN]],
        'sort' => [
            'newest' => ['down'], 'oldest' => ['up'], 'name' => ['user'], 'seen' => ['login'], 'messages' => ['send'], 'files' => ['file'],
            'members' => ['users'], 'activity' => ['clock'], 'priority' => ['up'], 'due' => ['calendar'], 'position' => ['list'], 'uses' => ['chart'],
        ],
    ];

    /** @var array<string, key-of<Glyphs::PATHS>> the categories of the reasons; a reason's code starts with its category */
    private const array CATEGORIES = [
        'spam' => 'megaphone', 'fraud' => 'warning', 'harassment' => 'chat', 'hate' => 'ban', 'violence' => 'stop', 'extremism' => 'flag',
        'children' => 'shield', 'sexual' => 'shield-off', 'self_harm' => 'heart', 'goods' => 'inbox', 'privacy' => 'lock',
        'impersonation' => 'users', 'intellectual' => 'copy', 'malware' => 'wrench', 'evasion' => 'unlock', 'misinformation' => 'info',
        'account' => 'user', 'law' => 'archive', 'rules' => 'list', 'other' => 'dots', 'frequent' => 'star',
    ];

    /** @var array<string, key-of<Glyphs::PATHS>> what an action of the journal is about: the first word of its key */
    private const array ACTIONS = [
        'user' => 'user', 'account' => 'user', 'group' => 'users', 'member' => 'users', 'report' => 'flag', 'appeal' => 'reply',
        'approval' => 'check', 'announcement' => 'megaphone', 'role' => 'shield', 'reason' => 'list', 'template' => 'copy',
        'setting' => 'sliders', 'job' => 'wrench', 'storage' => 'database', 'invite' => 'link', 'request' => 'inbox', 'sessions' => 'logout',
        'status' => 'smile', 'two' => 'shield', 'verification' => 'send', 'reset' => 'send', 'sign' => 'unlock', 'action' => 'reply',
    ];

    /**
     * The groups of the settings, in their menu and their cards.
     *
     * @var array<string, key-of<Glyphs::PATHS>>
     */
    public const array SETTING_GROUPS = [
        'registration' => 'user-plus', 'attachments' => 'file', 'chats' => 'chat', 'limits' => 'clock', 'interface' => 'sliders',
        'mail' => 'send', 'moderation' => 'shield', 'security' => 'lock', 'notifications' => 'bell', 'storage' => 'database',
        'groups' => 'users', 'journal' => 'list', 'admins' => 'user',
    ];

    /** @var array<string, key-of<Glyphs::PATHS>> a setting by its key, or by the start of it */
    private const array SETTINGS = [
        'registration.mode' => 'unlock', 'registration.allowed_domains' => 'globe', 'registration.blocked_domains' => 'ban',
        'registration.verify_email' => 'send', 'password.' => 'lock', 'login.' => 'login', 'session.lifetime' => 'clock',
        'attachments.media' => 'photo', 'attachments.file' => 'file', 'attachments.voice' => 'voice', 'attachments.video' => 'play',
        'attachments.' => 'file', 'chats.who_creates_chats' => 'chat', 'chats.create_chats' => 'chat', 'chats.who_creates_groups' => 'users',
        'chats.create_groups' => 'users', 'chats.max_members' => 'users', 'chats.message_requests' => 'inbox', 'chats.forwarding' => 'forward',
        'chats.reactions' => 'smile', 'chats.editing' => 'edit', 'chats.deleting' => 'trash', 'chats.pinning' => 'pin',
        'chats.important' => 'star', 'chats.read_times' => 'select', 'limits.messages' => 'send', 'limits.new_chats' => 'chat',
        'limits.invites' => 'link', 'limits.registrations' => 'user-plus', 'interface.name' => 'edit', 'interface.color' => 'record',
        'interface.locale' => 'globe', 'interface.logo' => 'photo', 'interface.icon' => 'photo', 'interface.banner_until' => 'calendar',
        'interface.banner' => 'megaphone', 'interface.maintenance' => 'wrench', 'mail.from_name' => 'user', 'mail.from_address' => 'send',
        'moderation.' => 'calendar', 'reports.due_days' => 'calendar', 'reports.' => 'flag', 'groups.freeze_reports' => 'flag',
        'groups.' => 'users', 'journal.retention_days' => 'calendar', 'journal.' => 'send', 'security.two_factor' => 'shield',
        'security.idle_minutes' => 'clock', 'security.admin_ips' => 'share', 'security.second_approval' => 'check', 'admins.' => 'bell',
        'storage.' => 'warning',
    ];

    /** The picture of a field, in the list or the record of the kind that is named. */
    public static function field(string $name, string $of = ''): string
    {
        return self::ELSEWHERE[$of][$name] ?? self::FIELDS[$name] ?? 'info';
    }

    public static function section(string $name): string
    {
        return self::SECTIONS[$name] ?? 'list';
    }

    /**
     * Facts named in words get their pictures by the same words.
     *
     * @param  array<string, string>  $labels  field => the words
     * @return array<string, string> the words => picture
     */
    public static function labelled(array $labels, string $of = ''): array
    {
        $pictures = [];

        foreach ($labels as $name => $label) {
            $pictures[$label] = self::field($name, $of);
        }

        return $pictures;
    }

    /** The picture of the first column of a list. */
    public static function list(string $list): string
    {
        return self::LISTS[$list] ?? 'list';
    }

    /** The picture of a page's heading: a list has that of the records it names, whatever its menu link draws. */
    public static function heading(string $page, string $otherwise): string
    {
        return self::LISTS[$page] ?? $otherwise;
    }

    /** A picture as a style sheet takes it, for the places a style sheet draws: the column names of a card on a phone. */
    public static function url(string $glyph): string
    {
        return 'url("data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#71717a" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="'.Glyphs::path($glyph).'"/></svg>').'")';
    }

    /** The picture of a kind of record, as references draw it. */
    public static function kind(string $kind): string
    {
        return Refs::KINDS[$kind][1] ?? 'info';
    }

    /** The picture of a value that is shown, such as the state a badge says. */
    public static function value(string $value, string $field = ''): string
    {
        return (self::CHOICES[$field][$value] ?? self::VALUES[$value] ?? ['info'])[0];
    }

    /**
     * The pictures of the choices one field offers.
     *
     * @param  iterable<int|string>  $values
     * @return array<int|string, Picture>
     */
    public static function choices(string $field, iterable $values): array
    {
        $pictures = [];

        foreach ($values as $value) {
            $picture = self::CHOICES[$field][$value] ?? self::VALUES[$value] ?? match ($field) {
                'action' => [self::ACTIONS[explode('_', (string) $value, 2)[0]] ?? 'wrench'],
                'category', 'reason' => [self::category((string) $value)],
                default => null,
            };

            if ($picture !== null) {
                $pictures[$value] = $picture;
            }
        }

        return $pictures;
    }

    /**
     * The pictures of the rights a role gives: each has the picture of the area it opens.
     *
     * @param  array<int, int|string>  $abilities  "users.view", ...
     * @return array<int|string, key-of<Glyphs::PATHS>>
     */
    public static function abilities(array $abilities): array
    {
        $pictures = [];

        foreach ($abilities as $ability) {
            $area = explode('.', (string) $ability, 2)[0];
            $pictures[$ability] = self::LISTS[$area] ?? ['statistics' => 'chart', 'settings' => 'sliders', 'storage' => 'database'][$area] ?? 'shield';
        }

        return $pictures;
    }

    /** The picture of a reason code or of its category. */
    public static function category(string $code): string
    {
        return self::CATEGORIES[explode('.', $code, 2)[0]] ?? 'flag';
    }

    /**
     * The pictures of lists of reasons under headings: a reason and its heading have the picture of their category.
     *
     * @param  array<array-key, array<array-key, mixed>>  $groups  heading => code => name
     * @return array{pictures: array<string, key-of<Glyphs::PATHS>|string>, headings: array<array-key, string>}
     */
    public static function reasons(array $groups): array
    {
        $pictures = ['frequent' => self::CATEGORIES['frequent']];
        $headings = [];

        foreach ($groups as $heading => $items) {
            foreach (array_keys($items) as $code) {
                $category = explode('.', (string) $code, 2)[0];
                $headings[$heading] = $category;
                $pictures[$category] = self::category($category);
                $pictures[(string) $code] = self::category((string) $code);
            }
        }

        return ['pictures' => $pictures, 'headings' => $headings];
    }

    /** The picture of a setting, by its key. */
    public static function setting(string $key): string
    {
        $found = array_find_key(self::SETTINGS, static fn (string $glyph, string $start): bool => str_starts_with($key, $start));

        return $found === null ? (self::SETTING_GROUPS[explode('.', $key, 2)[0]] ?? 'sliders') : self::SETTINGS[$found];
    }

    /** The picture in front of an input of the forms, by the name it is bound to. */
    public static function input(string $name): string
    {
        // A setting is bound by its key, written with "__" for its dots.
        if (str_contains($name, '__')) {
            return self::setting(str_replace('__', '.', substr($name, (int) strrpos('.'.$name, '.'))));
        }

        $parts = explode('.', $name);

        // "names.en" is a name in one language, "form.name" the name of a form.
        return self::field(in_array($parts[0], ['titles', 'bodies', 'names', 'texts'], true) ? $parts[0] : $parts[count($parts) - 1]);
    }
}
