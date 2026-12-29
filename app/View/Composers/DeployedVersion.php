<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Models\User;
use App\Moderation\ViewerZone;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Wirechat\Wirechat\Services\DateFormats;

/** app::deployed-version: when the version that answers was uploaded, as the reader writes times. */
class DeployedVersion
{
    /** The zone for a reader about whom nothing is known. */
    private const string ZONE = 'Europe/Vilnius';

    public function compose(View $view): void
    {
        $view->with('deployedLine', $this->line());
    }

    /** The line as it is shown, or null where the upload date is not known. */
    public function line(): ?string
    {
        $value = config('release.deployed_at');

        // An empty text would be read as this moment.
        if (! is_string($value) || $value === '') {
            return null;
        }

        // A damaged line in .env must not break the sign-in page.
        $at = rescue(static fn (): CarbonImmutable => CarbonImmutable::parse($value, 'UTC'), report: false);

        if ($at === null) {
            return null;
        }

        $user = auth()->user();
        $zone = ViewerZone::detected($user instanceof User ? $user : null) ?? self::ZONE;

        return (string) __('Version of :date', ['date' => app(DateFormats::class)->current()->dateTime($at->setTimezone($zone), 'LL LT')]);
    }
}
