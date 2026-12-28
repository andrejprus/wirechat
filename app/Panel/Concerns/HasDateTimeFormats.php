<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\DateFormat;
use Wirechat\Wirechat\Enums\TimeFormat;
use Wirechat\Wirechat\Facades\Wirechat;

trait HasDateTimeFormats
{
    protected ?Closure $dateTimeFormatsSource = null;

    /**
     * Take the date and time format of a user from somewhere else than the chat
     * settings. `$source` receives the user and returns `['date' => ..., 'time' => ...]`
     * with values of DateFormat and TimeFormat; what is missing is automatic.
     * The settings screen then offers no choice of its own.
     *
     * @param  Closure(Model): array{date?: DateFormat|string|null, time?: TimeFormat|string|null}  $source
     */
    public function dateTimeFormatsUsing(Closure $source): static
    {
        $this->dateTimeFormatsSource = $source;

        return $this;
    }

    public function offersDateTimeFormats(): bool
    {
        return $this->dateTimeFormatsSource === null;
    }

    /** @return array{DateFormat, TimeFormat} */
    public function dateTimeFormatsFor(Model $user): array
    {
        if ($this->dateTimeFormatsSource === null) {
            $settings = Wirechat::settings($user);
            $chosen = ['date' => $settings->date_format, 'time' => $settings->time_format];
        } else {
            $chosen = ($this->dateTimeFormatsSource)($user);
        }

        $date = $chosen['date'] ?? null;
        $time = $chosen['time'] ?? null;

        return [
            $date instanceof DateFormat ? $date : DateFormat::tryFrom((string) $date) ?? DateFormat::AUTO,
            $time instanceof TimeFormat ? $time : TimeFormat::tryFrom((string) $time) ?? TimeFormat::AUTO,
        ];
    }
}
