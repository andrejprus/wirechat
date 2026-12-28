<?php

namespace App\Livewire\Admin\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

trait FiltersByDate
{
    #[FlatInput]
    public string $from = '';

    #[FlatInput]
    public string $to = '';

    public function updatedFrom(): void
    {
        $this->page = 1;
    }

    public function updatedTo(): void
    {
        $this->page = 1;
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    protected function betweenDates(Builder $query): Builder
    {
        // Anything but a date from the date field is ignored.
        $day = static fn (string $value): ?Carbon => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $part)
            && checkdate((int) $part[2], (int) $part[3], (int) $part[1]) ? Carbon::parse($value) : null;

        if ($from = $day($this->from)) {
            $query->where('created_at', '>=', $from->startOfDay());
        }

        if ($to = $day($this->to)) {
            $query->where('created_at', '<=', $to->endOfDay());
        }

        return $query;
    }
}
