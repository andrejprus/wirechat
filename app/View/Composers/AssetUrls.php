<?php

namespace Wirechat\Wirechat\View\Composers;

use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Ui\Screens;

/**
 * livewire.scripts, components.appearance-script and components.message-alerts.
 */
class AssetUrls extends Composer
{
    #[\Override]
    public function compose(View $view): void
    {
        parent::compose($view);

        // Only where the runtime is printed: the appearance script also serves error pages,
        // which must not ask who is signed in.
        if ($view->name() === 'wirechat::livewire.scripts') {
            $view->with($this->runtime());
        } elseif ($view->name() === 'wirechat::components.message-alerts') {
            $view->with('clockUrl', $this->versioned('alert-clock.js'));
        }
    }

    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        return [
            'appearanceUrl' => $this->versioned('appearance.js'),
        ];
    }

    /**
     * The one runtime of the page, and the mark that says which. wire:navigate loads a page
     * anew when the query of a tracked address changes, so a visit between pages of the two
     * runtimes starts with a clean head.
     *
     * @return array{runtimeUrl: string, markUrl: string|null}
     */
    private function runtime(): array
    {
        $screens = app(Screens::class);
        $vue = $screens->runtime();

        return [
            'runtimeUrl' => $this->versioned($vue ? 'wirechat-ui.min.js' : 'wirechat.min.js'),
            // Only when published: a script that fails to load stops a visit.
            'markUrl' => is_file(public_path('vendor/wirechat/ui-mark.js'))
                ? $this->versioned('ui-mark.js').'&ui='.($vue ? $screens->published() : 0)
                : null,
        ];
    }

    /** The publish time in the address, so a cache cannot serve the script of the last release. */
    private function versioned(string $file): string
    {
        $path = 'vendor/wirechat/'.$file;

        return asset($path).(is_file(public_path($path)) ? '?v='.filemtime(public_path($path)) : '');
    }
}
