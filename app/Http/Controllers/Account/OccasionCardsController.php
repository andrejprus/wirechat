<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Livewire\Account\Concerns\ResolvesAccount;
use App\Services\Account\Occasions;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Glyphs;
use Wirechat\Wirechat\Ui\UiResponse;

/**
 * The reminder card for its Vue screen. The routes run the panel's guards and middleware,
 * compare the viewer and gate the screen before this.
 */
class OccasionCardsController
{
    use ResolvesAccount;

    public function __construct(private readonly Occasions $occasions) {}

    public function index(Request $request): UiResponse
    {
        $panel = $this->panel();
        $items = [];

        foreach ($this->occasions->card($this->account(), $panel, $this->conversation($request)) as $item) {
            $shown = [
                'kind' => $item['kind'],
                'peer' => $item['peer'],
                'today' => $item['today'],
                'avatar' => $item['avatar'],
                'text' => $item['text'],
                'glyph' => ['name' => $item['glyph'], 'path' => Glyphs::path($item['glyph'])],
            ];

            // The card has its button, which opens the chat, on the day itself only.
            if ($item['today']) {
                $shown += ['conversation' => $item['conversation'], 'url' => $item['url'], 'action' => $item['action']];
            }

            $items[] = $shown;
        }

        return UiResponse::make([
            'items' => $items,
            'panel' => $panel->getId(),
            'icons' => [
                'open' => ['name' => 'chat', 'path' => Glyphs::path('chat')],
                'dismiss' => ['name' => 'x', 'path' => Glyphs::path('x')],
            ],
            'strings' => [
                'heading' => __('account::occasions.heading'),
                'dismiss' => __('account::occasions.dismiss'),
                'congratulate' => __('account::occasions.congratulate'),
                'write' => __('account::occasions.write'),
            ],
        ]);
    }

    public function dismiss(Request $request): UiResponse
    {
        $kind = $request->input('kind');
        $peer = $request->input('peer');
        abort_unless(is_string($kind) && is_int($peer), 422);

        $this->occasions->dismiss($this->account(), $kind, $peer);

        return UiResponse::make()->event('wc-occasions-changed');
    }

    /** What this browser should announce now. Each occasion is handed out once. */
    public function claim(Request $request): UiResponse
    {
        $notices = Occasions::announcesInBrowser((string) $request->userAgent())
            ? $this->occasions->browserNotifications($this->account(), $this->panel())
            : [];

        return UiResponse::make(['notices' => $notices]);
    }

    private function panel(): Panel
    {
        return Wirechat::currentPanel() ?? abort(404);
    }

    /**
     * The chat the card sits in, as the address names it; null above the list. It only
     * narrows the account's own card, so a chat of somebody else finds nothing.
     */
    private function conversation(Request $request): ?string
    {
        if (! $request->query->has('conversation')) {
            return null;
        }

        $id = $request->query('conversation');
        abort_unless(
            is_string($id) && strlen($id) <= 36 && (Wirechat::usesUuidForConversations() ? Str::isUuid($id) : ctype_digit($id)),
            422,
        );

        return $id;
    }
}
