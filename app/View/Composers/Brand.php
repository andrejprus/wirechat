<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Admin\SettingsCatalogue;
use App\Models\User;
use App\Moderation\Announcement;
use App\Services\Admin\Settings;
use App\Services\Banners;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** The name's pictures and the notice every page carries. */
class Brand
{
    public function __construct(private readonly Settings $settings, private readonly Banners $banners) {}

    /** @return list<array{id: int, title: string, body: string, confirm: bool, urgent: bool}> */
    private function announcements(): array
    {
        $user = auth()->user();

        return $user instanceof User ? array_map(static fn (Announcement $one): array => [
            'id' => $one->id, 'title' => $one->title(), 'body' => $one->body(), 'confirm' => $one->needs_confirmation, 'urgent' => $one->importance === 3,
        ], $this->banners->for($user)) : [];
    }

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
            'touchIcon' => $picture('interface.icon') ?? '/brand/icon-180.png?v=2',
            'manifestUrl' => $picture('interface.logo') || $picture('interface.icon') ? route('manifest', absolute: false) : '/manifest.json?v=2',
            'announcements' => $this->announcements(),
            'banner' => $banner !== '' && ($until === '' || Carbon::parse($until)->endOfDay()->isFuture()) ? $banner : null,
        ]);
    }
}
