<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

trait ResolvesPanelSearchResults
{
    public function updatingSearch($value, $key = null): void
    {
        abort_unless($key === null && ($value === null || is_string($value)), 422);
    }

    /**
     * Whether nobody is listed because the search names the account doing it,
     * which is left out where nobody writes to themselves.
     */
    protected function searchedOwnAccount(mixed $listed): bool
    {
        $user = auth()->user();

        return collect($listed)->isEmpty() && ! $this->panel()->hasSelfMessaging()
            && is_string($this->search) && $user !== null
            && $user->isOwnWirechatIdentifier($this->search);
    }

    private function matchesPanelSearchResult(Model $model, mixed $id, string $class): bool
    {
        return (is_string($id) || is_int($id))
            && (string) $model->getKey() === (string) $id
            && $model->getMorphClass() === $class;
    }

    protected function resolvePanelSearchResult($id, string $class): ?Model
    {
        if ((! is_string($id) && ! is_int($id)) || blank($this->search)) {
            return null;
        }

        return $this->panelSearchModels()
            ->first(fn (Model $model): bool => $this->matchesPanelSearchResult($model, $id, $class));
    }

    /** @return Collection<int, Model> */
    protected function panelSearchModels(): Collection
    {
        return collect($this->panel()->searchUsers($this->search)->collection)
            ->map(fn ($resource) => $resource->resource ?? null)
            ->filter(fn ($model) => $model instanceof Model)
            // Nobody offers themselves where nobody writes to themselves.
            ->reject(fn (Model $model): bool => ! $this->panel()->hasSelfMessaging() && $model->is(auth()->user()))
            ->values();
    }
}
