<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Admin\SettingsCatalogue;
use App\Services\Admin\Settings;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** The name's pictures and the notice every page carries. */
class Brand
{
    public function __construct(private readonly Settings $settings) {}

    public function compose(View $view): void
    {
        $picture = function (string $key): ?string {
            $path = (string) $this->settings->get($key, '');

            return $path === '' ? null : SettingsCatalogue::url($path);
        };
        $until = (string) $this->settings->get('interface.banner_until', '');
        $banner = trim((string) $this->settings->get('interface.banner', ''));

        $view->with([
            'brandLogo' => $picture('interface.logo'),
            'brandIcon' => $picture('interface.icon'),
            'banner' => $banner !== '' && ($until === '' || Carbon::parse($until)->endOfDay()->isFuture()) ? $banner : null,
        ]);
    }
}
