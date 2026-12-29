<?php

namespace Wirechat\Wirechat\Livewire\Modals\Concerns;

use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionProperty;
use Wirechat\Wirechat\Livewire\Chat\Forward;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\PublicLobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Send;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Show;
use Wirechat\Wirechat\Livewire\Chats\Settings\SettingsPage;
use Wirechat\Wirechat\Livewire\Concerns\ChecksPanelArgument;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ResolvesComponentArguments;
use Wirechat\Wirechat\Livewire\New\Group as NewGroup;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\PackageLineage;
use Wirechat\Wirechat\Support\PanelContext;

trait ManagesDialogStack
{
    use ChecksPanelArgument;
    use ResolvesComponentArguments;

    private array $mountedDialogs = [];

    /** A reset and reopen can be bundled before Livewire renders the parent. */
    public function hydrateManagesDialogStack(): void
    {
        $state = $this->all();
        $this->mountedDialogs = $state['drawerComponents'] ?? $state['components'] ?? [];
    }

    /**
     * Pages keep their place in the document: a moved node restarts its fade.
     * The order of the stack stays in the data, which the browser reads.
     */
    protected function panes(array $entries): array
    {
        $rest = array_slice($entries, 1, null, true);
        ksort($rest, SORT_STRING);

        return array_slice($entries, 0, 1, true) + $rest;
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

        $arguments = $this->panelArguments($arguments, $panel);
        if ($arguments === null) {
            return null;
        }

        $class = $this->resolveComponentClass($component);
        // A host subclass of a package dialog inherits its state, so its checks too.
        $package = PackageLineage::component($class);
        if ($package !== null) {
            $arguments = $this->dialogArguments($class, $package, $arguments);
        }

        $owner = $modalAttributes['widgetId'] ?? null;
        abort_if($owner !== null && (! is_string($owner) || blank($owner)), 422, __('wirechat::errors.action_incomplete'));

        // A destroy event names an entry across all hosts. A shared page
        // modal also needs the owner to keep two widgets' drafts separate.
        $id = md5(serialize([$this->getId(), $component, $arguments, $owner]));
        $entry = [
            'name' => $this->getComponentName($class),
            'modalAttributes' => array_merge($class::modalAttributes(), $modalAttributes),
        ];

        if ($package !== null || is_subclass_of($class, SettingsPage::class)) {
            $entry += $this->authorizedDialog($arguments, $this->mountedDialogs[$id] ?? null, $class);
        } else {
            $entry['arguments'] = $this->bindDialogArguments($class, $arguments);
        }

        return [$id, $entry];
    }

    private function bindDialogArguments(string $class, array $arguments): array
    {
        $arguments = array_replace($arguments, $this->resolveComponentProps($arguments, new $class)->all());
        // Host dialogs too, and names or sizes the checks above let through.
        $this->refuseMistypedArguments($class, $arguments);

        return $arguments;
    }

    /**
     * Check panel access before binding any supplied model id. Livewire stubs an
     * existing child by key, without running its mount or hydrate guards.
     * Returning to a retained dialog reuses its already bound arguments.
     *
     * @return array{viewer: string, arguments: array}
     */
    private function authorizedDialog(array $arguments, ?array $mounted, ?string $bindClass = null): array
    {
        $registry = app(PanelRegistry::class);
        abort_if(isset($arguments['panel']) && ! isset($this->withoutUnregisteredPanel($arguments)['panel']), 403);
        $panel = isset($arguments['panel']) ? $registry->get($arguments['panel']) : $registry->getDefault();
        abort_if($panel === null, 403);
        $context = new PanelContext;
        try {
            $guard = $context->activate($panel) ?? abort(401);
            $viewer = $panel->authenticatedViewerKey($guard) ?? abort(401);
            $user = auth($guard)->user() ?? abort(401);
            abort_unless(Access::panel($user, $panel), 403);

            if ($mounted !== null) {
                abort_unless(($mounted['viewer'] ?? null) === $viewer, 403);
                $class = $this->resolveComponentClass($mounted['name']);
                $conversation = $mounted['arguments']['conversation'] ?? null;
                if ($conversation instanceof Conversation) {
                    abort_unless(Access::conversation($user, 'viewChat', $conversation), 403, __('wirechat::errors.resource_forbidden'));
                }
                $class::authorizeDialogAccess($panel, $mounted['arguments']);
            }

            return [
                'viewer' => $viewer,
                'arguments' => $bindClass === null ? $arguments : $this->bindDialogArguments($bindClass, $arguments),
            ];
        } finally {
            $context->restore();
        }
    }

