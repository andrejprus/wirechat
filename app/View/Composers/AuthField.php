<?php

namespace App\View\Composers;

use Illuminate\View\View;

class AuthField
{
    public function compose(View $view): void
    {
        $type = $view->getData()['type'] ?? 'text';

        $view->with([
            'type' => $type,
            'password' => $type === 'password',
            'icon' => match ($type) {
                'password' => 'lock-closed',
                'email' => 'envelope',
                default => 'user',
            },
        ]);
    }
}
