<?php

declare(strict_types=1);

namespace App\View\Composers;

use Illuminate\View\View;

/** app::auth.layout: how long a locked form stays locked, for the countdown. */
class LockNotice
{
    public function compose(View $view): void
    {
        $until = session('locked_until');
        $seconds = is_int($until) ? $until - now()->getTimestamp() : 0;

        if ($seconds <= 0) {
            $view->with('lock', null);

            return;
        }

        [$before, $after] = array_pad(explode(':time', __('app::auth.errors.locked'), 2), 2, '');

        $view->with('lock', ['seconds' => $seconds, 'before' => $before, 'clock' => self::clock($seconds), 'after' => $after]);
    }

    public static function clock(int $seconds): string
    {
        return $seconds >= 3600
            ? sprintf('%d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds, 60) % 60, $seconds % 60)
            : sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
    }
}
