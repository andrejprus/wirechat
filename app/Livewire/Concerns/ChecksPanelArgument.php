<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Livewire\Attributes\Locked;
use ReflectionClass;
use ReflectionProperty;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Send;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Show;
use Wirechat\Wirechat\PanelProvider;
use Wirechat\Wirechat\PanelRegistry;

/**
 * For the modal and the drawers, which take their arguments from the browser.
 */
trait ChecksPanelArgument
{
    use ResolvesComponentArguments;

    /**
     * PanelRegistry::get() would load any provider class named here, so only a
     * panel id, or the class of a provider the application has registered, stays.
     */
    protected function withoutUnregisteredPanel(array $arguments): array
    {
        $panel = $arguments['panel'] ?? null;

        if ($panel !== null && ! (is_string($panel)
            && (isset(app(PanelRegistry::class)->all()[$panel]) || app()->getProvider($panel) instanceof PanelProvider))) {
            unset($arguments['panel']);
        }

        return $arguments;
    }

    protected function resolveComponentClass(string $component): string
    {
        $class = app('livewire.finder')->resolveClassComponentClassName($component);
        abort_unless(is_subclass_of($class, ModalComponent::class) && (new ReflectionClass($class))->isInstantiable(), 403);

        return $class;
    }

    protected function getComponentName(string $class): string
    {
        return app('livewire.finder')->normalizeName($class);
    }

    /**
     * A bound drawer ignores another panel's broadcast. Standalone hosts
     * continue to accept any registered panel, including provider names.
     *
     * @return array{string, array}|null
     */
    protected function dialogEntry($component, $arguments, $modalAttributes, ?string $panel = null): ?array
    {
        abort_unless(is_string($component) && is_array($arguments) && is_array($modalAttributes), 422, __('wirechat::errors.action_incomplete'));

        $arguments = $this->withoutUnregisteredPanel($arguments);
        if ($panel !== null) {
            $registry = app(PanelRegistry::class);
            if (isset($arguments['panel']) && $registry->get($arguments['panel'])?->getId() !== $registry->get($panel)?->getId()) {
                return null;
            }

            $arguments['panel'] ??= $panel;
        }

        $class = $this->resolveComponentClass($component);
        $arguments = $this->dialogArguments($class, $arguments);
        $id = md5($component.serialize($arguments));
        $arguments = array_replace($arguments, $this->resolveComponentProps($arguments, new $class)->all());

        return [$id, [
            'name' => $this->getComponentName($class),
            'arguments' => $arguments,
            'modalAttributes' => array_merge($class::modalAttributes(), $modalAttributes),
        ]];
    }

    /**
     * Livewire assigns matching parameters before mount, including #[Locked]
     * properties. Only the package's public dialog inputs may seed that state.
     * Host dialogs keep their own mount parameters and validation.
     */
    private function dialogArguments(string $class, array $arguments): array
    {
        if (! str_starts_with($class, 'Wirechat\\Wirechat\\Livewire\\')) {
            return $arguments;
        }

        $allowed = ['panel', 'widget'];
        if ($class === Lobby::class) {
            $allowed[] = 'token';
            abort_unless(is_string($arguments['token'] ?? null) && filled($arguments['token']), 422, __('wirechat::errors.action_incomplete'));
        } elseif (property_exists($class, 'conversation')) {
            $allowed[] = 'conversation';
            abort_unless(filled($arguments['conversation'] ?? null), 422, __('wirechat::errors.action_incomplete'));
        }
        if (in_array($class, [Show::class, Send::class], true)) {
            $allowed[] = 'invite';
            abort_unless(filled($arguments['invite'] ?? null), 422, __('wirechat::errors.action_incomplete'));
        }

        foreach ($arguments as $name => $value) {
            if (in_array($name, $allowed, true) || ! property_exists($class, $name)) {
                continue;
            }

            if ((new ReflectionProperty($class, $name))->getAttributes(Locked::class)) {
                unset($arguments[$name]);
            }
        }

        return $arguments;
    }

    /**
     * The browser may only return from the current entry to an existing one.
     * Keep closed children mounted when destroyOnClose is disabled, without
     * offering them as back targets until explicitly opened again.
     */
    protected function restoreDialog(array &$entries, ?string &$active, $id, $previous, $destroySkipped): void
    {
        if ($active !== $id || ! is_string($id) || ! isset($entries[$id])) {
            return;
        }

        if ($previous === null) {
            $this->resetState();

            return;
        }

        if (! is_string($previous) || $previous === $id || ! isset($entries[$previous]) || isset($entries[$previous]['retained'])) {
            return;
        }

        foreach (array_reverse($entries, true) as $key => $entry) {
            if ($key === $previous) {
                break;
            }
            if (isset($entry['retained'])) {
                continue;
            }

            $destroy = $key === $id ? ($entry['modalAttributes']['destroyOnClose'] ?? true) : $destroySkipped;
            if ($destroy === true) {
                unset($entries[$key]);
            } else {
                $entries[$key]['retained'] = true;
            }
        }

        $active = $previous;
    }

    protected function forgetDialog(array &$entries, ?string &$active, $id): void
    {
        if (! is_string($id) || ! isset($entries[$id])) {
            return;
        }

        unset($entries[$id]);
        if ($active === $id) {
            $active = array_key_last(array_filter($entries, fn ($entry) => ! isset($entry['retained'])));
            if ($active === null) {
                $this->resetState();
            }
        }
    }
}
