<?php

namespace App\Moderation;

use App\Models\User;
use App\Services\Admin\Alerts;
use App\Services\Admin\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Journal
{
    /** Actions that cannot easily be undone, or change who may do what. */
    public const array DANGEROUS = ['account_deactivate', 'account_anonymise', 'account_delete', 'account_purged', 'user_blocked', 'group_blocked',
        'group_removed', 'group_deleted', 'group_cleared', 'group_merged', 'role_assigned', 'role_revoked', 'role_saved', 'role_removed', 'setting_changed', 'setting_reset', 'two_factor_reset', 'storage_cleared'];

    /**
     * Call inside the transaction of the action, so neither is stored alone.
     * No passwords, tokens or message text in $before and $after.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function record(
        User $actor,
        string $action,
        ?Model $subject = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        string $result = 'success',
    ): void {
        JournalEntry::query()->create([
            'actor_id' => $actor->getKey(),
            'actor_label' => $this->label($actor),
            'role' => $actor->adminRole(),
            'result' => $result,
            'action' => $action,
            'subject_type' => $subject ? Str::snake(class_basename($subject)) : null,
            'subject_id' => $subject?->getKey(),
            'subject_label' => $subject ? $this->label($subject) : null,
            'reason_code' => $reason,
            'before' => $before,
            'after' => $after,
            'ip' => request()->ip(),
            'device' => Str::limit((string) request()->userAgent(), 250, ''),
        ]);

        if ($result === 'success' && in_array($action, self::DANGEROUS, true) && app(Settings::class)->get('journal.mail_dangerous', false)) {
            app(Alerts::class)->send('journal.view', 'account::alerts.dangerous_subject', [
                ['account::alerts.dangerous_line', ['actor' => $this->label($actor), 'action' => JournalEntry::label($action), 'subject' => $subject ? $this->label($subject) : '—']],
            ]);
        }
    }

    /** A name that still reads after the record is gone. */
    private function label(Model $record): string
    {
        $email = $record->getAttribute('email');

        return Str::limit(trim($record->getAttribute('name').($email ? " <{$email}>" : '')), 500, '');
    }
}
