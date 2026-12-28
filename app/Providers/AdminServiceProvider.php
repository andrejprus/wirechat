<?php

namespace App\Providers;

use App\Livewire\Admin\Groups;
use App\Livewire\Admin\Statistics;
use App\Livewire\Admin\Users;
use App\View\Composers\AdminPage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * The administration pages under /admin. Registered by AppServiceProvider.
 */
class AdminServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::component('app.admin.statistics', Statistics::class);
        Livewire::component('app.admin.users', Users::class);
        Livewire::component('app.admin.groups', Groups::class);
        View::composer('app::admin.page', AdminPage::class);

        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/admin.php');
    }
}
