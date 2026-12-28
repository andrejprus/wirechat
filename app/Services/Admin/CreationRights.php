<?php

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Wirechat\Wirechat\Panel;

/**
 * Who may start chats and create groups. Everyone, unless an administrator
 * narrowed it; without a signed-in account (queues, the console) nothing is refused.
 */
class CreationRights
{
    /** @param "chats"|"groups" $what */
    public static function allows(string $what): bool
    {
        $who = app(Settings::class)->get('chats.who_creates_'.$what, 'everyone');
        $user = Auth::user();

        if (! $user instanceof User) {
            return true;
        }

        return match ($who) {
            'staff' => $user->isStaff(),
            'administrators' => $user->isAdministrator(),
            default => true,
        };
    }

    /** @param "chats"|"groups" $what */
    public static function refuse(string $what): void
    {
        abort_unless(self::allows($what), 403, __($what === 'chats' ? 'wirechat::errors.cannot_create_chats' : 'wirechat::errors.cannot_create_groups'));
    }

    /** Hides the buttons and dialogs from whoever may not create. */
    public static function apply(Panel $panel): void
    {
        $narrowed = static fn (string $what): bool => ! in_array(app(Settings::class)->get('chats.who_creates_'.$what, 'everyone'), ['everyone', '', null], true);

        if ($narrowed('chats')) {
            $on = $panel->hasCreateChatAction();
            $panel->createChatAction(static fn (): bool => $on && self::allows('chats'));
        }

        if ($narrowed('groups')) {
            $on = $panel->hasCreateGroupAction();
            $panel->createGroupAction(static fn (): bool => $on && self::allows('groups'));
        }
    }
}
