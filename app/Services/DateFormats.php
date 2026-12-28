<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\DateFormatter;

/** The date formatter of each reader, looked up once a request. */
class DateFormats
{
    /** @var array<string, DateFormatter> */
    private array $formatters = [];

    /** For mail and other output, name the reader: whoever is signed in may be somebody else. */
    public function for(mixed $reader): DateFormatter
    {
        if (! $reader instanceof Model) {
            return new DateFormatter;
        }

        return $this->formatters[$reader->getMorphClass().'|'.$reader->getKey()] ??= new DateFormatter(
            ...(Wirechat::currentPanel() ?? Wirechat::getDefaultPanel())->dateTimeFormatsFor($reader),
        );
    }

    /** For the signed-in viewer of this page. */
    public function current(): DateFormatter
    {
        return $this->for(auth()->user());
    }

    public function forget(): void
    {
        $this->formatters = [];
    }
}
