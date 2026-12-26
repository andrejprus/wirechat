<?php

namespace Wirechat\Wirechat\Support;

use Livewire\Drawer\Utils;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Listens to every Livewire property update, for the package's components and
 * their subclasses. A browser can send a key below a property that holds text,
 * a number, a flag, nothing or an upload. Livewire cannot write there and would
 * end in a server error.
 */
class RefusesUnreachableKeys
{
    public function __invoke(object $component, string $path): void
    {
        $segments = explode('.', $path);
        $name = array_shift($segments);

        if ($segments === [] || ! $this->isPackageComponent($component)
            || ! array_key_exists($name, Utils::getPublicPropertiesDefinedOnSubclass($component))
            // Livewire starts from an empty array for a property that was never set.
            || Utils::propertyIsTypedAndUninitialized($component, $name)) {
            return;
        }

        $target = $component->{$name};

        foreach ($segments as $segment) {
            abort_if($target === null || is_scalar($target) || $target instanceof TemporaryUploadedFile, 422);

            // Objects are left to their synthesizers, and Livewire builds missing levels.
            if (! is_array($target) || ! isset($target[$segment])) {
                return;
            }

            $target = $target[$segment];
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
