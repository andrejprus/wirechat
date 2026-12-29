<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Moderation\Appeal;
use App\Moderation\Report;
use App\Moderation\Restriction;
use App\Moderation\SubjectType;
use App\Services\Account\ProfileDetails;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;

/** Counts over a period of days (UTC). No content is read. */
class PeriodStatistics
{
    /** @return array<string, int|float> */
    public function figures(Carbon $from, Carbon $to, string $language = '', string $country = ''): array
    {
        $range = [$from, $to];
        $hours = $this->reports($language, $country)->whereBetween('handled_at', $range)->toBase()
            ->selectRaw('avg((julianday(handled_at) - julianday(created_at)) * 24) as hours')->value('hours');

        return [
            'new_users' => $this->users($language, $country)->whereBetween('created_at', $range)->count(),
            'active_day' => $this->active($to->copy()->subDay(), $to, $language, $country),
            'active_month' => $this->active($to->copy()->subDays(30), $to, $language, $country),
            'messages' => $this->messages($language, $country)->whereBetween('created_at', $range)->count(),
            'files' => $this->files($language, $country)->whereBetween('created_at', $range)->count(),
            'bytes' => (int) $this->files($language, $country)->whereBetween('created_at', $range)->toBase()->selectRaw("coalesce(sum(json_extract(meta, '$.size')), 0) as bytes")->value('bytes'),
            'reports' => $this->reports($language, $country)->whereBetween('created_at', $range)->count(),
            'response_hours' => round((float) $hours, 1),
            'restrictions' => $this->restrictions($language, $country)->whereBetween('created_at', $range)->count(),
            'appeals' => $this->appeals($language, $country)->whereBetween('created_at', $range)->count(),
        ];
    }

    /** @return array{private: int, groups: int} */
    public function chats(): array
    {
        $count = static fn (ConversationType $type): int => Wirechat::conversationModelClass()::query()->withoutGlobalScopes()->scopes(['ofType' => [$type]])->count();

        return ['private' => $count(ConversationType::PRIVATE), 'groups' => $count(ConversationType::GROUP)];
    }

    /** @return array<string, array<string, int>> day => counts */
    public function daily(Carbon $from, Carbon $to, string $language = '', string $country = ''): array
    {
        $series = [
            'new_users' => $this->users($language, $country),
            'messages' => $this->messages($language, $country),
            'reports' => $this->reports($language, $country),
            'restrictions' => $this->restrictions($language, $country),
            'appeals' => $this->appeals($language, $country),
        ];
        $days = [];

        for ($day = $from->copy(); $day <= $to; $day->addDay()) {
            $days[$day->toDateString()] = array_fill_keys(array_keys($series), 0);
        }

        foreach ($series as $name => $query) {
            foreach ($query->whereBetween('created_at', [$from, $to])->toBase()->selectRaw('date(created_at) as day, count(*) as total')->groupByRaw('date(created_at)')->get() as $row) {
                if (isset($days[$row->day])) {
                    $days[$row->day][$name] = (int) $row->total;
                }
            }
        }

        return $days;
    }

    /** @return array<string, int> reason code => restrictions */
    public function byReason(Carbon $from, Carbon $to, string $language = '', string $country = ''): array
    {
        return $this->restrictions($language, $country)->whereBetween('created_at', [$from, $to])->toBase()->selectRaw('reason_code, count(*) as total')
            ->groupBy('reason_code')->orderByDesc('total')->pluck('total', 'reason_code')->map(static fn (mixed $total): int => (int) $total)->all();
    }

    /** @return list<string> every country an account names, to narrow the figures by */
    public function countries(): array
    {
        return $this->named('country_code');
    }

    /** @return list<string> every language an account names, to narrow the figures by */
    public function languages(): array
    {
        return $this->named('locale');
    }

    /** @return list<string> the values of a profile column that accounts have */
    private function named(string $column): array
    {
        if (! ProfileDetails::available()) {
            return [];
        }

        return (new User)->profile()->getRelated()->newQuery()->toBase()->whereNotNull($column)->where($column, '!=', '')
            ->distinct()->pluck($column)->map(static fn (mixed $value): string => (string) $value)->values()->all();
    }

