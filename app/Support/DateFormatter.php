<?php

namespace Wirechat\Wirechat\Support;

use Carbon\CarbonInterface;
use Closure;
use IntlDateFormatter;
use IntlDatePatternGenerator;
use Wirechat\Wirechat\Enums\DateFormat;
use Wirechat\Wirechat\Enums\TimeFormat;

/**
 * Writes dates and times the way one reader chose. The caller sets the time zone
 * of the moment and says in `$auto` how its place writes it without a choice:
 * an isoFormat pattern, or a closure for anything a pattern cannot say.
 * The browser's half is resources/js/wirechat/date-format.ts.
 */
final readonly class DateFormatter
{
    public function __construct(
        public DateFormat $dateFormat = DateFormat::AUTO,
        public TimeFormat $timeFormat = TimeFormat::AUTO,
    ) {}

    public function date(CarbonInterface $at, string|Closure $auto = 'LL'): string
    {
        $local = $this->localized($at);

        return match ($this->dateFormat) {
            DateFormat::AUTO => $auto instanceof Closure ? $auto($local) : $local->isoFormat($auto),
            // English alone would put the month first.
            DateFormat::LONG => $local->isoFormat(str_starts_with(app()->getLocale(), 'en') ? 'D MMMM YYYY' : 'LL'),
            default => $local->isoFormat((string) $this->dateFormat->pattern()),
        };
    }

    /** A day of the current year, which some places write without it. */
    public function day(CarbonInterface $at, string $auto = 'D MMMM'): string
    {
        return match ($this->dateFormat) {
            DateFormat::AUTO => $this->localized($at)->isoFormat($auto),
            default => $this->date($at),
        };
    }

    public function time(CarbonInterface $at, string $auto = 'LT'): string
    {
        $local = $this->localized($at);

        return match ($this->timeFormat) {
            TimeFormat::AUTO => $local->isoFormat($auto),
            TimeFormat::H24 => $local->format('H:i'),
            TimeFormat::H12 => $this->twelveHour($local),
        };
    }

    public function dateTime(CarbonInterface $at, string|Closure $auto = 'LLL'): string
    {
        $local = $this->localized($at);

        if ($this->dateFormat === DateFormat::AUTO && $this->timeFormat === TimeFormat::AUTO) {
            return $auto instanceof Closure ? $auto($local) : $local->isoFormat($auto);
        }

        $pattern = is_string($auto) ? $auto : 'll';
        $date = str_starts_with($pattern, 'LLL') || str_starts_with($pattern, 'LL ') ? 'LL' : 'll';

        return $this->date($at, $date).' '.$this->time($at).(str_ends_with($pattern, ' z') ? ' '.$local->isoFormat('z') : '');
    }

    private function localized(CarbonInterface $at): CarbonInterface
    {
        return $at->toImmutable()->locale(app()->getLocale());
    }

    /** ICU's own form, so the server and the browser print the same. */
    private function twelveHour(CarbonInterface $at): string
    {
        $pattern = (new IntlDatePatternGenerator(app()->getLocale()))->getBestPattern('hmm');
        $formatter = new IntlDateFormatter(app()->getLocale(), IntlDateFormatter::NONE, IntlDateFormatter::NONE, $at->getTimezone()->getName(), null, (string) $pattern);

        return (string) $formatter->format($at->getTimestamp());
    }
}
