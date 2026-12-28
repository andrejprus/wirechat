<?php

namespace App\Livewire;

use App\Models\User;
use App\Moderation\Reasons;
use App\Moderation\Report;
use App\Services\Reports;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\Access;

/** Reports a message, the other person of a private chat or a group. */
class ReportDialog extends ModalComponent
{
    use HasPanel;
    use ReauthorizesDialog;
    use SendsToasts;
    use WithFileUploads;

    #[Locked]
    public mixed $kind = null;

    #[Locked]
    public mixed $conversation = null;

    /** The encrypted id of the reported message, as the menu carries it. */
    #[Locked]
    public mixed $token = null;

    /** The participant reported from a group's member list. */
    #[Locked]
    public mixed $member = null;

    #[Locked]
    public bool $widget = false;

    public $reason = '';

    public $comment = '';

    public bool $attach = true;

    /** @var mixed an uploaded file */
    public $screenshot = null;

    public function mount(): void
    {
        $this->initializePanel($this->panel);
        $this->authorizeDialog();
    }

    protected function authorizeDialog(): void
    {
        $this->target();
    }

    public function send(Reports $reports): void
    {
        $target = $this->target();
        $this->validate([
            'reason' => ['required', Rule::in(Reasons::available())],
            'comment' => [Rule::requiredIf($this->reason === Reasons::OTHER), 'string', 'max:2000'],
            'attach' => ['boolean'],
            'screenshot' => ['nullable', 'image', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
        ]);

        $reports->submit(auth()->user(), $this->kind, $target, $this->reason, trim((string) $this->comment) ?: null, $this->attach, $this->screenshot);
        $this->reset('comment', 'screenshot');
        $this->notifyDone(__('account::reports.sent'));
        $this->forceClose()->closeWirechatModal();
    }

    public function render(): View
    {
        return view('app::report', ['reasons' => Reasons::grouped('')]);
    }

    /** What is reported, as long as the viewer can still see it. */
    private function target(): User|Group|Message
    {
        $viewer = auth()->user();
        abort_unless($viewer instanceof User && Report::available(), 401);
        abort_unless(in_array($this->kind, Report::TARGETS, true) && is_numeric($this->conversation), 422);

        $conversation = Wirechat::conversationModelClass()::query()->findOrFail((int) $this->conversation);
        abort_unless($viewer->canAccessWirechatPanel($this->panel()) && Access::conversation($viewer, 'viewChat', $conversation), 403);
        abort_if(app(ChatLocks::class)->isClosed($conversation->getKey(), $viewer), 403, __('wirechat::chat_lock.is_locked'));

        if ($this->kind === 'group') {
            abort_unless($conversation->isGroup(), 404);

            return $conversation->group()->firstOrFail();
        }

        if ($this->kind === 'user' && $this->member !== null) {
            // Both must be in the group now: the viewer was checked above.
            abort_unless($conversation->isGroup() && is_numeric($this->member), 404);
            $other = $conversation->participants()->with('participantable')->whereKey((int) $this->member)->first()?->getRelationValue('participantable');
            abort_unless($other instanceof User && ! $other->is($viewer), 404);

            return $other;
        }

        if ($this->kind === 'user') {
            abort_unless($conversation->isPrivate(), 404);
            $other = $conversation->peerParticipant($viewer)?->participantable;
            abort_unless($other instanceof User && ! $other->is($viewer), 404);

            return $other;
        }

        try {
            $id = is_string($this->token) ? Crypt::decrypt($this->token) : null;
        } catch (DecryptException) {
            $id = null;
        }

        abort_unless(is_numeric($id), 404);
        $message = $conversation->messages()->whereKey((int) $id)->firstOrFail();
        abort_if($message->participant?->participantable?->is($viewer) ?? true, 404);

        return $message;
    }
}
