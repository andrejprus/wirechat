<?php

namespace Wirechat\Wirechat\Tests\Fixtures\Islands;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/** A single component with observable work and no application data. */
final class IslandProbe extends Component
{
    public string $input = 'initial';

    public int $revision = 0;

    // Keep diagnostics local to this request and out of the measured snapshot.
    protected array $trace = [];

    public function mount(): void
    {
        $this->trace[] = 'mount';
    }

    public function hydrate(): void
    {
        $this->trace[] = 'hydrate';
    }

    public function updatedInput(): void
    {
        $this->trace[] = 'updatedInput';
    }

    #[On('probe-refresh')]
    public function advance(int $by = 1): int
    {
        $this->trace[] = 'advance';

        return $this->revision += $by;
    }

    public function save(): void
    {
        $this->validate(['input' => ['required', 'min:3']]);
        $this->dispatch('probe-saved', revision: $this->advance());
    }

    public function restricted(): void
    {
        abort_unless(auth()->check(), 403);
        $this->advance();
    }

    #[Renderless]
    public function acknowledge(): int
    {
        return $this->advance();
    }

    public function refreshIncluded(): void
    {
        $this->advance();
        $this->renderIsland('included', with: ['caption' => 'runtime']);
    }

    #[Computed]
    public function label(): string
    {
        $this->trace[] = 'computed';

        return "{$this->input} #{$this->revision}";
    }

    public function with(): array
    {
        $this->trace[] = 'with';

        return ['shared' => "shared-{$this->revision}"];
    }

    public function render(): View
    {
        $this->trace[] = 'render';

        return view('island-probe::probe', ['parentData' => 'root']);
    }

    public function rendering(): void
    {
        $this->trace[] = 'rendering';
    }

    public function rendered(): void
    {
        $this->trace[] = 'rendered';
    }

    public function dehydrate(): void
    {
        $this->trace[] = 'dehydrate';
    }
}
