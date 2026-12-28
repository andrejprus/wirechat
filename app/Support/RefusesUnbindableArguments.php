<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Contracts\Container\ContextualAttribute;
use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportEvents\SupportEvents;
use ReflectionAttribute;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;

/**
 * Listens to every Livewire call, for components that extend the package's or
 * use its traits. A browser can name anything public with any arguments, and
 * Livewire answers with a server error where PHP raises a TypeError or cannot
 * fill a parameter. Those calls are refused here instead.
 */
class RefusesUnbindableArguments
{
    /**
     * Trait hooks Livewire runs itself. They are public for that reason only.
     *
     * @var list<string>
     */
    private const HOOKS = ['call', 'exception', 'initialize', 'rendering', 'rendered'];

    /**
     * @param  array<int|string, mixed>  $params
     */
    public function __invoke(object $component, string $method, array $params): void
    {
        if (! PackageLineage::uses($component::class) || ! method_exists($component, $method)) {
            return;
        }

        // Livewire would answer a helper the browser cannot call with a server error.
        abort_unless((new ReflectionMethod($component, $method))->isPublic(), 403);
        abort_if($this->isTraitHook($component, $method), 403);
        $this->check($component, $method, $params);
    }

    /**
     * An event the browser names runs its listener with the browser's arguments.
     * Livewire does so in its own call hook, so this has to listen before it.
     *
     * @param  array<int|string, mixed>  $params
     */
    public function event(object $component, string $method, array $params): void
    {
        [$name, $arguments] = [$params[0] ?? null, $params[1] ?? null];

        if ($method !== '__dispatch' || ! is_string($name) || ! is_array($arguments)
            || ! PackageLineage::uses($component::class)
            || ! in_array($name, SupportEvents::getListenerEventNames($component), true)) {
            return;
        }

        $listener = SupportEvents::getListenerMethodName($component, $name);

        if (method_exists($component, $listener)) {
            $this->check($component, $listener, $arguments);
        }
    }

    private function isTraitHook(object $component, string $method): bool
    {
        foreach (class_uses_recursive($component) as $trait) {
            foreach (self::HOOKS as $hook) {
                if (strcasecmp($method, $hook.class_basename($trait)) === 0) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<int|string, mixed>  $params
     */
    private function check(object $component, string $method, array $params): void
    {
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
            $given = array_key_exists($key, $params);
            $value = $params[$key] ?? null;
            unset($params[$key]);

            if (! $given) {
                abort_unless($this->isFillable($parameter), 422);

                continue;
            }

            if ($parameter->isVariadic()) {
                continue;
            }

            if ($class !== null) {
                abort_if(($value === null && ! $parameter->allowsNull()) || ($value !== null && ! is_scalar($value) && is_a($class, Model::class, true)), 422);
                abort_if(enum_exists($class) && $value !== null && ! is_scalar($value), 422);

                continue;
            }

            abort_unless($type === null || $this->accepts($type, $value), 422);
        }
    }

    private function isFillable(ReflectionParameter $parameter): bool
    {
        return $parameter->isDefaultValueAvailable() || $parameter->isOptional();
    }

    /** What PHP takes for a built-in type from a caller without strict types. */
    private function accepts(ReflectionType $type, mixed $value): bool
    {
        if ($value === null) {
            return $type->allowsNull();
        }

        if ($type instanceof ReflectionUnionType) {
            foreach ($type->getTypes() as $member) {
                if ($this->accepts($member, $value)) {
                    return true;
                }
            }

            return false;
        }

        if (! $type instanceof ReflectionNamedType || ! $type->isBuiltin()) {
            return false;
        }

        return match ($type->getName()) {
            'int' => is_bool($value) || (is_numeric($value) && abs((float) $value) < PHP_INT_MAX),
            'float' => is_bool($value) || is_numeric($value),
            'string', 'bool' => is_scalar($value),
            'array', 'iterable' => is_array($value),
            'mixed' => true,
            default => false,
        };
    }
}
