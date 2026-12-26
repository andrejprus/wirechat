<?php

namespace Wirechat\Wirechat\Tests\Fixtures\History;

use Livewire\Attributes\Locked;
use Livewire\Livewire;
use LogicException;
use Wirechat\Wirechat\Livewire\Chat\Chat;

/**
 * Synthetic, immutable history only. The package never registers this component.
 * Both paths use the real Chat methods, visibility scopes, state and Blade rows.
 */
final class StudyChat extends Chat
{
    #[Locked]
    public int $historyLimit = 50;

    #[Locked]
    public bool $pagePatch = false;

    private ?string $direction = null;

    public static function registerExperiment(string $variant): void
    {
        if (! preg_match('/^(10|20|30)-(60|90|150)-(full|patch)$/D', $variant, $match)
            || 2 * (int) $match[1] + 1 > (int) $match[2]) {
            throw new LogicException('Unsupported history experiment.');
        }
        config(['history-study' => [(int) $match[1], (int) $match[2], $match[3] === 'patch']]);
        Livewire::component('wirechat.chat', self::class);
    }

    #[\Override]
    public function mount($conversation = null)
    {
        if ($settings = config('history-study')) {
            [$this->chunk, $this->historyLimit, $this->pagePatch] = $settings;
        }
        parent::mount($conversation);
    }

    #[\Override]
    protected function windowLimit(): int
    {
        return max(parent::windowLimit(), min(150, $this->historyLimit));
    }

    #[\Override]
    public function loadOlder(): void
    {
        parent::loadOlder();
        $this->direction = 'loadOlder';
    }

    #[\Override]
    public function loadNewer(): void
    {
        parent::loadNewer();
        $this->direction = 'loadNewer';
    }

    #[\Override]
    public function render()
    {
        $full = parent::render();
        if (! $this->pagePatch || $this->direction === null || ! $this->requestIsSingleCall($this->direction, ['body'])) {
            return $full;
        }

        // Include two rows at both seams. The outer neighbor provides context
        // for the sender run and the adjacent bubble, then the client discards it.
        $flat = $this->loadedMessages->collapse();
        if ($flat->count() <= $this->chunk + 4) {
            return $full;
        }
        $front = $this->direction === 'loadOlder' ? $this->chunk + 2 : 2;
        $back = $this->chunk + 4 - $front;
        $keys = $flat->take($front)->concat($flat->take(-$back))->pluck('id')->flip();
        $batch = $this->loadedMessages->map(static fn ($day) => $day
            ->filter(static fn ($row) => $keys->has($row->getKey()))->values())
            ->reject(static fn ($day) => $day->isEmpty());

        return view()->file(__DIR__.'/batch.blade.php', ['batch' => $batch]);
    }
}
