<?php

namespace Wirechat\Wirechat\Ui;

use Closure;
use Wirechat\Wirechat\Support\Glyphs;

/**
 * An entry that a host application adds to a menu of a Vue screen: its key, its
 * label, its icon and what choosing it does. The package knows nothing else of it,
 * and what the entry opens has to authorize by itself.
 */
final class ActionEntry
{
    /** @param  array<string, bool|int|string|null>  $arguments */
    private function __construct(
        public readonly string $key,
        private readonly string $label,
        private readonly string $icon,
        private readonly string $component,
        private readonly array $arguments,
        public readonly ?Closure $condition = null,
    ) {}

    /**
     * An entry that opens a window of the modal host. The screen adds what the menu
     * belongs to; for a message that is conversation, token, widget and panel.
     *
     * @param  string  $label  a translation key, translated for each request
     * @param  string  $icon  the name of a glyph
     * @param  string  $component  the window's alias
     * @param  array<string, bool|int|string|null>  $arguments
     */
    public static function modal(string $key, string $label, string $icon, string $component, array $arguments = []): self
    {
        return new self($key, $label, $icon, $component, $arguments);
    }

    /**
     * Offers the entry only where the condition holds. In a message menu it may ask
     * for `$message` and `$mine`; it runs for every message, so it must not query.
     */
    public function when(Closure $condition): self
    {
        return new self($this->key, $this->label, $this->icon, $this->component, $this->arguments, $condition);
    }

    /** @return array{key: string, label: string, icon: array{name: string, path: string}, action: array{type: 'modal', component: string, arguments: object}} */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => (string) __($this->label),
            'icon' => ['name' => $this->icon, 'path' => Glyphs::path($this->icon)],
            'action' => ['type' => 'modal', 'component' => $this->component, 'arguments' => (object) $this->arguments],
        ];
    }
}
