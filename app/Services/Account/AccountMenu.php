<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\Statuses;
use Wirechat\Wirechat\Support\Glyphs;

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
     * The menu as the endpoint of its Vue screen answers it. Without settings and without
     * the administration there is no menu, only the photo and the way out.
     *
     * @return array<string, mixed>
     */
    public function reply(Panel $panel, User $account): array
    {
        $identity = $this->identity($account) ?? abort(401);
        $settings = $panel->hasSettings();
        $menu = $settings || $identity['admin'] !== null;
        $reply = [
            'menu' => $menu,
            'avatar' => $identity['avatar'],
            'presence' => $panel->hasPresence(),
            'logout' => route('logout', absolute: false),
        ];
        $strings = ['online' => __('wirechat::presence.status.online'), 'logout' => __('app::auth.logout')];

        if (! $menu) {
            return $reply + ['strings' => $strings];
        }

        ['hasStatuses' => $hasStatuses, 'ownStatus' => $status] = $this->status($panel, $account);
        $left = Statuses::millisecondsLeft($status['ends'] ?? null);

        return $reply + [
            'name' => $identity['name'],
            'username' => $identity['username'],
            'email' => $identity['email'],
            'admin' => $identity['admin'],
            'settings' => $settings,
            'editor' => $settings && $identity['editor'] !== null,
            'hasStatuses' => $hasStatuses,
            // One that ran out since it was read is not shown.
            'status' => $status === null || $left === 0 ? null : ['emoji' => $status['emoji'], 'text' => $status['text'], 'left' => $left],
            'smile' => ['name' => 'smile', 'path' => Glyphs::path('smile')],
            'strings' => $strings + [
                'signedInAs' => __('app::auth.signed_in_as'),
                'setStatus' => __('wirechat::status.set'),
                'editProfile' => __('wirechat::chats.settings.edit_profile'),
                'settings' => __('wirechat::chats.settings.actions.open.label'),
                'appearance' => __('wirechat::chats.settings.appearance.heading'),
                'language' => __('app::auth.language'),
                'admin' => __('account::admin.link'),
            ],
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
