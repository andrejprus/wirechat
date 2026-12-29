<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Ui\Presenters\ChatMessagesPresenter;

/** Keeps the emoji a double tap leaves on a message; an empty one turns the double tap off. */
class SaveQuickReaction
{
    /** @param  Closure(): void  $limit  counts the write against the account's minute */
    public function handle(Panel $panel, Model|Authenticatable|null $viewer, string $emoji, Closure $limit): void
    {
        abort_unless($viewer !== null, 401);
        abort_unless($panel->hasMessageReactions(), 403);
        abort_unless($emoji === '' || in_array($emoji, $panel->getReactionEmojis(), true), 422);
        $limit();

        /** @var Model $person */
        $person = $viewer;
        $settings = Wirechat::settingModelClass()::query()->firstOrNew([
            'owner_type' => $person->getMorphClass(),
            'owner_id' => $person->getKey(),
        ]);
        $settings->data = array_merge($settings->data ?? [], [ChatMessagesPresenter::QUICK_REACTION => $emoji]);
        $settings->save();
        $person->unsetRelation('wirechatSettings');
    }
}
