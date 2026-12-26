<?php

namespace App\View\Composers;

use App\Http\Middleware\SetLocale;
use Illuminate\View\View;

/** app::auth.locale */
class LocaleSelector
{
    public function compose(View $view): void
    {
        $view->with(['locales' => SetLocale::LOCALES, 'currentLocale' => app()->getLocale()]);
    }
}
