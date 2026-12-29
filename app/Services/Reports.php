<?php

namespace App\Services;

use App\Models\User;
use App\Moderation\GroupSettings;
use App\Moderation\Reasons;
use App\Moderation\Report;
use App\Moderation\ReportStatus;
use App\Services\Admin\Alerts;
use App\Services\Admin\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Support\MediaOptimizer;

/** Takes a report from a member. Who may see the target is checked by the dialog. */
class Reports
{
    public function __construct(private readonly Settings $settings) {}

    /** @throws ValidationException when the reporter may not file (another) one */
    public function submit(User $reporter, string $type, User|Group|Message $target, string $reason, ?string $comment, bool $attach, ?UploadedFile $screenshot): Report
    {
        $this->refuseTooMany($reporter, $type, (int) $target->getKey());

        $author = $target instanceof Message ? $target->participant?->participantable : ($target instanceof User ? $target : null);
        $group = match (true) {
            $target instanceof Group => $target,
            $target instanceof Message && $target->conversation->isGroup() => $target->conversation->group,
            default => null,
        };

        $stored = $screenshot ? MediaOptimizer::store($screenshot, 'moderation/reports', 'local', field: 'screenshot') : null;

        $report = Report::query()->create([
            'reporter_id' => $reporter->getKey(),
            'target_type' => $type,
            'target_id' => $target->getKey(),
            'reported_user_id' => $author instanceof User ? $author->getKey() : null,
            'reported_group_id' => $group?->getKey(),
            'reason_code' => $reason,
            'comment' => $comment,
            // The only message text an administrator ever sees, and only when the reporter attached it.
            'excerpt' => $attach && $target instanceof Message ? $this->excerpt($target) : null,
            'screenshot_path' => $stored ?: null,
            'priority' => Reasons::severity($reason),
            'status' => ReportStatus::New->value,
            'due_at' => now()->addDays((int) $this->settings->get('reports.due_days', 3)),
        ]);

        // The upload as it arrived is not kept.
        if ($stored && $screenshot instanceof TemporaryUploadedFile) {
            rescue(static fn () => $screenshot->delete(), report: false);
        }

        if ($group !== null) {
            $this->freezeWhenOften($group);
        }

        if ($this->settings->get('admins.notify_new', false)) {
            app(Alerts::class)->send('reports.view', 'account::alerts.report_subject', [['account::alerts.report_line', ['number' => $report->id]]]);
        }

        return $report;
    }

    /** One open report per target, a daily limit, and a stop for those who report without grounds. */
    private function refuseTooMany(User $reporter, string $type, int $target): void
    {
        $own = fn (): Builder => Report::query()->where('reporter_id', $reporter->getKey());

        $message = match (true) {
            $own()->scopes(['waiting'])->where('target_type', $type)->where('target_id', $target)->exists() => 'already',
            $own()->where('created_at', '>', now()->subDay())->count() >= (int) $this->settings->get('reports.daily_limit', 10) => 'daily_limit',
            $own()->scopes(['unfounded', 'handledSince' => [now()->subDays(30)]])->count() >= (int) $this->settings->get('reports.unfounded_limit', 5) => 'unfounded_limit',
            default => null,
        };

        if ($message !== null) {
            throw ValidationException::withMessages(['reason' => __('account::reports.refused.'.$message)]);
        }
    }

    private function excerpt(Message $message): string
    {
        $file = $message->attachment?->original_name;

        return mb_substr(trim($message->body.($file === null ? '' : "\n[{$file}]")), 0, 2000);
    }

    /** Off unless an administrator set a threshold: the group is archived until somebody looks. */
    private function freezeWhenOften(Group $group): void
    {
        $threshold = (int) $this->settings->get('groups.freeze_reports', 0);

        if ($threshold < 1 || ! GroupSettings::available()) {
            return;
        }

        $reporters = Report::query()->scopes(['waiting'])->where('reported_group_id', $group->getKey())->distinct()->count('reporter_id');

        if ($reporters >= $threshold) {
            DB::transaction(static function () use ($group): void {
                $settings = GroupSettings::of($group);
                $settings->archived = true;
                $settings->save();
            });
        }
    }
}
