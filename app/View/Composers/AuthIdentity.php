<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Models\User;
use App\Services\Account\ProfileDetails;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\View\View;

/**
 * wirechat::livewire.chats.partials.footer: the account the viewer is signed in with.
 * It reads the signed-in model only, so no other person's address can get here.
 */
class AuthIdentity
{
    public function compose(View $view): void
    {
        $view->with('viewerIdentity', $this->identity(auth()->user()));
    }

    /** @return array{name: string, username: ?string, email: ?string, avatar: mixed, editor: ?string, admin: ?string}|null */
    private function identity(?Authenticatable $viewer): ?array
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
}
