<?php

namespace App\Providers;

use App\Admin\AdminAddresses;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Pulse\Entry;
use Laravel\Pulse\Facades\Pulse as PulseFacade;
use Laravel\Pulse\Pulse;
use Laravel\Pulse\Recorders\Queues;

/**
 * Who may read the Pulse dashboard: full administrators, from the addresses the
 * administration allows. Replaces Pulse's own rule, which opens it to anybody in
 * the local environment.
 */
class PulseServiceProvider extends ServiceProvider
{
    /**
     * Pulse 1.12 turns a job's id into a number too large for PHP 8.6, whose
     * warning then loses every queue entry. All jobs are recorded (the sample
     * rate is 1), so there is nothing to work out. Registered before Pulse
     * builds its recorders.
     */
    #[\Override]
    public function register(): void
    {
        if (! class_exists(Pulse::class)) {
            return;
        }

        $this->app->bind(Queues::class, static fn ($app): Queues => new class($app->make(Pulse::class), $app->make('config')) extends Queues
        {
            #[\Override]
            protected function shouldSampleDeterministically(string $seed): bool
            {
                return true;
            }
        });
    }

    public function boot(): void
    {
        // SlowRequests notes who was signed in even with the user recorders off.
        if (class_exists(Pulse::class)) {
            PulseFacade::filter(static fn (mixed $entry): bool => ! $entry instanceof Entry || $entry->type !== 'slow_user_request');
        }

        Gate::define('viewPulse', static fn (User $user): bool => $user->mayAdminister()
            && $user->isAdministrator()
            && AdminAddresses::allows($user, request()->ip()));
    }
}
