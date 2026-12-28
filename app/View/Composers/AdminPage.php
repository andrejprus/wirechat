<?php

declare(strict_types=1);

namespace App\View\Composers;

use Illuminate\View\View;

/** app::admin.page: the heading and the links between the administration pages. */
class AdminPage
{
    /** Every page and the translation key of its name. */
    private const array PAGES = [
        'statistics' => 'account::admin.nav.statistics',
        'users' => 'account::admin.nav.users',
        'groups' => 'account::admin.nav.groups',
        'journal' => 'account::moderation.nav.journal',
        'sign-ins' => 'account::moderation.nav.signins',
        'appeals' => 'account::moderation.nav.appeals',
        'bin' => 'account::removal.nav',
    ];

    public function compose(View $view): void
    {
        $current = $view->getData()['page'];

        $view->with([
            'component' => 'app.admin.'.$current,
            'links' => array_map(fn (string $page): array => [
                'url' => route('admin.'.$page),
                'label' => __(self::PAGES[$page]),
                'current' => $page === $current,
            ], array_keys(self::PAGES)),
        ]);
    }
}
