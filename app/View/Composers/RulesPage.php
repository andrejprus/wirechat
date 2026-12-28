<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Moderation\Reasons;
use Illuminate\View\View;

/** app::rules: what accounts can be restricted for. */
class RulesPage
{
    public function compose(View $view): void
    {
        $view->with('rules', array_filter(Reasons::grouped(), static fn (string $category): bool => $category !== __('account::reasons.categories.other'), ARRAY_FILTER_USE_KEY));
    }
}
