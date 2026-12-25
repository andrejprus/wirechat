<?php

use Wirechat\Wirechat\Panel;

test('a closure returning false does not enable attachments', function () {
    $panel = Panel::make()->attachments(fn () => false);

    expect($panel->hasAttachments())->toBeFalse()
        ->and($panel->hasFileAttachments())->toBeFalse()
        ->and($panel->hasMediaAttachments())->toBeFalse();
});

test('a closure returning true enables both attachment kinds', function () {
    $panel = Panel::make()->attachments(fn () => true);

    expect($panel->hasAttachments())->toBeTrue()
        ->and($panel->hasFileAttachments())->toBeTrue()
        ->and($panel->hasMediaAttachments())->toBeTrue();
});

test('file attachments alone can be enabled with a closure', function () {
    $panel = Panel::make()->fileAttachments(fn () => true);

    expect($panel->hasAttachments())->toBeTrue()
        ->and($panel->hasFileAttachments())->toBeTrue()
        ->and($panel->hasMediaAttachments())->toBeFalse();
});

test('media attachments alone can be enabled with a closure', function () {
    $panel = Panel::make()->mediaAttachments(fn () => true);

    expect($panel->hasAttachments())->toBeTrue()
        ->and($panel->hasMediaAttachments())->toBeTrue()
        ->and($panel->hasFileAttachments())->toBeFalse();
});

test('one attachment kind can be turned off after enabling attachments', function () {
    $panel = Panel::make()->attachments()->fileAttachments(fn () => false);

    expect($panel->hasAttachments())->toBeTrue()
        ->and($panel->hasFileAttachments())->toBeFalse()
        ->and($panel->hasMediaAttachments())->toBeTrue();
});
