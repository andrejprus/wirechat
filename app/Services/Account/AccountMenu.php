<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\Statuses;

/**
 * What the menu of the signed-in account shows. It reads the signed-in model only,
 * so no other person's address can get here.
 *
 * @phpstan-import-type ShownStatus from Statuses
 */
final class AccountMenu
{
    /** @return array{name: string, username: ?string, email: ?string, avatar: mixed, editor: ?string, admin: ?string}|null */
    public function identity(?Authenticatable $viewer): ?array
    {
        if (! $viewer instanceof Model) {
            return null;
        }

        $account = $viewer instanceof User ? $viewer : null;
        $username = $account && ProfileDetails::availableForDisplay(request())
            ? $account->profile()->toBase()->value('username')
            : null;
        $email = $viewer->getAttribute('email');

        return [
            'name' => (string) ($viewer->getAttribute('wirechat_name') ?? $viewer->getAttribute('name')),
            'username' => is_string($username) && $username !== '' ? '@'.$username : null,
            'email' => is_string($email) && $email !== '' ? $email : null,
            'avatar' => $viewer->getAttribute('wirechat_avatar_url'),
            // The profile editor serves verified users of the application only.
            'editor' => $account?->hasVerifiedEmail() ? 'app.settings.profile' : null,
            'admin' => $account?->mayAdminister() ? route('admin.statistics') : null,
        ];
    }

    /**
     * Whether the menu offers a status, and the one the account has now.
     *
     * @return array{hasStatuses: bool, ownStatus: ShownStatus|null}
     */
    public function status(Panel $panel, ?Authenticatable $viewer): array
    {
        $hasStatuses = $viewer instanceof Model && $panel->hasStatuses();

        return [
            'hasStatuses' => $hasStatuses,
            'ownStatus' => $hasStatuses ? app(Statuses::class)->shownTo($viewer, $viewer) : null,
        ];
    }
}
