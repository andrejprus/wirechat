<?php

namespace App\Livewire\Admin;

use App\Admin\Person;
use App\Admin\SettingsCatalogue;
use App\Admin\TwoFactor;
use App\Admin\TwoFactorPolicy;
use App\Http\Middleware\SetLocale;
use App\Livewire\Admin\Concerns\AuthorizesAdministrator;
use App\Livewire\Admin\Concerns\ConfirmsPassword;
use App\Livewire\Admin\Concerns\HoldsPassword;
use App\Livewire\Admin\Concerns\NotifiesAdmin;
use App\Models\User;
use App\Moderation\Journal;
use App\Moderation\ViewerZone;
use App\Providers\SettingsServiceProvider;
use App\Services\Admin\Settings as Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\IpUtils;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\MediaOptimizer;

/** The application's settings: current and standard value, who changed what, and back to standard. */
class Settings extends Component
{
    use AuthorizesAdministrator, ConfirmsPassword, HoldsPassword, WithFileUploads;
    use NotifiesAdmin;

    /** The picture of each group in the menu of the page. */
    private const array GROUP_ICONS = [
        'registration' => 'user-plus', 'attachments' => 'files', 'chats' => 'chat', 'limits' => 'clock', 'interface' => 'sliders',
        'mail' => 'send', 'moderation' => 'shield', 'security' => 'lock', 'notifications' => 'bell', 'storage' => 'database',
        'groups' => 'users', 'journal' => 'list', 'admins' => 'user',
    ];

    #[FlatInput]
    public string $group = 'registration';

    /** @var array<mixed> field (the key with "__" for dots) => value */
    #[FlatInput]
    public array $form = [];

    /** @var array<mixed> uploaded pictures, by field */
    public array $uploads = [];

    public function mount(): void
    {
        $this->fill_form();
    }

    public function open(mixed $group): void
    {
        $this->administrator();
        abort_unless(in_array($group, $this->groups(), true), 422);
        $this->group = $group;
        $this->resetValidation();
        $this->fill_form();
    }

    public function save(Store $store, Journal $journal): void
    {
        $administrator = $this->administrator();
        $definitions = $this->definitions();
        $this->validate($this->rulesOf($definitions), attributes: $this->namesOf($definitions));

        if ($this->group === 'security') {
            $this->confirmPassword($administrator, $this->password, 'password', 'settings_changed');
        }

        $changes = [];

        foreach ($definitions as $key => $definition) {
            $field = str_replace('.', '__', $key);

            if ($definition['type'] === 'image') {
                $file = $this->uploads[$field] ?? null;

                if ($file !== null) {
                    $changes[$key] = (string) MediaOptimizer::store($file, 'brand', 'public', field: 'uploads.'.$field);
                }

                continue;
            }

            $value = $this->typed($definition, $this->form[$field] ?? null);

            $current = $this->typed($definition, $store->get($key, $this->standard($key)));

            // An emptied field means the standard value, not an empty one.
            if ($definition['type'] !== 'bool' && ($value === '' || $value === [])) {
                $value = null;
                $current = $current === '' || $current === [] ? null : $current;
            }

            if ($value !== $current) {
                $changes[$key] = $value;
            }
        }

        $this->refuseLockOut($administrator, $changes);

        DB::transaction(function () use ($store, $journal, $administrator, $changes): void {
            foreach ($changes as $key => $value) {
                $before = $store->get($key);

                // An emptied field goes back to the standard value.
                if ($value === null) {
                    $store->forget($key);
                } else {
                    $store->set($administrator, $key, $value);
                }

                $journal->record($administrator, 'setting_changed', null, [$key => $before], [$key => $value]);
            }
        });

        // The uploads as they arrived are not kept.
        foreach ($this->uploads as $upload) {
            if ($upload instanceof TemporaryUploadedFile) {
                rescue(static fn () => $upload->delete(), report: false);
            }
        }

        $this->uploads = [];
        $this->notifyDone(__('account::settings.notices.saved'));
        $this->fill_form();
    }

    public function restoreDefault(mixed $key, Store $store, Journal $journal): void
    {
        $administrator = $this->administrator();
        abort_unless(is_string($key) && isset(SettingsCatalogue::all()[$key]), 422);

        if (SettingsCatalogue::all()[$key]['group'] === 'security') {
            $this->confirmPassword($administrator, $this->password, 'password', 'settings_changed');
        }

        $before = $store->get($key);
        $store->forget($key);
        $journal->record($administrator, 'setting_reset', null, [$key => $before]);
        $this->notifyDone(__('account::settings.notices.saved'));
        $this->fill_form();
    }

    /** To the administrator's own address, so the sender settings can be seen working. */
    public function sendTestMail(): void
    {
        $administrator = $this->administrator();
        $sent = rescue(static function () use ($administrator): bool {
            Mail::raw(__('account::settings.test_mail_body'), static fn ($message) => $message->to($administrator->email)->subject(__('account::settings.test_mail_subject')));

            return true;
        }, false);
        $this->notifyDone(__($sent ? 'account::settings.notices.mail_sent' : 'account::settings.notices.mail_failed'), type: $sent ? ToastType::Success : ToastType::Error);
    }

    protected function ability(): string
    {
        return 'settings.manage';
    }

