<?php

namespace App\Livewire\Account;

use App\Admin\PasswordRules;
use App\Admin\SessionRegistry;
use App\Admin\TwoFactor;
use App\Auth\PasswordChange;
use App\Auth\SignInLocks;
use App\Auth\TrustedDevices;
use App\Models\User;
use App\Moderation\SignIn;
use App\Moderation\ViewerZone;
use App\Support\GeoIp;
use App\View\Composers\LockNotice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Livewire\Chats\Settings\SettingsPage;
use Wirechat\Wirechat\Livewire\Concerns\SendsToasts;
use Wirechat\Wirechat\Support\Enums\ToastType;

/** The account's own signed-in devices, and its password. */
class Devices extends SettingsPage
{
    use SendsToasts;

    /** The device whose name is being edited. */
    #[Locked]
    public ?int $editing = null;

    #[FlatInput]
    public mixed $name = '';

    #[FlatInput]
    public mixed $currentPassword = '';

    #[FlatInput]
    public mixed $password = '';

    #[FlatInput]
    public mixed $password_confirmation = '';

    #[Locked]
    public string $owner;

    #[\Override]
    public function mount(): void
    {
        parent::mount();

        $this->owner = (string) $this->account()->getKey();
    }

    public function edit(mixed $id): void
    {
        $user = $this->account();
        $id = $this->number($id);
        $device = collect($this->devices()->list(request(), $user))->first(static fn (array $entry): bool => $entry['device'] && $entry['id'] === $id);
        abort_if($device === null, 404);

        $this->resetValidation();
        $this->editing = $id;
        $this->name = $device['name'] ?? $device['label'] ?? '';
    }

    public function rename(): void
    {
        $user = $this->account();
        abort_if($this->editing === null, 404);

        $name = is_string($this->name) ? Str::squish($this->name) : $this->name;
        $data = Validator::make(['name' => $name], ['name' => ['nullable', 'string', 'max:60']],
            __('app::auth.validation'), ['name' => __('account::devices.name')])->validate();

        abort_unless($this->devices()->rename($user, $this->editing, (string) $data['name']), 404);

        $this->editing = null;
        $this->name = '';
        $this->notifyDone(__('wirechat::toasts.device_renamed'));
    }

    public function end(mixed $id): void
    {
        $user = $this->account();
        $id = $this->number($id);
        // Signing out of this device is what "Log out" is for.
        abort_if($id === $this->devices()->current(request(), $user), 422);
        abort_unless($this->devices()->revoke($user, $id), 404);

        $this->toast('ended');
    }

    /** A session from before the devices were noted. */
    public function endSession(mixed $id): void
    {
        $user = $this->account();
        $id = $this->number($id);
        $entry = collect($this->devices()->list(request(), $user))->first(static fn (array $entry): bool => ! $entry['device'] && $entry['id'] === $id);
        abort_if($entry === null, 404);

        app(SessionRegistry::class)->end($user, $id);

        $this->toast('ended');
    }

    public function endOthers(): void
    {
        $this->devices()->revokeOthers(request(), $this->account());

        $this->toast('ended_others');
    }

    public function changePassword(): void
    {
        $user = $this->account();
        $current = $this->currentPassword;
        $data = ['password' => $this->password, 'password_confirmation' => $this->password_confirmation];
        // Passwords do not travel back to the browser with the component's state.
        $this->reset('currentPassword', 'password', 'password_confirmation');
        $this->resetValidation();

        $locks = app(SignInLocks::class);
        $attempt = $locks->confirmation($user, request());

        if ($attempt->wait > 0) {
            $this->refuseLocked($attempt->wait);
        }

        if (! is_string($current) || ! Hash::check($current, $user->getAuthPassword())) {
            if (($wait = $locks->failed($attempt)) > 0) {
                $this->refuseLocked($wait);
            }

            throw ValidationException::withMessages(['currentPassword' => __('account::devices.wrong_password')]);
        }

        $locks->succeeded($attempt);

        $data = Validator::make($data, ['password' => PasswordRules::rules()], __('app::auth.validation'), __('app::auth.attributes'))->validate();

        // The guard's own instance, so AuthenticateSession notes the new password for this session.
        $user->forceFill(['password' => $data['password']])->save();
        $this->devices()->revokeOthers(request(), $user);
        $this->devices()->refresh(request(), $user);
        session()->put('password_hash_web', Auth::guard('web')->hashPasswordForCookie($user->getAuthPassword()));
        Password::deleteToken($user);
        RateLimiter::clear(TwoFactor::failuresKey($user));
        PasswordChange::done($user);

        $this->toast('changed');
    }

    private function refuseLocked(int $seconds): never
    {
        throw ValidationException::withMessages(['currentPassword' => __('app::auth.errors.locked', ['time' => LockNotice::clock($seconds)])]);
    }

    private function toast(string $key): void
    {
        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('account::devices.'.$key));
    }

    private function number(mixed $id): int
    {
        abort_unless(is_int($id) || (is_string($id) && ctype_digit($id)), 404);

        return (int) $id;
    }

    private function devices(): TrustedDevices
    {
        return app(TrustedDevices::class);
    }

    private function account(): User
    {
        $user = Auth::guard('web')->user();
        abort_unless($user instanceof User && $user === auth()->user() && $user->hasVerifiedEmail(), 403);
        abort_if(isset($this->owner) && $this->owner !== (string) $user->getKey(), 403);
        abort_unless($this->devices()->available(), 404);

        return $user;
    }

    public function render(): View
    {
        $user = $this->account();
        $date = ViewerZone::chosenDates($user, ViewerZone::of($user), 'LL LT');

        return view('app::settings.devices', [
            'signIns' => SignIn::query()->where('user_id', $user->getKey())->where('succeeded', true)->latest('id')->limit(10)->get()
                ->map(static fn (SignIn $entry): array => [
                    'id' => $entry->id,
                    'title' => TrustedDevices::label($entry->device) ?? __('account::devices.unknown'),
                    'ip' => $entry->ip,
                    'place' => GeoIp::describe($entry->ip),
                    'time' => $date($entry->created_at),
                ])->all(),
            'devices' => array_map(static fn (array $device): array => [
                ...$device,
                'title' => $device['name'] ?? $device['label'] ?? __('account::devices.unknown'),
                'time' => $date($device['seen']),
                'place' => GeoIp::describe($device['ip']),
            ], $this->devices()->list(request(), $user)),
            'idleDays' => (int) config('security.device_idle_days'),
            'maxDays' => (int) config('security.device_max_days'),
        ]);
    }
}
