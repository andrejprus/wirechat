<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Contracts\Container\ContextualAttribute;
use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Database\Eloquent\Model;
use ReflectionAttribute;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * Listens to every Livewire call, for the package's components and their
 * subclasses. A browser can name anything public, and Livewire only answers
 * with a client error where PHP raises a TypeError. An array where a model is
 * expected would end in a server error.
 */
class RefusesUnbindableArguments
{
    /**
     * @param  array<int|string, mixed>  $params
     */
    public function __invoke(object $component, string $method, array $params): void
    {
        if (! $this->isPackageComponent($component) || ! method_exists($component, $method)) {
            return;
        }

        $next = 0;

        foreach ((new ReflectionMethod($component, $method))->getParameters() as $parameter) {
            $name = $parameter->getName();

            // Filled by the container, so it takes nothing the browser sent.
            if ($parameter->getAttributes(ContextualAttribute::class, ReflectionAttribute::IS_INSTANCEOF) !== []) {
                unset($params[$name]);

                continue;
            }

            $type = $parameter->getType();
            $class = $type instanceof ReflectionNamedType && ! $type->isBuiltin() ? $type->getName() : null;

            // A service is injected too; only models and enums come from the browser.
            if ($class !== null && ! is_a($class, UrlRoutable::class, true) && ! enum_exists($class)) {
                unset($params[$name], $params[$class]);

                continue;
            }

            // As Livewire's ImplicitlyBoundMethod does: the name wins, else the next position.
            if (! $parameter->isVariadic() && ! array_key_exists($name, $params) && array_key_exists($next, $params)) {
                $params[$name] = $params[$next];
                unset($params[$next++]);
            }

            // Livewire also binds a model sent under its class name.
            $key = $class !== null && ! array_key_exists($name, $params) ? $class : $name;
            $value = $params[$key] ?? null;
            unset($params[$key]);

            abort_if($class !== null && is_a($class, Model::class, true) && is_array($value), 422);
        }
    }

    private function isPackageComponent(object $component): bool
    {
        foreach ([$component::class, ...array_values(class_parents($component))] as $class) {
            if (str_starts_with($class, 'Wirechat\\Wirechat\\Livewire\\')) {
                return true;
            }
        }

        return false;
    }
}
