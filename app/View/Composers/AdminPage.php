<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Models\User;
use Illuminate\View\View;

/** app::admin.page: the heading and the links between the administration pages. */
class AdminPage
{
    /** Every page: the translation key of its name, its icon and the right it needs. */
    private const array PAGES = [
        'statistics' => ['account::admin.nav.statistics', 'chart', 'statistics.view'],
        'users' => ['account::admin.nav.users', 'users', 'users.view'],
        'groups' => ['account::admin.nav.groups', 'chat', 'groups.view'],
        'reports' => ['account::reports.nav', 'flag', 'reports.view'],
        'appeals' => ['account::moderation.nav.appeals', 'reply', 'appeals.handle'],
        'journal' => ['account::moderation.nav.journal', 'list', 'journal.view'],
        'sign-ins' => ['account::moderation.nav.signins', 'login', 'users.view'],
        'bin' => ['account::removal.nav', 'trash', 'users.view'],
        'requests' => ['account::removal.requests', 'inbox', 'users.view'],
        'announcements' => ['account::announcements.nav', 'megaphone', 'announcements.manage'],
        'search' => ['account::find.nav', 'search', 'users.view'],
        'approvals' => ['account::approvals.nav', 'check', 'users.restrict'],
        'roles' => ['account::roles.nav', 'shield', 'roles.manage'],
        'reasons' => ['account::reasons_admin.nav', 'list', 'reasons.manage'],
        'templates' => ['account::templates.nav', 'copy', 'reasons.manage'],
        'system' => ['account::system.nav', 'database', 'storage.manage|jobs.manage'],
        'jobs' => ['account::system.failed_jobs', 'warning', 'jobs.manage'],
        'settings' => ['account::settings.nav', 'sliders', 'settings.manage'],
        'cases' => ['account::records.nav.cases', 'ban', 'users.view'],
        'conversations' => ['account::records.nav.conversations', 'chat', 'users.view'],
        'files' => ['account::records.nav.files', 'file', 'users.view'],
        // Opened from a reference, never from the menu.
        'record' => ['account::records.nav.record', 'info', ''],
    ];

    public function compose(View $view): void
    {
        $current = $view->getData()['page'];
        $user = auth()->user();
        $links = [];

        foreach (self::PAGES as $page => [$label, $icon, $ability]) {
            if ($page !== 'record' && ($page === $current || ($user instanceof User && array_any(explode('|', $ability), $user->canAdminister(...))))) {
                $links[] = ['url' => route('admin.'.$page), 'label' => __($label), 'icon' => $icon, 'current' => $page === $current];
            }
        }

        $view->with([
            'component' => 'app.admin.'.$current,
            'arguments' => $current === 'record' ? ['kind' => $view->getData()['kind'], 'record' => $view->getData()['record']] : [],
            'heading' => __(self::PAGES[$current][0]),
            'headingIcon' => self::PAGES[$current][1],
            'links' => $links,
        ]);
    }
}