    /**
     * Livewire assigns matching parameters before mount, including #[Locked]
     * properties. Only the package's public dialog inputs may seed that state.
     * Host dialogs keep their own mount parameters and validation. A subclass of
     * a package dialog is held to that dialog's locks, and to its required
     * arguments while it inherits the package's mount().
     *
     * @param  class-string  $class  the dialog to open
     * @param  class-string  $package  the package dialog it is or extends
     */
    private function dialogArguments(string $class, string $package, array $arguments): array
    {
        $allowed = ['panel', 'widget'];
        $required = ! method_exists($class, 'mount')
            || PackageLineage::owns((new ReflectionMethod($class, 'mount'))->getDeclaringClass()->getName());

        if (is_a($package, PublicLobby::class, true)) {
            $allowed[] = 'publicGroup';
            $group = $arguments['publicGroup'] ?? null;
            abort_if($required && ! (is_int($group) || (is_string($group) && filled($group))), 422, __('wirechat::errors.action_incomplete'));
        } elseif (is_a($package, Lobby::class, true)) {
            $allowed[] = 'token';
            abort_if($required && ! (is_string($arguments['token'] ?? null) && filled($arguments['token'])), 422, __('wirechat::errors.action_incomplete'));
        } elseif (property_exists($package, 'conversation')) {
            $allowed[] = 'conversation';
            abort_if($required && blank($arguments['conversation'] ?? null), 422, __('wirechat::errors.action_incomplete'));
        }
        if (is_a($package, Show::class, true) || is_a($package, Send::class, true)) {
            $allowed[] = 'invite';
            abort_if($required && blank($arguments['invite'] ?? null), 422, __('wirechat::errors.action_incomplete'));
        }

        // The list to start from; the dialog looks it up among the viewer's own.
        if (is_a($package, NewGroup::class, true)) {
            $allowed[] = 'contactList';
        }

        if (is_a($package, Forward::class, true)) {
            $allowed[] = 'messages';
            abort_if($required && ! (is_array($arguments['messages'] ?? null) && $arguments['messages'] !== []), 422, __('wirechat::errors.action_incomplete'));
        }

        foreach ($arguments as $key => $value) {
            // Livewire assigns `per-page` to $perPage, so the lock must cover both names.
            $name = is_string($key) && str_contains($key, '-') ? Str::camel($key) : $key;

            if (! is_string($name) || ! property_exists($class, $name)) {
                continue;
            }

            // The checked arguments are taken under their own spelling only.
            if ($name !== $key && in_array($name, $allowed, true)) {
                unset($arguments[$key]);

                continue;
            }

            $property = new ReflectionProperty($class, $name);
            if (! in_array($name, $allowed, true) && property_exists($package, $name)
                && (new ReflectionProperty($package, $name))->getAttributes(Locked::class)) {
                unset($arguments[$key]);

                continue;
            }

            // Scalar form fields are assigned before their own validation runs.
            $type = $property->getType();
            if ($type instanceof ReflectionNamedType && $type->isBuiltin() && ! ($value === null && $type->allowsNull())) {
                $valid = match ($type->getName()) {
                    'bool', 'string' => is_scalar($value),
                    'int', 'float' => is_numeric($value),
                    'array' => is_array($value),
                    default => true,
                };
                abort_unless($valid, 422, __('wirechat::errors.action_incomplete'));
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

        if (isset($entries[$previous]['viewer'])) {
            $this->authorizedDialog($entries[$previous]['arguments'], $entries[$previous]);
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
            $previous = array_key_last(array_filter($entries, fn ($entry) => ! isset($entry['retained'])));
            if (! is_string($previous)) {
                $this->resetState();

                return;
            }
            if (isset($entries[$previous]['viewer'])) {
                $this->authorizedDialog($entries[$previous]['arguments'], $entries[$previous]);
            }
            $active = $previous;
        }
    }
}
