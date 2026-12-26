<?php

namespace App\Livewire\Account;

use App\Models\User;
use App\Services\Account\ProfilePhoto;
use App\Services\Account\UpdateProfile;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;
use Wirechat\Wirechat\Livewire\Chats\Settings\SettingsPage;

class Profile extends SettingsPage
{
    // Let validation handle malformed Livewire input before it reaches the model.
    public mixed $name = '';

    #[Locked]
    public string $owner;

    #[Locked]
    public string $version;

    #[\Override]
    public function mount(): void
    {
        parent::mount();

        $user = $this->account()->refresh();
        $this->owner = (string) $user->getKey();
        $this->name = $user->name;
        $this->version = UpdateProfile::version($user);
    }

    public function save(mixed $photo = null): void
    {
        $user = $this->account();
        if (is_string($this->name)) {
            $this->name = Str::squish($this->name);
        }

        $data = $this->validate(
            ['name' => ['bail', 'required', 'string', 'max:255']],
            __('app::auth.validation'),
            __('app::auth.attributes'),
        );

        try {
            (new UpdateProfile)->handle($user, $this->version, $data['name'], $photo);
        } catch (ValidationException|ModelNotFoundException|HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('photo', __('app::auth.photo.failed'));

            return;
        }

        $this->dispatch('wc-profile-updated');
        $this->closeChatListDrawer();
    }

    private function account(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasVerifiedEmail(), 403);
        abort_if(isset($this->owner) && $this->owner !== (string) $user->getKey(), 403);

        return $user;
    }

    public function render(): View
    {
        $account = $this->account();
        $letters = Str::initials($account->name, capitalize: true);

        return view('app::settings.profile', [
            'account' => $account,
            'initials' => Str::length($letters) > 2 ? Str::substr($letters, 0, 1).Str::substr($letters, -1) : $letters,
            'canChoosePhoto' => ProfilePhoto::canEdit($account) && ProfilePhoto::supported(),
            'photoSize' => ProfilePhoto::SIZE,
            'photoUrl' => $account->wirechat_avatar_url,
        ]);
    }
}
