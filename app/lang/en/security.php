<?php

return [
    'hint' => 'Changing the email or resetting two-factor sign-in needs your own password.',
    'email_changed' => [
        'subject' => 'Your account email was changed',
        'line' => 'An administrator changed the email address of your account and signed it out everywhere. If you did not expect this, contact support.',
    ],
    'two_factor_reset' => [
        'subject' => 'Two-factor sign-in was reset',
        'line' => 'An administrator reset two-factor sign-in on your account and signed it out everywhere. If you did not expect this, change your password and contact support.',
    ],
    'two_factor_attempts' => [
        'subject' => 'Repeated wrong two-factor codes',
        'line' => 'Your password was entered, followed by many wrong two-factor codes. If this was not you, change your password now.',
    ],
    'sign_in_locked' => [
        'subject' => 'Sign-in to your account is locked for a while',
        'line' => 'There were many wrong passwords for your account from different places, so sign-in from new devices is paused for a few minutes. Devices you have used before are not affected. If this was not you, change your password.',
    ],
    'password_changed' => [
        'subject' => 'Your password was changed',
        'line' => 'The password of your account was changed. If this was not you, set a new one now and contact support.',
    ],
    'two_factor_enabled' => [
        'subject' => 'Two-factor sign-in was turned on',
        'line' => 'Two-factor sign-in is now on for your account. If this was not you, contact support.',
    ],
    'two_factor_disabled' => [
        'subject' => 'Two-factor sign-in was turned off',
        'line' => 'Two-factor sign-in is now off for your account. If this was not you, change your password and contact support.',
    ],
];
