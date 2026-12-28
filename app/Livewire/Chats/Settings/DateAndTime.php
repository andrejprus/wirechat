<?php

namespace Wirechat\Wirechat\Livewire\Chats\Settings;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Enums\DateFormat;
use Wirechat\Wirechat\Enums\TimeFormat;
use Wirechat\Wirechat\Enums\UserSetting;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Services\DateFormats;
use Wirechat\Wirechat\Services\WirechatSettingsManager;
use Wirechat\Wirechat\Support\DateFormatter;
use Wirechat\Wirechat\Support\ViewerTime;

class DateAndTime extends SettingsPage
{
    use SendsToasts;

    #[Locked]
    public string $date = 'auto';

    #[Locked]
    public string $time = 'auto';

    #[\Override]
    protected function toastsWhenBusy(string $methodName): bool
    {
        return in_array($methodName, ['setDateFormat', 'setTimeFormat'], true);
    }

    #[\Override]
    public function mount(): void
    {
        parent::mount();

        $settings = Wirechat::settings($this->settingsOwner());
        $this->date = $settings->date_format;
        $this->time = $settings->time_format;
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        parent::authorizeDialog();

        abort_unless($this->panel()->offersDateTimeFormats(), 404);
    }

    public function setDateFormat(mixed $format): void
    {
        $format = is_string($format) ? DateFormat::tryFrom($format) : null;

        abort_unless($format !== null, 422);

        $this->save(UserSetting::DATE_FORMAT, $this->date = $format->value);
    }

    public function setTimeFormat(mixed $format): void
    {
        $format = is_string($format) ? TimeFormat::tryFrom($format) : null;

        abort_unless($format !== null, 422);

        $this->save(UserSetting::TIME_FORMAT, $this->time = $format->value);
    }

    private function save(UserSetting $setting, string $value): void
    {
        app(WirechatSettingsManager::class)->updateFor($this->settingsOwner(), [$setting->value => $value]);
        app(DateFormats::class)->forget();

        $this->notifyDone(__('wirechat::toasts.format_saved'));

        // Dates are all over the page, written by the server and by scripts.
        $this->js('window.location.reload()');
    }

    protected function settingsOwner(): Model
    {
        $owner = auth()->user();

        abort_unless($owner instanceof Model, 401);

        return $owner;
    }

    public function render()
    {
        $now = now(ViewerTime::zone());

        $dates = [];
        foreach (DateFormat::cases() as $format) {
            $dates[$format->value] = (new DateFormatter($format))->date($now);
        }

        $times = [];
        foreach (TimeFormat::cases() as $format) {
            $times[$format->value] = (new DateFormatter(timeFormat: $format))->time($now, 'HH:mm');
        }

        return view('wirechat::livewire.chats.settings.date-and-time', [
            'dates' => $dates,
            'times' => $times,
            'dateGlyphs' => array_map(
                static fn (string $format): array => $format === 'auto' ? ['globe', 'text-sky-600 dark:text-sky-400'] : ['calendar', 'text-orange-600 dark:text-orange-400'],
                array_combine(array_keys($dates), array_keys($dates)),
            ),
            'timeGlyphs' => [
                'auto' => ['globe', 'text-sky-600 dark:text-sky-400'],
                'h24' => ['clock', 'text-emerald-600 dark:text-emerald-400'],
                'h12' => ['clock', 'text-violet-600 dark:text-violet-400'],
            ],
        ]);
    }
}
