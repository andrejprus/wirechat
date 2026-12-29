<?php

namespace App\Livewire\Admin\Concerns;

use App\Admin\Avatars;
use App\Admin\Icons;
use App\Admin\Person;
use App\Models\User;
use App\Moderation\Reasons;
use App\Moderation\RemovalVariant;
use App\Services\Admin\AccountRemoval;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/** Deactivating, anonymising or deleting the account of the open card. */
trait RemovesAccount
{
    use ConfirmsAction;
    use NotifiesAdmin;

    #[Locked]
    public ?int $removingId = null;

    #[FlatInput]
    public string $variant = RemovalVariant::Deactivate->value;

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
        abort_if(Gate::forUser($administrator)->denies('remove', $user), 403);

        $confirmed = $this->confirmed($administrator, 'account_'.(RemovalVariant::tryFrom($this->variant) ?? RemovalVariant::Deactivate)->value, [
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
        $this->notifyRecorded('account_'.$this->variant);
        $this->resetRemoval();
    }

    private function resetRemoval(): void
    {
        $this->reset('variant', 'transferTo', 'deleteMessages', 'deleteFiles', 'notifyOwner', 'confirmEmail');
        $this->resetConfirmation();
    }

    private function removalView(User $user, AccountRemoval $removal): View
    {
        $numbers = $removal->preview($user);
        $variant = RemovalVariant::tryFrom($this->variant);

        return view('app::admin.remove-user', [
            'name' => Person::name($user),
            'avatar' => Avatars::user($user),
            'variants' => AccountRemoval::VARIANTS,
            'full' => $variant?->removesEverything() === true,
            'keepsData' => $variant === RemovalVariant::Deactivate,
            'factGlyphs' => Icons::labelled([
                'email' => __('account::records.fields.email'),
                'conversations' => __('account::admin.statistics.conversations'),
                'groups' => __('account::admin.nav.groups'),
                'owned' => __('account::removal.owned_groups'),
                'messages' => __('account::admin.statistics.messages'),
                'attachments' => __('account::admin.statistics.attachments'),
            ]),
            'numbers' => [
                __('account::records.fields.email') => $user->email,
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
