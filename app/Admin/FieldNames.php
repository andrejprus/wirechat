<?php

namespace App\Admin;

/**
 * What the fields of the administration pages are called in a validation message:
 * the label shown above each one.
 */
class FieldNames
{
    private const array LABELS = [
        'answer' => 'account::restrictions.answer', 'bulkAnswer' => 'account::restrictions.answer',
        'appealUntil' => 'account::restrictions.appeal_until', 'banDays' => 'account::restrictions.ban_days',
        'comment' => 'account::restrictions.comment', 'note' => 'account::restrictions.note', 'notes' => 'account::restrictions.note',
        'confirmComment' => 'account::restrictions.note', 'confirmReason' => 'account::restrictions.reason',
        'confirmSecret' => 'account::restrictions.password', 'password' => 'account::restrictions.password',
        'emailSecret' => 'account::restrictions.password', 'resetSecret' => 'account::restrictions.password',
        'customReason' => 'account::restrictions.custom', 'reason' => 'account::restrictions.reason',
        'type' => 'account::restrictions.type', 'duration' => 'account::restrictions.duration',
        'until' => 'account::restrictions.durations.date', 'startsOn' => 'account::restrictions.starts_on',
        'reportId' => 'account::restrictions.report_number', 'evidence' => 'account::restrictions.evidence',
        'liftReason' => 'account::restrictions.lift_reason', 'newEnd' => 'account::restrictions.new_end',
        'newType' => 'account::appeals.new_type',
        'card.name' => 'app::auth.fields.name', 'card.email' => 'app::auth.fields.email',
        'photo' => 'account::users.new_photo', 'cover' => 'account::users.new_photo',
        'tags' => 'account::usercard.tags', 'birthDate' => 'account::birth.label',
        'viewName' => 'account::lists.view_name', 'variant' => 'account::removal.variant',
        'heldUntil' => 'account::roles.expires', 'limitEnd' => 'account::groups.manage.read_only_until',
        'endsAt' => 'account::announcements.columns.ends',
        'transferTo' => 'account::removal.transfer_to', 'confirmEmail' => 'account::removal.confirm_email',
        'days' => 'account::system.older_than', 'kind' => 'account::lists.kind',
        'memberEmail' => 'account::groups.manage.member_email', 'limitUntil' => 'account::groups.manage.read_only_until',
        'message' => 'account::groups.manage.text', 'mergeInto' => 'account::groups.manage.merge_into',
        'clearFrom' => 'account::moderation.filters.from', 'clearTo' => 'account::moderation.filters.to',
        'rejectReason' => 'account::groups.requests.reject_reason',
        'create.name' => 'account::groups.fields.name', 'create.owner' => 'account::groups.manage.owner_email',
        'create.type' => 'account::groups.columns.type',
        'template.kind' => 'account::templates.kind', 'template.title' => 'account::templates.title',
        'titles.*' => 'account::announcements.title', 'bodies.*' => 'account::announcements.body',
        'names.*' => 'account::reasons_admin.name', 'texts.*' => 'account::reasons_admin.text',
        'channels' => 'account::announcements.columns.channels', 'channels.*' => 'account::announcements.columns.channels',
        'assign.email' => 'account::roles.email', 'assign.role' => 'account::roles.role', 'assign.expires' => 'account::roles.expires',
        'form.name' => 'account::groups.fields.name', 'form.description' => 'account::groups.fields.description',
        'form.type' => 'account::restrictions.type', 'form.slow_mode' => 'account::groups.fields.slow_mode',
        'form.lifetime' => 'account::groups.fields.lifetime', 'form.member_limit' => 'account::groups.columns.members',
        'form.announcement' => 'account::groups.fields.announcement', 'form.tags' => 'account::usercard.tags',
        'form.notes' => 'account::restrictions.note', 'form.note' => 'account::reports.note',
        'form.status' => 'account::users.status', 'form.priority' => 'account::reports.priority',
        'form.assignee' => 'account::reports.assignee', 'form.due' => 'account::reports.due',
        'form.decision' => 'account::reports.decision', 'form.answer_reporter' => 'account::reports.answer_reporter',
        'form.answer_reported' => 'account::reports.answer_reported',
        'form.slug' => 'account::reasons_admin.code', 'form.category' => 'account::reasons_admin.category',
        'form.keywords' => 'account::reasons_admin.keywords', 'form.severity' => 'account::reasons_admin.severity',
        'form.days' => 'account::reasons_admin.days', 'form.position' => 'account::reasons_admin.position',
        'form.audience' => 'account::announcements.columns.audience', 'form.audience_value' => 'account::announcements.columns.audience',
        'form.starts' => 'account::announcements.columns.starts', 'form.ends' => 'account::announcements.columns.ends',
        'form.importance' => 'account::announcements.importance',
    ];

    /** @return array<string, string> field to label */
    public static function all(): array
    {
        return array_map(static fn (string $key): string => __($key), self::LABELS);
    }
}
