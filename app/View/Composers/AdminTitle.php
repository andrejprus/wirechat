<?php

declare(strict_types=1);

namespace App\View\Composers;

use Illuminate\View\View;

/** wirechat::layouts.app: the browser tab of an administration page carries its heading. */
class AdminTitle
{
    public function compose(View $view): void
    {
        $data = $view->getData();

        if (request()->routeIs('admin.*') && isset($data['heading'])) {
            $view->with('documentTitle', $data['heading'].' - '.__('account::admin.title'));
        }
    }
}
