<?php

declare(strict_types=1);

namespace App\Providers;

use App\Livewire\Account\OccasionCards;
use App\Livewire\Account\OccasionSwitches;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Reminders of birthdays and anniversaries of acquaintance (see Occasions). */
class OccasionServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::component('app.occasion-cards', OccasionCards::class);
        Livewire::component('app.occasion-switches', OccasionSwitches::class);
    }
}
