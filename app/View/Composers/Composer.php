<?php

namespace Wirechat\Wirechat\View\Composers;

use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;
use LogicException;

/**
 * Prepares the variables of one package view. A composer is bound to the view's
 * name, so it also serves a copy of the view that an application has published.
 */
abstract class Composer
{
    public function compose(View $view): void
    {
        $view->with($this->data($view->getData(), $view->getFactory()->shared('__livewire')));
    }

    /** A prop of an anonymous component, which a tag may have passed in either spelling. */
    protected function prop(array $data, string $name): mixed
    {
        return $data[$name] ?? $data[Str::kebab($name)] ?? null;
    }

    /** A published view can show state that would otherwise change only inside a fragment. */
    protected static function shippedViews(string ...$views): bool
    {
        $finder = view()->getFinder();
        $directory = __DIR__.'/../../../resources/views/';
        foreach ($views as $name) {
            $shipped = realpath($directory.str_replace('.', '/', $name).'.blade.php');
            if ($shipped === false || realpath($finder->find('wirechat::'.$name)) !== $shipped) {
                return false;
            }
        }

        return true;
    }

    /**
     * The rendering component, which must be of the class the view belongs to.
     *
     * @template TComponent of Component
     *
     * @param  class-string<TComponent>  $class
     * @return TComponent
     */
    protected function renderedBy(?Component $component, string $class): Component
    {
        if (! $component instanceof $class) {
            throw new LogicException(sprintf('%s prepares views of %s only.', static::class, $class));
        }

        return $component;
    }

    /**
     * @param  array<string, mixed>  $data  the variables the view receives
     * @param  Component|null  $component  the Livewire component that is rendering
     * @return array<string, mixed>
     */
    abstract protected function data(array $data, ?Component $component): array;
}
