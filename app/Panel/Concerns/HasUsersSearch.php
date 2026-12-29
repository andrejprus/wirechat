<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Http\Resources\WirechatUserResource;
use Wirechat\Wirechat\Support\Like;

trait HasUsersSearch
{
    /**
     * The most accounts one search reads: more than a list shows, so that it can
     * say there are more after leaving some out.
     */
    public const int USERS_SEARCH_WINDOW = 50;

    protected ?Closure $searchCallback = null;

    public function searchUsersUsing(Closure $callback): static
    {
        $this->searchCallback = $callback;

        return $this;
    }

    /**
     * Search for chatable users and return a standardized JSON resource collection.
     *
     * @return AnonymousResourceCollection
     */
    public function searchUsers(?string $needle)
    {
        return WirechatUserResource::collection(
            $this->runSearchCallback($needle)
        );
    }

    /**
     * Execute the search logic and return a collection of models.
     *
     * @return Collection
     */
    protected function runSearchCallback(?string $needle)
    {
        if (blank($needle)) {
            return collect();
        }

        if ($this->searchCallback) {
            // Expect the callback to return a Collection of models
            return ($this->searchCallback)($needle);
        }

        $userModel = $this->defaultSearchUserModel();

        // Default search: a bounded window, the closest matches first, as a collection
        // @phpstan-ignore-next-line
        $users = $userModel::query()
            ->where(function ($q) use ($needle) {
                foreach ($this->getSearchableAttributes() as $field) {
                    Like::orWhereContains($q, $field, (string) $needle);
                }
            });
        Like::orderByCloseness($users, $this->getSearchableAttributes(), (string) $needle);

        return $users
            ->orderBy($users->getModel()->getQualifiedKeyName())
            ->limit(self::USERS_SEARCH_WINDOW)
            ->get();
    }

    /**
     * @return class-string<Model>
     */
    protected function defaultSearchUserModel(): string
    {
        $class = (string) config('wirechat.models.user', config('wirechat.user_model', 'App\\Models\\User'));

        if (! class_exists($class)) {
            throw new \InvalidArgumentException("Model class '{$class}' configured in 'wirechat.models.user' does not exist.");
        }

        if (! is_a($class, Model::class, true)) {
            throw new \InvalidArgumentException("Model class '{$class}' configured in 'wirechat.models.user' must extend '".Model::class."'.");
        }

        return $class;
    }
}
