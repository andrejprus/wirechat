<?php

namespace App\Services\Admin;

use App\Admin\SavedView;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/**
 * The filters, sorting and columns an administrator keeps for one list. Each is
 * reached through its owner and list only, and a name is never written over.
 */
class SavedViews
{
    /** @return Builder<SavedView> */
    public function of(User $owner, string $list): Builder
    {
        return SavedView::query()->where('user_id', $owner->getKey())->where('list', $list);
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  string  $field  the field a taken name is reported on
     *
     * @throws ValidationException when the name is taken
     */
    public function create(User $owner, string $list, string $name, array $state, string $field): SavedView
    {
        return $this->store($owner, (new SavedView)->forceFill(['user_id' => $owner->getKey(), 'list' => $list]), $name, $state, $field);
    }

    /**
     * The new name and what is chosen now replace what was kept.
     *
     * @param  array<string, mixed>  $state
     *
     * @throws ValidationException when another one has the name
     */
    public function update(User $owner, string $list, int $id, string $name, array $state, string $field): SavedView
    {
        return $this->store($owner, $this->of($owner, $list)->findOrFail($id), $name, $state, $field);
    }

    /** @param array<string, mixed> $state */
    private function store(User $owner, SavedView $view, string $name, array $state, string $field): SavedView
    {
        $name = trim($name);
        $taken = static fn (): ValidationException => ValidationException::withMessages([$field => __('validation.unique', ['attribute' => __('account::lists.view_name')])]);

        // Names that differ in case only read as one. An unchanged name is left alone.
        if ($view->getAttribute('name') !== $name && $this->of($owner, $view->list)->when($view->exists, static fn (Builder $others) => $others->whereKeyNot($view->id))
            ->pluck('name')->contains(static fn (mixed $other): bool => mb_strtolower((string) $other) === mb_strtolower($name))) {
            throw $taken();
        }

        try {
            $view->forceFill(['name' => $name, 'state' => $state])->save();
        } catch (UniqueConstraintViolationException) {
            throw $taken();
        }

        return $view;
    }
}