    /** @return array<string, int> code => accounts, by profile column */
    public function byProfile(string $column): array
    {
        if (! ProfileDetails::available() || ! in_array($column, ['locale', 'country_code'], true)) {
            return [];
        }

        return (new User)->profile()->getRelated()->newQuery()->toBase()->whereNotNull($column)->where($column, '!=', '')
            ->selectRaw("{$column} as code, count(*) as total")->groupBy($column)->orderByDesc('total')->limit(20)->pluck('total', 'code')
            ->map(static fn (mixed $total): int => (int) $total)->all();
    }

    /** Accounts that wrote, signed in or had a session in the window. */
    private function active(Carbon $from, Carbon $to, string $language, string $country): int
    {
        $participant = new (Wirechat::participantModelClass());
        $message = new (Wirechat::messageModelClass());
        $writers = DB::table($message->getTable().' as message')->join($participant->getTable().' as member', 'member.id', '=', 'message.participant_id')
            ->where('member.participantable_type', (new User)->getMorphClass())->whereBetween('message.created_at', [$from, $to])
            ->whereRaw("case when json_valid(message.meta) then json_extract(message.meta, '$.service.event') end is null")
            ->select('member.participantable_id');

        return $this->users($language, $country)->where(static function (Builder $users) use ($writers, $from, $to): void {
            $users->whereIn('id', $writers)
                ->orWhereIn('id', DB::table('sign_ins')->where('succeeded', true)->whereBetween('created_at', [$from, $to])->whereNotNull('user_id')->select('user_id'));

            if (Schema::hasTable('user_sessions')) {
                $users->orWhereIn('id', DB::table('user_sessions')->whereBetween('last_seen_at', [$from, $to])->select('user_id'));
            }
        })->count();
    }

    /** @return Builder<User> */
    private function users(string $language, string $country): Builder
    {
        $users = User::query();

        if ($language.$country !== '' && ProfileDetails::available()) {
            $users->when($language !== '', static fn (Builder $all) => $all->whereHas('profile', static fn (Builder $profile) => $profile->where('locale', $language)))
                ->when($country !== '', static fn (Builder $all) => $all->whereHas('profile', static fn (Builder $profile) => $profile->where('country_code', $country)));
        }

        return $users;
    }

    /** @return Builder<Message> written by the accounts asked for */
    private function messages(string $language, string $country): Builder
    {
        $messages = Wirechat::messageModelClass()::query()->withoutGlobalScope(WithoutRemovedMessages::class)->notMembership();

        if ($language.$country !== '') {
            $messages->whereIn('participant_id', Wirechat::participantModelClass()::query()->withoutGlobalScopes()
                ->where('participantable_type', (new User)->getMorphClass())->whereIn('participantable_id', $this->users($language, $country)->select('id'))->select('id'));
        }

        return $messages;
    }

    /** @return Builder<Attachment> */
    private function files(string $language, string $country): Builder
    {
        $files = Wirechat::attachmentModelClass()::query()->where('attachable_type', Wirechat::messageModel()->getMorphClass());

        if ($language.$country !== '') {
            $files->whereIn('attachable_id', $this->messages($language, $country)->select('id'));
        }

        return $files;
    }

    /** @return Builder<Report> about the accounts asked for */
    private function reports(string $language, string $country): Builder
    {
        $reports = Report::query();

        if ($language.$country !== '') {
            $reports->whereIn('reported_user_id', $this->users($language, $country)->select('id'));
        }

        return $reports;
    }

    /** @return Builder<Restriction> */
    private function restrictions(string $language, string $country): Builder
    {
        $cases = Restriction::query();

        if ($language.$country !== '') {
            $cases->scopes(['about' => [SubjectType::User, $this->users($language, $country)->select('id')]]);
        }

        return $cases;
    }

    /** @return Builder<Appeal> */
    private function appeals(string $language, string $country): Builder
    {
        $appeals = Appeal::query();

        if ($language.$country !== '') {
            $appeals->whereIn('restriction_id', $this->restrictions($language, $country)->select('id'));
        }

        return $appeals;
    }
}
