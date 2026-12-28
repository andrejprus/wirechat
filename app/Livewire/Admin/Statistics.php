<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Services\Admin\SiteStatistics;
use Illuminate\View\View;
use Livewire\Component;

class Statistics extends Component
{
    use AuthorizesAdministrator;

    protected function ability(): string
    {
        return 'statistics.view';
    }

    public function render(SiteStatistics $statistics): View
    {
        $tiles = [];

        foreach ($statistics->totals() as $name => $total) {
            $tiles[$name] = ['label' => __('account::admin.statistics.'.$name), 'value' => number_format($total, 0, '.', ' ')];
        }

        return view('app::admin.statistics', ['tiles' => $tiles]);
    }
}
