<?php

namespace App\Livewire\Admin\Concerns;

use App\Admin\Avatars;
use App\Models\User;
use App\Moderation\Reasons;
use App\Services\Admin\AccountRemoval;
use Illuminate\Support\Number;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;

/** Deactivating, anonymising or deleting the account of the open card. */
trait RemovesAccount
{
    use ConfirmsAction;
    use SendsToasts;

    #[Locked]
    public ?int $removingId = null;

    #[FlatInput]
    public string $variant = 'deactivate';

    #[FlatInput]
    public string $transferTo = '';

    #[FlatInput]
    public bool $deleteMessages = false;

    #[FlatInput]
    public bool $deleteFiles = false;

    #[FlatInput]
    public bool $notifyOwner = true;

    #[FlatInput]
    public string $confirmEmail = '';

    public function startRemoval(mixed $id): void
    {
        $this->administrator('users.remove');
        $this->removingId = (int) User::query()->findOrFail($this->recordId($id))->getKey();
        $this->resetRemoval();
    }

    public function cancelRemoval(): void
    {
        $this->administrator();
        $this->removingId = null;
        $this->resetRemoval();
    }

    public function removeAccount(AccountRemoval $removal): void
    {
        $administrator = $this->administrator('users.remove');
        $user = User::query()->findOrFail($this->removingId);
        abort_if($user->is($administrator) || $user->isStaff(), 403);

        $confirmed = $this->confirmed($administrator, 'account_'.(in_array($this->variant, AccountRemoval::VARIANTS, true) ? $this->variant : 'deactivate'), [
            'variant' => ['required', Rule::in(AccountRemoval::VARIANTS)],
            'transferTo' => ['nullable', 'email', 'max:255'],
            'confirmEmail' => ['required', 'string', 'max:255'],
        ]);

        if (mb_strtolower(trim($this->confirmEmail)) !== mb_strtolower($user->email)) {
            throw ValidationException::withMessages(['confirmEmail' => __('account::removal.wrong_email')]);
        }

        $heir = trim($this->transferTo) === '' ? null : User::query()->whereRaw('lower(email) = ?', [mb_strtolower(trim($this->transferTo))])->first();

        if (trim($this->transferTo) !== '' && ($heir === null || $heir->is($user))) {
            throw ValidationException::withMessages(['transferTo' => __('account::removal.no_such_heir')]);
        }

        $removal->start($administrator, $user, $this->variant, $confirmed['reason'], $confirmed['comment'], [
            'transfer_to' => $heir?->getKey(),
            'delete_messages' => $this->deleteMessages,
            'delete_files' => $this->deleteFiles,
        ], $this->notifyOwner);

        $this->removingId = null;
        $this->cardId = null;
        $this->resetRemoval();
        $this->notifyDone(__('account::usercard.done'));
    }

    private function resetRemoval(): void
    {
        $this->reset('variant', 'transferTo', 'deleteMessages', 'deleteFiles', 'notifyOwner', 'confirmEmail');
        $this->resetConfirmation();
    }

    private function removalView(User $user, AccountRemoval $removal): View
    {
        $numbers = $removal->preview($user);

        return view('app::admin.remove-user', [
            'name' => $user->name,
            'avatar' => Avatars::user($user),
            'email' => $user->email,
            'variants' => AccountRemoval::VARIANTS,
            'full' => $this->variant === 'delete',
            'keepsData' => $this->variant === 'deactivate',
            'numbers' => [
                __('account::admin.statistics.conversations') => $numbers['chats'],
                __('account::admin.nav.groups') => $numbers['groups'],
                __('account::removal.owned_groups') => $numbers['owned'],
                __('account::admin.statistics.messages') => $numbers['messages'],
                __('account::admin.statistics.attachments') => $numbers['files'].' · '.Number::fileSize($numbers['bytes'], 1),
            ],
            'reasons' => Reasons::grouped(''),
        ]);
    }
}
