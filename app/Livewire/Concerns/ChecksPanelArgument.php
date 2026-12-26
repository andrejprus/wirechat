<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Support\Str;
use Livewire\Drawer\Utils;
use Wirechat\Wirechat\PanelProvider;
use Wirechat\Wirechat\PanelRegistry;

/**
 * For the modal and the drawers, which take their arguments from the browser.
 */
trait ChecksPanelArgument
{
    /**
     * PanelRegistry::get() would load any provider class named here, so only a
     * panel id, or the class of a provider the application has registered, stays.
     */
    protected function withoutUnregisteredPanel(array $arguments): array
    {
        // Livewire assigns `-panel` to $panel too, past the check of `panel`.
        foreach (array_keys($arguments) as $key) {
            if ($key !== 'panel' && Str::camel((string) $key) === 'panel') {
                unset($arguments[$key]);
            }
        }

        $panel = $arguments['panel'] ?? null;

        if ($panel !== null && ! (is_string($panel)
            && (isset(app(PanelRegistry::class)->all()[$panel]) || app()->getProvider($panel) instanceof PanelProvider))) {
            unset($arguments['panel']);
        }

        return $arguments;
    }

    /**
     * Livewire assigns the arguments to the public properties while the shell
     * renders, where a wrong type ends in a server error. The same assignment is
     * tried here first, so PHP converts, and refuses, exactly what it would there.
     *
     * @param  class-string  $componentClass
     * @param  array<int|string, mixed>  $arguments  with the models already looked up
     */
    protected function refuseMistypedArguments(string $componentClass, array $arguments): void
    {
        $component = new $componentClass;
        $properties = Utils::getPublicPropertiesDefinedOnSubclass($component);

        foreach ($arguments as $name => $value) {
            $name = str_contains((string) $name, '-') ? Str::camel((string) $name) : (string) $name;

            if (! array_key_exists($name, $properties)) {
                continue;
            }

            try {
                $component->{$name} = $value;
            } catch (\TypeError) {
                abort(422);
            }
        }
    }

    protected function panelArguments(array $arguments, ?string $panel): ?array
    {
        $arguments = $this->withoutUnregisteredPanel($arguments);
        if ($panel !== null) {
            $registry = app(PanelRegistry::class);
            if (isset($arguments['panel']) && $registry->get($arguments['panel'])?->getId() !== $registry->get($panel)?->getId()) {
                return null;
            }

            $arguments['panel'] ??= $panel;
        }

        return $arguments;
    }
}
