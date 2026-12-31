<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Livewire\Account\Concerns\ResolvesAccount;
use App\Services\Account\Occasions;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;

/** The reminder card above the chat list, and above the chat it is about. */
class OccasionCards extends Component
{
    use HasPanel;
    use ResolvesAccount;

    /** The chat the card sits in; null above the list. */
    #[Locked]
    public int|string|null $conversation = null;

    #[Locked]
    public bool $widget = false;

    public function isWidget(): bool
    {
        return $this->widget;
    }

    public function dismiss(mixed $kind, mixed $peer): void
    {
        abort_unless(is_string($kind) && is_int($peer), 422);

        app(Occasions::class)->dismiss($this->account(), $kind, $peer);
        $this->dispatch('wc-occasions-changed');
    }

    /**
     * What this browser should announce now. Each occasion is handed out once.
     *
     * @return list<array<string, mixed>>
     */
    #[Renderless]
    public function claimNotifications(): array
    {
        if (! Occasions::announcesInBrowser((string) request()->userAgent())) {
            return [];
        }

        return app(Occasions::class)->browserNotifications($this->account(), $this->panel());
    }

    public function render(): View
    {
        return view('app::occasion-cards', [
            'items' => app(Occasions::class)->card($this->account(), $this->panel(), $this->conversation),
            'announces' => $this->conversation === null,
        ]);
    }
}
