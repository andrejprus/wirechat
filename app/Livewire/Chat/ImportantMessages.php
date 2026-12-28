<?php

namespace Wirechat\Wirechat\Livewire\Chat;

use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\Widget;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\DateFormats;
use Wirechat\Wirechat\Services\ImportantMessages as Marks;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\ViewerTime;

/** The messages of a chat the signed-in user marked as important. */
class ImportantMessages extends ModalComponent
{
    use HasPanel;
    use ReauthorizesDialog;
    use Widget;

    private const int PAGE = 30;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public int $limit = self::PAGE;

    /** Back discards the window, so that it is opened again with a fresh list. */
    #[\Override]
    public static function modalAttributes(): array
    {
        return ['settingsWindow' => true, 'destroyOnClose' => true] + parent::modalAttributes();
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless($panel->hasImportantMessages(), 404);
    }

    public function placeholder()
    {
        return <<<'HTML'
        <div>
            <x-wirechat::skeleton shape="panel" :count="6" />
        </div>
        HTML;
    }

    public function mount()
    {
        $this->initializePanel($this->panel);

        abort_if(empty($this->conversation), 404);
        abort_unless(auth()->check(), 401);
        $this->authorizeDialog();
    }

    public function loadMore(): void
    {
        $this->limit += self::PAGE;
    }

    public function render()
    {
        $participant = $this->conversation->participant(auth()->user());
        $messages = $participant === null ? collect()
            : app(Marks::class)->messages($this->conversation, $participant, $this->limit + 1);
        $hidden = $this->conversation->hidesAttachmentsFrom(auth()->user(), $this->panel());

        return view('wirechat::livewire.chat.important-messages', [
            'items' => $messages->take($this->limit)->map(fn (Message $message): array => [
                'id' => $message->getKey(),
                'sender' => $message->belongsToAuth()
                    ? __('wirechat::chat.labels.you')
                    : $message->sendable->wirechat_name ?? __('wirechat::chat.labels.user'),
                'text' => filled($message->body) ? $message->body : Attachment::previewLabel($message->attachment, $hidden),
                'sentAt' => $message->created_at?->toIso8601String(),
                'date' => $message->created_at === null ? null : app(DateFormats::class)->current()->dateTime($message->created_at->toImmutable()->setTimezone(ViewerTime::zone()), 'll LT'),
            ])->all(),
            'hasMore' => $messages->count() > $this->limit,
        ]);
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        abort_unless($this->panel()->hasImportantMessages(), 404);
        abort_unless(Access::conversation(auth()->user(), 'viewChat', $this->conversation), 403, __('wirechat::errors.resource_forbidden'));
        abort_if(app(ChatLocks::class)->isClosed($this->conversation->getKey(), auth()->user()), 403, __('wirechat::chat_lock.is_locked'));
    }
}
