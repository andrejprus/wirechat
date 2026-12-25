<?php

use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Enums\ColorTone;
use Wirechat\Wirechat\Enums\GroupPermission;
use Wirechat\Wirechat\Enums\InviteExpiryPreset;
use Wirechat\Wirechat\Enums\InviteUsagePreset;
use Wirechat\Wirechat\Enums\StorageVisibility;
use Wirechat\Wirechat\Enums\UserSetting;
use Wirechat\Wirechat\Livewire\Chat\Group\Permissions;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\StorageService;
use Wirechat\Wirechat\Settings\UserSettings;
use Wirechat\Wirechat\Support\Enums\EmojiPickerPosition;
use Wirechat\Wirechat\Support\Enums\UnreadIndicatorType;

it('treats enum, string and closure panel options alike', function (string $form) {
    $as = fn (BackedEnum $case) => match ($form) {
        'enum' => $case,
        'string' => $case->value,
        'closure returning enum' => fn () => $case,
        'closure returning string' => fn () => $case->value,
    };

    expect(Panel::make()->colorTone($as(ColorTone::Solid))->getColorTone())->toBe(ColorTone::Solid)
        ->and(Panel::make()->unreadIndicator(type: $as(UnreadIndicatorType::Count))->getUnreadIndicatorType())->toBe(UnreadIndicatorType::Count)
        ->and(Panel::make()->emojiPicker(position: $as(EmojiPickerPosition::Docked))->emojiPickerPosition())->toBe(EmojiPickerPosition::Docked);
})->with(['enum', 'string', 'closure returning enum', 'closure returning string']);

it('reads storage visibility from a string or an enum', function (mixed $configured) {
    config()->set('wirechat.storage.visibility', $configured);

    expect(StorageService::visibility())->toBe('private');
})->with(['string' => 'private', 'enum' => StorageVisibility::PRIVATE]);

it('keeps the invite preset values and results', function () {
    Carbon::setTestNow('2026-01-01 12:00:00');

    expect(array_column(InviteExpiryPreset::cases(), 'value'))->toBe(['1_hour', '1_day', '1_week', 'never'])
        ->and(InviteExpiryPreset::ONE_HOUR->expiresAt()?->toDateTimeString())->toBe('2026-01-01 13:00:00')
        ->and(InviteExpiryPreset::ONE_DAY->expiresAt()?->toDateTimeString())->toBe('2026-01-02 12:00:00')
        ->and(InviteExpiryPreset::ONE_WEEK->expiresAt()?->toDateTimeString())->toBe('2026-01-08 12:00:00')
        ->and(InviteExpiryPreset::NEVER->expiresAt())->toBeNull()
        ->and(array_map(fn (InviteUsagePreset $preset) => $preset->limit(), InviteUsagePreset::cases()))->toBe([1, 10, 50, 100, null]);

    Carbon::setTestNow();
});

it('keeps user setting and group permission names in step with their sources', function () {
    expect(array_column(UserSetting::cases(), 'value'))->toBe(array_keys((new UserSettings)->toArray()));

    foreach (GroupPermission::cases() as $permission) {
        expect(property_exists(Permissions::class, $permission->value))->toBeTrue();
    }
});
