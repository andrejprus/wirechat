<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use BackedEnum;
use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Livewire\Component;
use ReflectionNamedType;
use ReflectionProperty;
use TypeError;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Invite;

trait ResolvesComponentArguments
{
    /** Keep the existing PHP helpers off Livewire's browser action surface. */
    public function callResolvesComponentArguments(string $methodName): void
    {
        abort_if(in_array(strtolower($methodName), ['resolvecomponentprops', 'getpublicpropertytypes'], true), 403);
    }

    public function resolveComponentProps(array $attributes, Component $component): Collection
    {
        return $this->getPublicPropertyTypes($component)
            ->intersectByKeys($attributes)
            ->map(function ($className, $propName) use ($attributes, $component) {
                if ($attributes[$propName] === null && (new ReflectionProperty($component, $propName))->getType()?->allowsNull()) {
                    return null;
                }

                return $this->resolveParameter($attributes, $propName, $className);
            });
    }

    protected function resolveParameter($attributes, $parameterName, $parameterClassName)
    {
        $value = $attributes[$parameterName];

        if ($value instanceof $parameterClassName) {
            return $value;
        }

        abort_unless(is_int($value) || is_string($value), 422, __('wirechat::errors.action_incomplete'));

        if (is_subclass_of($parameterClassName, BackedEnum::class)) {
            try {
                $case = $parameterClassName::tryFrom($value);
            } catch (TypeError) {
                $case = null;
            }

            return $case ?? abort(422, __('wirechat::errors.action_incomplete'));
        }

        abort_unless(is_a($parameterClassName, UrlRoutable::class, true), 422, __('wirechat::errors.action_incomplete'));

        $class = match ($parameterClassName) {
            Conversation::class => Wirechat::conversationModelClass(),
            Invite::class => Wirechat::inviteModelClass(),
            default => $parameterClassName,
        };

        $instance = app()->make($class);
        $resolved = $instance->resolveRouteBinding($value);
        if (! $resolved) {
            if ($instance instanceof Model) {
                throw (new ModelNotFoundException)->setModel($instance::class, [$value]);
            }

            abort(404);
        }

        return $resolved;
    }

    public function getPublicPropertyTypes($component): Collection
    {
        return collect($component->all())
            ->map(function ($value, $name) use ($component) {
                $type = (new ReflectionProperty($component, $name))->getType();

                return $type instanceof ReflectionNamedType && ! $type->isBuiltin() ? $type->getName() : null;
            })
            ->filter();
    }
}