    public function render(): View
    {
        $administrator = $this->administrator();
        $store = app(Store::class);
        $zone = ViewerZone::of($administrator);
        $changed = Schema::hasTable('app_settings') ? DB::table('app_settings')->get(['key', 'updated_by', 'updated_at'])->keyBy('key') : collect();
        $authors = User::query()->whereKey($changed->pluck('updated_by')->filter()->unique()->all())->get()
            ->mapWithKeys(static fn (User $author): array => [(int) $author->getKey() => Person::name($author)]);
        $fields = [];

        foreach ($this->definitions() as $key => $definition) {
            $row = $changed->get($key);
            $standard = $this->standard($key);
            $fields[] = [
                'key' => $key,
                'name' => str_replace('.', '__', $key),
                'type' => $definition['type'],
                'label' => __('account::settings.keys.'.$key),
                'options' => collect($definition['options'] ?? [])->mapWithKeys(fn (string $option): array => [$option => $this->optionLabel($key, $option)])->all(),
                'min' => $definition['min'] ?? null,
                'max' => $definition['max'] ?? null,
                'standard' => $this->shown($definition, $standard),
                'current' => $this->shown($definition, $store->get($key, $standard)),
                'stored' => $row !== null,
                'by' => $row === null ? null : $authors->get($row->updated_by),
                'at' => ViewerZone::dates($zone)($row?->updated_at),
            ];
        }

        return view('app::admin.settings', ['groups' => $this->groups(), 'icons' => self::GROUP_ICONS, 'fields' => $fields]);
    }

    /** @return list<string> */
    private function groups(): array
    {
        return array_values(array_unique(array_column(SettingsCatalogue::all(), 'group')));
    }

    /** @return array<string, array<string, mixed>> */
    private function definitions(): array
    {
        return array_filter(SettingsCatalogue::all(), fn (array $definition): bool => $definition['group'] === $this->group);
    }

    private function standard(string $key): mixed
    {
        // What the installation had before anything saved was applied.
        return array_key_exists($key, SettingsServiceProvider::$defaults)
            ? SettingsServiceProvider::$defaults[$key]
            : SettingsCatalogue::current($key, Wirechat::getDefaultPanel());
    }

    private function fill_form(): void
    {
        $store = app(Store::class);
        $this->form = [];

        foreach ($this->definitions() as $key => $definition) {
            $value = $store->get($key, $this->standard($key));
            $this->form[str_replace('.', '__', $key)] = match (true) {
                $definition['type'] === 'bool' => (bool) $value,
                is_array($value) => implode(', ', $value),
                default => (string) $value,
            };
        }
    }

    /** @param array<string, mixed> $definition */
    private function typed(array $definition, mixed $value): mixed
    {
        return match ($definition['type']) {
            'bool' => filter_var($value, FILTER_VALIDATE_BOOL),
            'int' => $value === null || $value === '' ? null : (int) $value,
            'list', 'types' => is_array($value) ? array_values($value) : (preg_split('/[\s,;]+/', mb_strtolower((string) $value), flags: PREG_SPLIT_NO_EMPTY) ?: []),
            default => $value === null ? '' : trim((string) $value),
        };
    }

    /** @param array<string, mixed> $definition */
    private function shown(array $definition, mixed $value): string
    {
        return match (true) {
            $definition['type'] === 'bool' => __($value ? 'account::users.yes' : 'account::users.no'),
            is_array($value) => implode(', ', $value),
            default => (string) $value,
        };
    }

    private function optionLabel(string $key, string $option): string
    {
        return match ($key) {
            'interface.locale' => SetLocale::LOCALES[$option],
            'interface.color' => __('account::settings.colors.'.$option),
            default => __('account::settings.options.'.$key.'.'.$option),
        };
    }

    /**
     * The labels of the settings, for the validation messages.
     *
     * @param  array<string, array<string, mixed>>  $definitions
     * @return array<string, string>
     */
    private function namesOf(array $definitions): array
    {
        $names = [];

        foreach ($definitions as $key => $definition) {
            $names[($definition['type'] === 'image' ? 'uploads.' : 'form.').str_replace('.', '__', $key)] = __('account::settings.keys.'.$key);
        }

        return $names;
    }

    /**
     * @param  array<string, array<string, mixed>>  $definitions
     * @return array<string, list<mixed>>
     */
    private function rulesOf(array $definitions): array
    {
        $rules = [];

        foreach ($definitions as $key => $definition) {
            $field = str_replace('.', '__', $key);
            $rules[($definition['type'] === 'image' ? 'uploads.' : 'form.').$field] = match ($definition['type']) {
                'bool' => ['boolean'],
                'int' => ['nullable', 'integer', 'min:'.$definition['min'], 'max:'.$definition['max']],
                'choice' => ['nullable', Rule::in($definition['options'])],
                'email' => ['nullable', 'email', 'max:255'],
                'date' => ['nullable', 'date_format:Y-m-d'],
                'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
                'types' => ['required', 'string', 'max:500', 'regex:/^[a-z0-9 ,;]+$/i', function (string $attribute, mixed $value, \Closure $fail): void {
                    if (array_intersect($this->typed(['type' => 'types'], $value), SettingsCatalogue::FORBIDDEN_TYPES) !== []) {
                        $fail(__('account::settings.forbidden_type'));
                    }
                }],
                default => ['nullable', 'string', 'max:2000'],
            };
        }

        return $rules;
    }

    /**
     * A setting must not shut out the person who saves it.
     *
     * @param  array<string, mixed>  $changes
     */
    private function refuseLockOut(User $administrator, array $changes): void
    {
        $addresses = $changes['security.admin_ips'] ?? [];

        if ($addresses !== [] && ! IpUtils::checkIp((string) request()->ip(), $addresses)) {
            throw ValidationException::withMessages(['form.security__admin_ips' => __('account::settings.own_ip', ['ip' => request()->ip()])]);
        }

        if (($changes['security.two_factor'] ?? null) === TwoFactorPolicy::Staff->value && ! app(TwoFactor::class)->enabled($administrator)) {
            throw ValidationException::withMessages(['form.security__two_factor' => __('account::settings.own_two_factor')]);
        }
    }
}
