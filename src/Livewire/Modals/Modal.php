<?php

namespace Wirechat\Wirechat\Livewire\Modals;

use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Reflector;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\PanelRegistry;

class Modal extends Component
{
    public ?string $activeComponent;

    /** Only the server may fill this: every entry is mounted as a component. */
    #[Locked]
    public array $components = [];

    public function resetState(): void
    {
        $this->components = [];
        $this->activeComponent = null;
    }

    #[On('openWirechatModal')]
    public function openWirechatModal($component, $arguments = [], $modalAttributes = []): void
    {
        $componentClass = $this->resolveComponentClass($component);

        if (isset($arguments['panel']) && ! $this->isRegisteredPanel($arguments['panel'])) {
            unset($arguments['panel']);
        }

        $id = md5($component.serialize($arguments));

        $arguments = collect($arguments)
            ->merge($this->resolveComponentProps($arguments, new $componentClass))
            ->all();

        $this->components[$id] = [
            'name' => $this->getComponentName($componentClass),
            'arguments' => $arguments,
            'modalAttributes' => array_merge(
                $componentClass::modalAttributes(), // Fetch reusable modal attributes
                $modalAttributes // Allow custom overrides
            ),
        ];

        $this->activeComponent = $id;

        $this->dispatch('activeWirechatModalComponentChanged', id: $id);
    }

    /**
     * The arguments come from the browser, and PanelRegistry::get() would load
     * any provider class named there. Accept a panel id, or the class of a
     * provider the application has registered.
     */
    private function isRegisteredPanel(mixed $panel): bool
    {
        return is_string($panel)
            && (isset(app(PanelRegistry::class)->all()[$panel]) || app()->getProvider($panel) !== null);
    }

    public function resolveComponentProps(array $attributes, Component $component): Collection
    {
        return $this->getPublicPropertyTypes($component)
            ->intersectByKeys($attributes)
            ->map(function ($className, $propName) use ($attributes) {
                $resolved = $this->resolveParameter($attributes, $propName, $className);

                return $resolved;
            });
    }

    protected function resolveParameter($attributes, $parameterName, $parameterClassName)
    {
        $parameterValue = $attributes[$parameterName];

        if ($parameterValue instanceof UrlRoutable) {
            return $parameterValue;
        }

        if (enum_exists($parameterClassName)) {
            /* @phpstan-ignore staticMethod.notFound */
            $enum = $parameterClassName::tryFrom($parameterValue);

            if ($enum !== null) {
                return $enum;
            }
        }

        $instance = app()->make($parameterClassName);

        if (! $model = $instance->resolveRouteBinding($parameterValue)) {
            throw (new ModelNotFoundException)->setModel($instance::class, [$parameterValue]);
        }

        return $model;
    }

    public function getPublicPropertyTypes($component): Collection
    {
        return collect($component->all())
            ->map(function ($value, $name) use ($component) {
                /* @phpstan-ignore argument.type */
                return Reflector::getParameterClassName(new \ReflectionProperty($component, $name));
            })
            ->filter();
    }

    protected function resolveComponentClass(string $component): string
    {
        $componentClass = app('livewire.finder')->resolveClassComponentClassName($component);

        abort_unless(is_subclass_of($componentClass, ModalComponent::class), 403);

        return $componentClass;
    }

    protected function getComponentName(string $class): string
    {
        return app('livewire.finder')->normalizeName($class);
    }

    #[On('destroyWirechatModal')]
    public function destroyWirechatModal($id): void
    {
        unset($this->components[$id]);
    }

    public function render()
    {
        return view('wirechat::livewire.modals.modal');
    }
}
