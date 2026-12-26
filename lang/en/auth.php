<?php

return [
    'login' => [
        'title' => 'Log in',
        'submit' => 'Log in',
        'remember' => 'Remember me',
        'forgot' => 'Forgot your password?',
        'no_account' => 'No account yet?',
    ],
    'register' => [
        'title' => 'Create account',
        'submit' => 'Create account',
        'have_account' => 'Already registered?',
    ],
    'forgot' => [
        'title' => 'Forgot your password?',
        'intro' => 'Enter your email address and we will send you a link to set a new password.',
        'submit' => 'Send reset link',
        'sent' => 'If an account exists for this address, we have sent a password reset link to it.',
    ],
    'reset' => [
        'title' => 'Set a new password',
        'submit' => 'Save password',
        'done' => 'Your password has been changed. You can log in now.',
        'again' => 'Request a new link',
    ],
    'verify' => [
        'title' => 'Verify your email',
        'intro' => 'We have to check that :email is yours. Open the link in the email we sent to you; it opens your chats.',
        'resend' => 'Send the link again',
        'sent' => 'A verification link has been sent to your email address.',
        'mail' => [
            'subject' => 'Verify your email address',
            'intro' => 'Click the button to confirm your email address and start chatting.',
            'action' => 'Verify email',
            'expires' => 'This link expires in :count minutes.',
            'ignore' => 'If you did not create an account, you can ignore this email.',
        ],
    ],
    'language' => 'Language',
    'back' => 'Back to log in',
    'show_password' => 'Show password',
    'logout' => 'Log out',
    'fields' => [
        'name' => 'Name',
        'email' => 'Email',
        'password' => 'Password',
        'new_password' => 'New password',
        'password_confirmation' => 'Confirm password',
    ],
    'errors' => [
        'failed' => 'The email or password is incorrect.',
        'throttle' => 'Too many attempts. Please try again in :seconds seconds.',
        'reset' => 'This reset link is invalid or has expired.',
    ],
    'validation' => [
        'required' => 'Enter your :attribute.',
        'string' => 'The :attribute must be text.',
        'email' => 'Enter a valid email address.',
        'max' => [
            'string' => 'The :attribute may not be longer than :max characters.',
        ],
        'min' => [
            'string' => 'The :attribute must be at least :min characters.',
        ],
        'confirmed' => 'The passwords do not match.',
        'unique' => 'This :attribute is already registered.',
    ],
    'attributes' => [
        'name' => 'name',
        'email' => 'email address',
        'password' => 'password',
        'token' => 'reset link',
    ],
    'mail' => [
        'subject' => 'Reset your password',
        'greeting' => 'Hello :name,',
        'intro' => 'You are receiving this email because a password reset was requested for your account.',
        'action' => 'Reset password',
        'expires' => 'This link expires in :count minutes and works once.',
        'ignore' => 'If you did not request a reset, you can ignore this email.',
    ],
];
