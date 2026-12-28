<?php

declare(strict_types=1);

namespace App\View\Composers;

use Illuminate\View\View;

/** app::admin.page: the heading and the links between the administration pages. */
class AdminPage
{
    public function compose(View $view): void
    {
        $current = $view->getData()['page'];

        $view->with([
            'component' => 'app.admin.'.$current,
            'links' => array_map(fn (string $page): array => [
                'url' => route('admin.'.$page),
                'label' => __('account::admin.nav.'.$page),
                'current' => $page === $current,
            ], ['statistics', 'users', 'groups']),
        ]);
    }
}
