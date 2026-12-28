<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Wirechat\Wirechat\Events\MessageRequestUpdated;
use Wirechat\Wirechat\Events\PresenceChanged;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\LiveUpdates;

/** Suppress only delivery. In particular, Message::saving and UUID generation stay active. */
final class DemoScope
{
    public static function run(Closure $operation): mixed
    {
        $registry = app(PanelRegistry::class);
        $before = $registry->getCurrent();
        $panel = Wirechat::getPanel('chats');
        $live = app(LiveUpdates::class);
        $clock = Carbon::getTestNow();
        $limit = $panel->getMaxGroupMembers();
        $membershipLines = $panel->hasMembershipMessages();
        $guard = auth()->guard();
        $viewer = $guard->user();

        try {
            // A tester can invoke Artisan after authenticating. Cross-account
            // checks must not inherit that person's visibility scopes.
            if ($viewer !== null) {
                $guard->forgetUser();
                Dataset::ensure($guard->guest(), 'Run the demo outside an active web session.');
            }
            $registry->setCurrent('chats');
            $panel->maxGroupMembers(max(100, $limit));
            // The demo writes its whole history itself and owns every row of it.
            $panel->membershipMessages(false);
            app()->instance(LiveUpdates::class, new class extends LiveUpdates
            {
                public function conversationCreated(int|string $conversationId, bool $isGroup): void {}

                public function membership(Model $participant, bool $joinedOrLeft = true): void {}

                public function nameOrPhoto(Model $source, int|string|null $conversationId): void {}

                public function conversation(Model $source, int|string|null $conversationId, string $scope): void {}

                public function participant(Model $source, string $type, int|string|null $id, int|string|null $conversationId, string $scope): void {}
            });

            return Event::fakeFor($operation, [MessageRequestUpdated::class, PresenceChanged::class]);
        } finally {
            app()->instance(LiveUpdates::class, $live);
            $panel->maxGroupMembers($limit);
            $panel->membershipMessages($membershipLines);
            $registry->restoreCurrent($before);
            Carbon::setTestNow($clock);
            if ($viewer !== null) {
                $guard->setUser($viewer);
            }
        }
    }
}
