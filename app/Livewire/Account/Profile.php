<?php

namespace App\Livewire\Account;

use App\Auth\AccountName;
use App\Models\User;
use App\Moderation\RecipientLocale;
use App\Services\Account\BirthDate;
use App\Services\Account\Discovery;
use App\Services\Account\ProfileDetails;
use App\Services\Account\ProfileForm;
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
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Services\Statuses;
use Wirechat\Wirechat\Support\Enums\ToastType;

class Profile extends SettingsPage
{
    use SendsToasts;

    // Let validation handle malformed Livewire input before it reaches the model.
    #[FlatInput]
    public mixed $name = '';

    #[FlatInput]
    public array $details = [];

    /** Saved by itself: an account sets its birth date once. */
    #[FlatInput]
    public mixed $birthDate = '';

    #[Locked]
    public bool $hasBirthDate = false;

    /** Saved by itself, and shown to nobody else. */
    #[FlatInput]
    public mixed $phone = '';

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
        $this->hasBirthDate = $profile?->getRawOriginal('birth_date') !== null;
        $this->phone = Discovery::available() ? app(Discovery::class)->phone($user) : '';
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
            ['name' => ['bail', 'required', 'string', 'max:255', new AccountName]],
            __('app::auth.validation'),
            __('app::auth.attributes'),
        );

        $language = ProfileDetails::available() ? $user->profile()->toBase()->value('locale') : null;

        try {
            (new UpdateProfile)->handle($user, $this->version, $data['name'], $photo, $this->details);
        } catch (ValidationException|ModelNotFoundException|HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('photo', __('app::auth.photo.failed'));

            return;
        }

        // A language newly chosen here counts like one chosen in the settings.
        $chosen = $this->details['locale'] ?? null;
        if (is_string($chosen) && $chosen !== $language) {
            RecipientLocale::remember($user, $chosen);
        }

        $this->dispatch('wc-profile-updated');
        $this->notifyDone(__('wirechat::toasts.saved'));
        $this->closeChatListDrawer();
        // A successful save destroys this editor. Errors still render in place.
        $this->skipRender();
    }

    public function saveBirthDate(): void
    {
        $user = $this->account()->refresh();
        abort_unless(ProfileDetails::available(), 404);
        abort_if($user->isForbidden('profile'), 403, __('account::restrictions.forbidden'));
        $this->resetValidation('birthDate');
        $current = $this->version === UpdateProfile::versionFor($user, $user->profile()->first());

        BirthDate::set($user, $this->birthDate, 'birthDate');

        $this->birthDate = '';
        $this->hasBirthDate = true;
        // Saving the rest of the form afterwards is not an edit of an older copy.
        if ($current) {
            $this->version = UpdateProfile::versionFor($user, $user->profile()->first());
        }

        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('account::birth.saved'));
    }

    public function savePhone(): void
    {
        $user = $this->account();
        abort_unless(Discovery::available(), 404);
        abort_if($user->isForbidden('profile'), 403, __('account::restrictions.forbidden'));
        $this->resetValidation('phone');

        $this->phone = app(Discovery::class)->savePhone($user, $this->phone, 'phone');

        $this->dispatch('wirechat-toast', type: ToastType::Success->value,
            message: __('account::discovery.phone.'.($this->phone === '' ? 'removed' : 'saved')));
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

        $country = is_string($this->details['country_code'] ?? null) ? $this->details['country_code'] : '';

        $hasStatuses = $this->panel()->hasStatuses();

        return view('app::settings.profile', [
            'hasStatuses' => $hasStatuses,
            'ownStatus' => $hasStatuses ? app(Statuses::class)->forPeople($account, [$account])[PresenceAudience::key($account)] ?? null : null,
            'offersPhone' => Discovery::available(),
            'diallingCode' => Discovery::diallingCode($country) ?: '+…',
            'account' => $account,
            'initials' => Str::length($letters) > 2 ? Str::substr($letters, 0, 1).Str::substr($letters, -1) : $letters,
            'canChoosePhoto' => ProfilePhoto::canEdit($account) && ProfilePhoto::supported(),
            'photoSize' => ProfilePhoto::SIZE,
            'photoUrl' => $account->wirechat_avatar_url,
            // Without the table there are no optional fields to show.
            'sections' => ProfileForm::sections($account, $this->details, $this->getId(), $this->getErrorBag()),
            // The details are empty only where there is no table for them.
            'offersBirthDate' => $this->details !== [],
            'latestBirthDate' => now()->subDay()->format('Y-m-d'),
        ]);
    }
}
