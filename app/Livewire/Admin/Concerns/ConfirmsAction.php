<?php

namespace App\Livewire\Admin\Concerns;

use App\Models\User;
use App\Moderation\Reasons;
use Illuminate\Validation\Rule;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;

/**
 * Reason, comment and password of a dangerous action, asked for by the
 * app::admin.confirm partial.
 */
trait ConfirmsAction
{
    use ConfirmsPassword;

    #[FlatInput]
    public string $confirmReason = '';

    #[FlatInput]
    public string $confirmComment = '';

    #[FlatInput]
    public string $confirmSecret = '';

    /** The password never goes back to the browser. */
    public function dehydrateConfirmsAction(): void
    {
        $this->confirmSecret = '';
    }

    /**
     * @param  array<string, mixed>  $rules  the fields of the action itself
     * @return array{reason: string, comment: ?string}
     */
    private function confirmed(User $administrator, string $action, array $rules = []): array
    {
        $this->validate($rules + [
            'confirmReason' => ['required', Rule::in(Reasons::available())],
            'confirmComment' => [Rule::requiredIf(Reasons::commentRequired($this->confirmReason)), 'string', 'max:2000'],
            'confirmSecret' => ['required', 'string'],
        ]);
        $this->confirmPassword($administrator, $this->confirmSecret, 'confirmSecret', $action);

        return ['reason' => $this->confirmReason, 'comment' => trim($this->confirmComment) ?: null];
    }

    private function resetConfirmation(): void
    {
        $this->reset('confirmReason', 'confirmComment', 'confirmSecret');
        $this->resetValidation();
    }
}
