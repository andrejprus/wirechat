<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Services\CountryRestrictions;
use Wirechat\Wirechat\Support\Countries;

/** The searchable list behind x-wirechat::country-picker. */
trait PicksCountries
{
    /** @var list<string> */
    #[Locked]
    public array $allowedCountries = [];

    public $countrySearch = '';

    public function toggleCountry(mixed $code): void
    {
        abort_unless(app(CountryRestrictions::class)->enabled(), 403);
        $code = Countries::normalize([$code])[0] ?? null;
        abort_if($code === null, 422);

        $this->allowedCountries = in_array($code, $this->allowedCountries, true)
            ? array_values(array_diff($this->allowedCountries, [$code]))
            : Countries::normalize([...$this->allowedCountries, $code]);
    }

    public function clearCountries(): void
    {
        $this->allowedCountries = [];
    }

    /** @return array{countryRows: list<array<string, mixed>>, chosenCountries: list<array<string, string>>} */
    protected function countryPickerData(): array
    {
        $search = is_string($this->countrySearch) ? mb_strtolower(trim($this->countrySearch)) : '';
        $rows = [];
        $chosen = [];

        foreach (Countries::options() as $country) {
            $selected = in_array($country['value'], $this->allowedCountries, true);

            if ($selected) {
                $chosen[] = $country;
            }

            if ($search === '' || str_contains(mb_strtolower($country['label'].' '.$country['note']), $search)) {
                $rows[] = [...$country, 'selected' => $selected];
            }
        }

        return ['countryRows' => $rows, 'chosenCountries' => $chosen];
    }
}
