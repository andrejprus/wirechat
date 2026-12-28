<?php

namespace Wirechat\Wirechat\Support;

use ReflectionClass;

/** What a component class takes from the package, directly or through a host's subclass. */
final class PackageLineage
{
    private const LIVEWIRE = 'Wirechat\\Wirechat\\Livewire\\';

    /**
     * The nearest package component a class is or extends. The abstract bases,
     * which every host dialog extends, do not count.
     *
     * @param  class-string  $class
     * @return class-string|null
     */
    public static function component(string $class): ?string
    {
        foreach ([$class, ...array_values(class_parents($class))] as $candidate) {
            if (self::owns($candidate) && ! (new ReflectionClass($candidate))->isAbstract()) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Whether the class runs any package Livewire code: a parent or a trait.
     *
     * @param  class-string  $class
     */
    public static function uses(string $class): bool
    {
        foreach ([$class, ...array_values(class_parents($class)), ...array_values(class_uses_recursive($class))] as $candidate) {
            if (self::owns($candidate)) {
                return true;
            }
        }

        return false;
    }

    public static function owns(string $class): bool
    {
        return str_starts_with($class, self::LIVEWIRE);
    }
}
