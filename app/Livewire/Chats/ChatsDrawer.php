<?php

namespace Wirechat\Wirechat\Livewire\Chats;

use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Reflector;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Concerns\ChecksPanelArgument;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;

class ChatsDrawer extends Component
{
    use ChecksPanelArgument;

    public ?string $activeDrawerComponent = null;

    /** Only the server may fill this: every entry is mounted as a component. */
    #[Locked]
    public array $drawerComponents = [];

    public function resetState(): void
    {
        $this->drawerComponents = [];
        $this->activeDrawerComponent = null;
    }

    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'dispatchCloseEvent' => true,
            'destroyOnClose' => true,
        ];
    }

    #[On('openChatListDrawer')]
    public function openChatListDrawer($component, $arguments = [], $modalAttributes = []): void
    {
        $componentClass = $this->resolveComponentClass($component);
        $arguments = $this->withoutUnregisteredPanel($arguments);
        $id = md5($component.serialize($arguments));

        $arguments = collect($arguments)
            ->merge($this->resolveComponentProps($arguments, new $componentClass))
            ->all();

        $this->drawerComponents[$id] = [
            'name' => $this->getComponentName($componentClass),
            'attributes' => $arguments,
            'arguments' => $arguments,
            'modalAttributes' => array_merge(
                $componentClass::modalAttributes(),
                $modalAttributes
            ),
        ];

        $this->activeDrawerComponent = $id;

        $this->dispatch('activeChatListDrawerComponentChanged', id: $id);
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

    public function resolveComponentProps(array $attributes, Component $component): Collection
    {
        return $this->getPublicPropertyTypes($component)
            ->intersectByKeys($attributes)
            ->map(function ($className, $propName) use ($attributes) {
                return $this->resolveParameter($attributes, $propName, $className);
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

    #[On('destroyChatListDrawer')]
    public function destroyChatListDrawer($id): void
    {
        unset($this->drawerComponents[$id]);
    }

    public function render()
    {
        return view('wirechat::livewire.chats.drawer');
    }
}
