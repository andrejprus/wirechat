<?php

namespace App\Admin;

use App\Http\Middleware\SetLocale;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Color;

/**
 * Every setting an administrator can change: its group and type, the value the
 * installation has without it, and how a stored value takes effect. A setting
 * with neither "config" nor "panel" is read by the code it concerns.
 *
 * @phpstan-type Definition array{group: string, type: string, default: mixed, config?: string, panel?: string, options?: list<string>, min?: int, max?: int}
 */
class SettingsCatalogue
{
    /** Extensions a browser could run are never accepted as attachments. */
    public const array FORBIDDEN_TYPES = ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'html', 'htm', 'xhtml', 'svg', 'xml', 'js', 'mjs', 'exe', 'sh', 'bat', 'cmd', 'msi', 'jar', 'htaccess'];

    public const array COLORS = ['blue', 'indigo', 'violet', 'purple', 'fuchsia', 'pink', 'rose', 'red', 'orange', 'amber', 'green', 'emerald', 'teal', 'cyan', 'sky', 'zinc'];

    /** @return array<string, Definition> */
    public static function all(): array
    {
        $bool = static fn (string $group, bool $default, ?string $panel = null): array => ['group' => $group, 'type' => 'bool', 'default' => $default] + ($panel === null ? [] : ['panel' => $panel]);
        $int = static fn (string $group, ?int $default, int $min, int $max, ?string $panel = null, ?string $config = null): array => ['group' => $group, 'type' => 'int', 'default' => $default, 'min' => $min, 'max' => $max]
            + ($panel === null ? [] : ['panel' => $panel]) + ($config === null ? [] : ['config' => $config]);
        $text = static fn (string $group, string $type = 'string', mixed $default = '', ?string $config = null): array => ['group' => $group, 'type' => $type, 'default' => $default]
            + ($config === null ? [] : ['config' => $config]);
        $choice = static fn (string $group, string $default, array $options, ?string $config = null): array => ['group' => $group, 'type' => 'choice', 'default' => $default, 'options' => $options]
            + ($config === null ? [] : ['config' => $config]);

        return [
            'registration.mode' => $choice('registration', 'open', ['open', 'closed', 'invite']),
            'registration.allowed_domains' => $text('registration', 'list', []),
            'registration.blocked_domains' => $text('registration', 'list', []),
            'registration.verify_email' => $bool('registration', true),
            'password.min' => $int('registration', 8, 8, 72),
            'password.mixed_case' => $bool('registration', false),
            'password.numbers' => $bool('registration', false),
            'password.symbols' => $bool('registration', false),
            'login.attempts_per_minute' => $int('registration', 0, 0, 1000),
            'login.remember' => $bool('registration', true),
            'session.lifetime' => $int('registration', null, 5, 525600, config: 'session.lifetime'),

            'attachments.enabled' => $bool('attachments', true, 'attachments'),
            'attachments.media_types' => ['group' => 'attachments', 'type' => 'types', 'default' => null, 'panel' => 'mediaMimes'],
            'attachments.file_types' => ['group' => 'attachments', 'type' => 'types', 'default' => null, 'panel' => 'fileMimes'],
            'attachments.media_max_kb' => $int('attachments', null, 1, 51200, 'mediaMaxUploadSize'),
            'attachments.file_max_kb' => $int('attachments', null, 1, 51200, 'fileMaxUploadSize'),
            'attachments.max_uploads' => $int('attachments', null, 1, 50, 'maxUploads'),
            'attachments.photo_compression' => $bool('attachments', true, 'photoCompression'),
            'attachments.voice' => $bool('attachments', true, 'voiceMessages'),
            'attachments.video_messages' => $bool('attachments', true, 'videoMessages'),

            'chats.who_creates_chats' => $choice('chats', 'everyone', ['everyone', 'staff', 'administrators']),
            'chats.who_creates_groups' => $choice('chats', 'everyone', ['everyone', 'staff', 'administrators']),
            'chats.create_chats' => $bool('chats', true, 'createChatAction'),
            'chats.create_groups' => $bool('chats', true, 'createGroupAction'),
            'chats.max_members' => $int('chats', null, 2, 100000, 'maxGroupMembers'),
            'chats.message_requests' => $bool('chats', true, 'messageRequests'),
            'chats.forwarding' => $bool('chats', true, 'messageForwarding'),
            'chats.reactions' => $bool('chats', true, 'messageReactions'),
            'chats.editing' => $bool('chats', true, 'editMessageAction'),
            'chats.deleting' => $bool('chats', true, 'deleteMessageActions'),
            'chats.pinning' => $bool('chats', true, 'messagePinning'),
            'chats.important' => $bool('chats', true, 'importantMessages'),
            'chats.read_times' => $bool('chats', true, 'messageReadTimes'),

            'limits.messages_per_minute' => $int('limits', 60, 1, 1000, config: 'wirechat.messages_per_minute'),
            'limits.new_chats_per_day' => $int('limits', 0, 0, 100000),
            'limits.invites_per_day' => $int('limits', 0, 0, 100000),
            'limits.registrations_per_ip_per_day' => $int('limits', 0, 0, 100000),

            'interface.name' => $text('interface', default: null, config: 'app.name'),
            'interface.color' => $choice('interface', '', self::COLORS),
            'interface.locale' => $choice('interface', (string) config('app.locale'), array_keys(SetLocale::LOCALES), 'app.locale'),
            'interface.logo' => $text('interface', 'image'),
            'interface.icon' => $text('interface', 'image'),
            'interface.banner' => $text('interface', 'text'),
            'interface.banner_until' => $text('interface', 'date'),
            'interface.maintenance' => $bool('interface', false),
            'interface.maintenance_text' => $text('interface', 'text'),

            'mail.from_name' => $text('mail', default: null, config: 'mail.from.name'),
            'mail.from_address' => $text('mail', 'email', null, 'mail.from.address'),

            'moderation.violation_days' => $int('moderation', 180, 1, 3650),
            'reports.due_days' => $int('moderation', 3, 1, 365),
            'reports.daily_limit' => $int('moderation', 10, 1, 1000),
            'reports.unfounded_limit' => $int('moderation', 5, 1, 1000),
            'groups.freeze_reports' => $int('moderation', 0, 0, 1000),
            'groups.reassign_blocked_owner' => $bool('moderation', false),
            'journal.retention_days' => $int('moderation', 0, 0, 36500),
            'journal.mail_dangerous' => $bool('moderation', false),

            'security.two_factor' => $choice('security', 'off', ['off', 'optional', 'staff']),
            'security.idle_minutes' => $int('security', 0, 0, 1440),
            'security.admin_ips' => $text('security', 'list', []),
            'security.second_approval' => $bool('security', false),

            'admins.notify_new' => $bool('notifications', false),
            'admins.daily_digest' => $bool('notifications', false),

            'storage.warn_disk_percent' => $int('storage', 90, 1, 100),
            'storage.warn_queue' => $int('storage', 1000, 1, 1000000),
            'storage.warn_email' => $text('storage', 'email'),
        ];
    }

    /** The value in force before anything stored is applied. */
    public static function current(string $key, Panel $panel): mixed
    {
        $definition = self::all()[$key];

        if (isset($definition['config'])) {
            return config($definition['config'], $definition['default']);
        }

        if (! isset($definition['panel'])) {
            return $definition['default'];
        }

        return match ($definition['panel']) {
            'attachments' => $panel->hasAttachments(),
            'mediaMimes' => $panel->getMediaMimes() ?? [],
            'fileMimes' => $panel->getFileMimes() ?? [],
            'mediaMaxUploadSize' => $panel->getMediaMaxUploadSize(),
            'fileMaxUploadSize' => $panel->getFileMaxUploadSize(),
            'maxUploads' => $panel->getMaxUploads(),
            'photoCompression' => $panel->hasPhotoCompression(),
            'voiceMessages' => $panel->hasVoiceMessages(),
            'videoMessages' => $panel->hasVideoMessages(),
            'createChatAction' => $panel->hasCreateChatAction(),
            'createGroupAction' => $panel->hasCreateGroupAction(),
            'maxGroupMembers' => $panel->getMaxGroupMembers(),
            'messageRequests' => $panel->hasMessageRequests(),
            'messageForwarding' => $panel->hasMessageForwarding(),
            'messageReactions' => $panel->hasMessageReactions(),
            'editMessageAction' => $panel->hasEditMessageAction(),
            'deleteMessageActions' => $panel->hasDeleteMessageActions(),
            'messagePinning' => $panel->hasMessagePinning(),
            'importantMessages' => $panel->hasImportantMessages(),
            'messageReadTimes' => $panel->hasMessageReadTimes(),
            default => $definition['default'],
        };
    }

    public static function apply(string $key, mixed $value, Panel $panel): void
    {
        $definition = self::all()[$key] ?? null;

        if ($definition === null) {
            return;
        }

        if (isset($definition['config'])) {
            config([$definition['config'] => $value]);
        } elseif (isset($definition['panel'])) {
            $panel->{$definition['panel']}($value);
        } elseif ($key === 'interface.color' && in_array($value, self::COLORS, true)) {
            $panel->colors(['primary' => constant(Color::class.'::'.ucfirst($value))]);
        } elseif ($key === 'interface.icon' && $value !== '') {
            $panel->favicon(self::url($value));
        }
    }

    /** The address of an uploaded picture. */
    public static function url(string $path): string
    {
        return '/storage/'.$path;
    }
}
