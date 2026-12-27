<?php

namespace App\Livewire\Account;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\Account\ProfileDetails;
use App\Services\Account\ProfileOptions;
use App\Services\Account\ProfilePhoto;
use App\Services\Account\UpdateProfile;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Chats\Settings\SettingsPage;

class Profile extends SettingsPage
{
    // Let validation handle malformed Livewire input before it reaches the model.
    #[FlatInput]
    public mixed $name = '';

    #[FlatInput]
    public array $details = [];

    #[Locked]
    public string $owner;

    #[Locked]
    public string $version;

    private ?bool $hasProfileDetails = null;

    #[\Override]
    public function mount(): void
    {
        parent::mount();

        $user = $this->account()->refresh();
        $this->owner = (string) $user->getKey();
        $this->name = $user->name;
        $this->hasProfileDetails = ProfileDetails::available();
        $profile = $this->hasProfileDetails ? $user->profile()->first() : null;
        $this->details = $this->hasProfileDetails ? ProfileDetails::form($profile) : [];
        // The edit version must describe the same values the user will see.
        $this->version = UpdateProfile::versionFor($user, $profile);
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
            (new UpdateProfile)->handle($user, $this->version, $data['name'], $photo, $this->details);
        } catch (ValidationException|ModelNotFoundException|HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('photo', __('app::auth.photo.failed'));

            return;
        }

        $this->dispatch('wc-profile-updated');
        $this->closeChatListDrawer();
        // A successful save destroys this editor. Errors still render in place.
        $this->skipRender();
    }

    private function account(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasVerifiedEmail(), 403);
        abort_if(isset($this->owner) && $this->owner !== (string) $user->getKey(), 403);

        return $user;
    }

    /**
     * The fields that offer a list instead of a bare text input.
     *
     * @return array<string, array{list: string, free: bool, multi: bool, label: string, flag: string, icon: string}>
     */
    private static function pickers(array $details): array
    {
        $pickers = [];
        foreach (['country_code' => 'countries', 'city' => 'cities', 'occupation' => 'occupations', 'timezone' => 'timezones', 'interests' => 'interests'] as $field => $list) {
            $value = $details[$field] ?? null;
            $pickers[$field] = [
                'list' => $list,
                'free' => in_array($field, ['city', 'occupation', 'interests'], true),
                'multi' => $field === 'interests',
                // Printed with the page, so that a stored value never shows as its code first.
                'label' => is_string($value) ? ProfileOptions::label($field, $value) : '',
                'flag' => $field === 'country_code' && is_string($value) ? ProfileOptions::flag($value) : '',
                'icon' => $field === 'occupation' && is_string($value) ? ProfileOptions::occupationIcon($value) : '',
            ];
        }

        return $pickers;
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
            'pickers' => self::pickers($this->details),
            'profileFields' => ($this->hasProfileDetails ?? ProfileDetails::available()) ? UserProfile::FIELDS : [],
            'languages' => SetLocale::LOCALES,
        ]);
    }
}
