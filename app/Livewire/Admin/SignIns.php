<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\FiltersByDate;
use App\Livewire\Admin\Concerns\PagesResults;
use App\Moderation\SignIn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Support\Like;

class SignIns extends Component
{
    use AuthorizesAdministrator, FiltersByDate, PagesResults;

    #[FlatInput]
    public string $outcome = '';

    public function updatedOutcome(): void
    {
        $this->page = 1;
    }

    protected function ability(): string
    {
        return 'users.view';
    }

    public function render(): View
    {
        $this->administrator();
        $needle = $this->needle();

        $query = $this->betweenDates(SignIn::query())
            ->when(in_array($this->outcome, ['success', 'failed'], true), fn (Builder $attempts) => $attempts->where('succeeded', $this->outcome === 'success'))
            ->when($needle !== '', fn (Builder $attempts) => $attempts->where(function (Builder $match) use ($needle): void {
                Like::orWhereContains($match, 'email', $needle);
                Like::orWhereContains($match, 'ip', $needle);
            }))
            ->latest('id');

        ['rows' => $attempts, 'pager' => $pager] = $this->pageOf($query);

        return view('app::admin.sign-ins', [
            'pager' => $pager,
            'attempts' => $attempts->map(fn (SignIn $attempt): array => [
                'id' => $attempt->id,
                'time' => $attempt->created_at->isoFormat('LL LTS'),
                'email' => $attempt->email,
                'succeeded' => $attempt->succeeded,
                'origin' => trim($attempt->ip.' · '.$attempt->device, ' ·'),
            ])->all(),
        ]);
    }
}
