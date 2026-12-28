<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Don\'t let others find me by my phone number',
            'description' => 'On by default: numbers cannot be verified here, as no SMS is sent. Turn it off to be found by your whole number. A number that two accounts give finds neither.',
        ],
        'hide_email' => [
            'label' => 'Don\'t let others find me by my e-mail address',
            'description' => 'When on, searching for your whole address does not find you. Your name and username still do. Signing in and password reset are not affected.',
        ],
    ],
    'phone' => [
        'label' => 'Phone number',
        'hint' => 'Optional. Start with + and the country code (:code). Others never see it. Save an empty field to remove it.',
        'format' => 'Enter the whole number, starting with + and the country code.',
        'too_many' => 'You have changed your number too many times. Try again tomorrow.',
        'save' => 'Save number',
        'saved' => 'Phone number saved.',
        'removed' => 'Phone number removed.',
    ],
];
