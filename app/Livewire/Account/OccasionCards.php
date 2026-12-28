<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Models\User;
use App\Services\Account\Occasions;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;

/** The reminder card above the chat list, and above the chat it is about. */
class OccasionCards extends Component
{
    use HasPanel;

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
        // The Android app notifies from its own feed.
        if (str_contains((string) request()->userAgent(), '; wv)')) {
            return [];
        }

        $account = $this->account();
        $occasions = app(Occasions::class);
        $settings = Wirechat::settings($account);

        return array_map(function (array $item) use ($account, $occasions, $settings): array {
            $notice = $occasions->notice($account, $item, $settings);

            return [
                'entry' => 'occasion-'.$item['kind'].'-'.$item['peer']->getKey().'-'.$item['year'],
                'conversation' => $item['conversation'],
                'url' => $this->panel()->chatUrl($item['conversation']),
                'panel' => $this->panel()->getId(),
                'title' => $notice['title'],
                'body' => $notice['body'],
                'icon' => $notice['avatar'],
                'content' => $notice['content'],
                'sound' => $settings->sound_enabled,
            ];
        }, $occasions->claim($account));
    }

    public function render(): View
    {
        $account = $this->account();
        $occasions = app(Occasions::class);
        $items = [];

        foreach ($occasions->for($account, $this->conversation) as $item) {
            $items[] = [
                'kind' => $item['kind'],
                'peer' => (int) $item['peer']->getKey(),
                'today' => $item['today'],
                'conversation' => $item['conversation'],
                'url' => $this->panel()->chatUrl($item['conversation']),
                'avatar' => $item['peer']->wirechat_avatar_url,
                'text' => $occasions->sentence($item),
                'action' => $item['kind'] === Occasions::BIRTHDAY ? 'congratulate' : 'write',
                'glyph' => $item['kind'] === Occasions::BIRTHDAY ? 'cake' : 'heart',
            ];
        }

        return view('app::occasion-cards', ['items' => $items, 'announces' => $this->conversation === null]);
    }

    private function account(): User
    {
        $account = auth()->user();
        abort_unless($account instanceof User, 401);

        return $account;
    }
}
