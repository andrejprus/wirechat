<?php

namespace App\Livewire\Admin;

use App\Admin\Avatars;
use App\Admin\Person;
use App\Admin\Refs;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Models\User;
use App\Moderation\Reasons;
use App\Moderation\Report;
use App\Moderation\Restriction;
use App\Moderation\SubjectType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Support\Like;

/** One field for accounts, groups, reports and case numbers. */
class Search extends Component
{
    use AuthorizesAdministrator;

    #[FlatInput]
    #[Url]
    public string $q = '';

    protected function ability(): string
    {
        return 'users.view';
    }

    public function render(): View
    {
        $administrator = $this->administrator();
        $needle = trim(mb_substr($this->q, 0, 100));
        $number = preg_match('/^#?(\d{1,18})$/', $needle, $digits) ? (int) $digits[1] : null;
        $sections = [];

        if (mb_strlen($needle) >= 2 || $number !== null) {
            $users = User::query()->where(static function (Builder $any) use ($needle, $number): void {
                $any->scopes(['nameOrEmailContains' => [$needle]]);

                if ($number !== null) {
                    $any->orWhere('id', $number);
                }
            })->orderBy('name')->limit(10)->get();
            $sections['users'] = $users->map(fn (User $user): array => [
                'label' => Person::name($user), 'detail' => $this->detail($user, $needle), 'avatar' => Avatars::user($user), 'url' => route('admin.users', ['open' => $user->getKey()]),
            ])->all();

            if ($administrator->canAdminister('groups.view')) {
                $sections['groups'] = Wirechat::groupModelClass()::query()->with('cover')->whereHas('conversation')
                    ->where(static function (Builder $any) use ($needle, $number): void {
                        $any->where(static fn (Builder $name) => Like::orWhereContains($name, 'name', $needle));

                        if ($number !== null) {
                            $any->orWhere('id', $number);
                        }
                    })->orderBy('name')->limit(10)->get()->map(static fn ($group): array => [
                        'label' => (string) $group->name, 'detail' => '#'.$group->getKey(), 'avatar' => Avatars::group($group), 'url' => route('admin.groups', ['open' => $group->getKey()]),
                    ])->all();
            }

            if ($number !== null && $administrator->canAdminister('reports.view')) {
                $sections['reports'] = Report::query()->whereKey($number)->get()->map(static fn (Report $report): array => [
                    'label' => __('account::reports.number', ['number' => $report->id]), 'detail' => Reasons::label($report->reason_code), 'avatar' => null,
                    'url' => route('admin.reports', ['open' => $report->id]),
                ])->all();
            }

            if ($number !== null) {
                $sections['cases'] = Restriction::query()->whereKey($number)->whereIn('subject_type', array_column(SubjectType::cases(), 'value'))->get()->map(static fn (Restriction $case): array => [
                    'label' => __('account::restrictions.case', ['number' => $case->id]), 'detail' => $case->reason(), 'avatar' => null,
                    'url' => Refs::url('case', $case->id),
                ])->all();
            }
        }

        return view('app::admin.find', ['sections' => array_filter($sections), 'searched' => mb_strlen($needle) >= 2 || $number !== null]);
    }

    /** The address, labelled, only of an account that it and not the name has found; else the number. */
    private function detail(User $user, string $needle): string
    {
        $typed = (string) Like::fold($needle);

        return $typed !== '' && str_contains((string) Like::fold($user->email), $typed) && ! str_contains((string) Like::fold($user->name), $typed)
            ? __('account::records.fields.email').': '.$user->email : '#'.$user->getKey();
    }
}
