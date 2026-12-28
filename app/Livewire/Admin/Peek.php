<?php

namespace App\Livewire\Admin;

use App\Admin\AdminAddresses;
use App\Admin\Refs;
use App\Models\User;
use App\Moderation\Reasons;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** A record shown at the side of a list, without leaving it. The record component checks the right. */
class Peek extends Component
{
    #[Locked]
    public string $kind = '';

    #[Locked]
    public string $record = '';

    public function boot(): void
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStaff() && AdminAddresses::allows($user, request()->ip()), 403);
    }

    #[On('admin-peek')]
    public function open(mixed $kind, mixed $record): void
    {
        abort_unless(is_string($kind) && isset(Refs::KINDS[$kind]) && (is_string($record) || is_int($record)), 422);
        $record = (string) $record;
        abort_unless($kind === 'reason' ? Reasons::has($record) : ctype_digit($record), 404);
        $this->kind = $kind;
        $this->record = $record;
    }

    public function close(): void
    {
        $this->reset('kind', 'record');
    }

    public function render(): View
    {
        $url = null;

        // A record's own page, for who may follow it; accounts and the like open their card.
        if ($this->kind !== '') {
            $url = Refs::url($this->kind, $this->record);
        }

        return view('app::admin.peek', ['url' => $url]);
    }
}
