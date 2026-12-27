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
