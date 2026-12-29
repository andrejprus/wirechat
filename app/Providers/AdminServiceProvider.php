<?php

namespace App\Providers;

use App\Admin\AccountPolicy;
use App\Admin\TwoFactor;
use App\Livewire\Admin\Announcements;
use App\Livewire\Admin\Appeals;
use App\Livewire\Admin\Approvals as ApprovalsPage;
use App\Livewire\Admin\Bin;
use App\Livewire\Admin\Cases;
use App\Livewire\Admin\Conversations;
use App\Livewire\Admin\Files;
use App\Livewire\Admin\Groups;
use App\Livewire\Admin\Jobs;
use App\Livewire\Admin\Journal;
use App\Livewire\Admin\Peek;
use App\Livewire\Admin\Reasons;
use App\Livewire\Admin\Record;
use App\Livewire\Admin\Reports;
use App\Livewire\Admin\Requests;
use App\Livewire\Admin\Roles;
use App\Livewire\Admin\Search;
use App\Livewire\Admin\Settings as SettingsPage;
use App\Livewire\Admin\SignInLockList;
use App\Livewire\Admin\SignIns;
use App\Livewire\Admin\Statistics;
use App\Livewire\Admin\System;
use App\Livewire\Admin\Templates;
use App\Livewire\Admin\Users;
use App\Models\User;
use App\Moderation\Restrictions;
use App\Moderation\SignInRecorder;
use App\Services\Admin\Approvals;
use App\Services\Admin\Settings;
use App\View\Composers\AdminOptionGlyphs;
use App\View\Composers\AdminPage;
use App\View\Composers\AdminTitle;
use App\View\Composers\RulesPage;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->app->register(ModerationServiceProvider::class);
        $this->app->register(SettingsServiceProvider::class);
        $this->app->scoped(Settings::class);
        $this->app->scoped(Approvals::class);
        Gate::policy(User::class, AccountPolicy::class);
        Livewire::component('app.admin.appeals', Appeals::class);
        Livewire::component('app.admin.bin', Bin::class);
        Livewire::component('app.admin.statistics', Statistics::class);
        Livewire::component('app.admin.users', Users::class);
        Livewire::component('app.admin.cases', Cases::class);
        Livewire::component('app.admin.conversations', Conversations::class);
        Livewire::component('app.admin.files', Files::class);
        Livewire::component('app.admin.record', Record::class);
        Livewire::component('app.admin.groups', Groups::class);
        Livewire::component('app.admin.journal', Journal::class);
        Livewire::component('app.admin.reports', Reports::class);
        Livewire::component('app.admin.roles', Roles::class);
        Livewire::component('app.admin.search', Search::class);
        Livewire::component('app.admin.reasons', Reasons::class);
        Livewire::component('app.admin.system', System::class);
        Livewire::component('app.admin.jobs', Jobs::class);
        Livewire::component('app.admin.peek', Peek::class);
        Livewire::component('app.admin.requests', Requests::class);
        Livewire::component('app.admin.templates', Templates::class);
        Livewire::component('app.admin.announcements', Announcements::class);
        Livewire::component('app.admin.approvals', ApprovalsPage::class);
        Livewire::component('app.admin.settings', SettingsPage::class);
        Livewire::component('app.admin.sign-ins', SignIns::class);
        Livewire::component('app.admin.sign-in-locks', SignInLockList::class);
        Event::listen(Login::class, [SignInRecorder::class, 'succeeded']);
        Event::listen(Failed::class, [SignInRecorder::class, 'failed']);
        Event::listen(PasswordReset::class, static function (PasswordReset $event): void {
            if ($event->user instanceof User) {
                app(Restrictions::class)->passwordChanged($event->user);
                RateLimiter::clear(TwoFactor::failuresKey($event->user));
            }
        });
        View::composer('app::rules', RulesPage::class);
        View::composer('app::admin.page', AdminPage::class);
        View::composer('app::admin.*', AdminOptionGlyphs::class);
        // The package layout names every page after the panel; an administration page says which one it is.
        View::composer('wirechat::layouts.app', AdminTitle::class);

        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/admin.php');
    }
}
