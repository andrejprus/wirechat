<?php

return [
    'hint' => 'Zmiana adresu e-mail lub zresetowanie logowania dwuskładnikowego wymaga Twojego hasła.',
    'email_changed' => [
        'subject' => 'Adres e-mail Twojego konta został zmieniony',
        'line' => 'Administrator zmienił adres e-mail Twojego konta i wylogował je wszędzie. Jeśli się tego nie spodziewasz, skontaktuj się z pomocą.',
    ],
    'two_factor_reset' => [
        'subject' => 'Logowanie dwuskładnikowe zostało zresetowane',
        'line' => 'Administrator zresetował logowanie dwuskładnikowe Twojego konta i wylogował je wszędzie. Jeśli się tego nie spodziewasz, zmień hasło i skontaktuj się z pomocą.',
    ],
    'two_factor_attempts' => [
        'subject' => 'Wielokrotnie błędne kody weryfikacyjne',
        'line' => 'Podano Twoje hasło, a potem wiele błędnych kodów weryfikacyjnych. Jeśli to nie Ty, natychmiast zmień hasło.',
    ],
    'sign_in_locked' => [
        'subject' => 'Logowanie na Twoje konto jest chwilowo zablokowane',
        'line' => 'Z różnych miejsc wpisano wiele błędnych haseł do Twojego konta, dlatego logowanie z nowych urządzeń jest wstrzymane na kilka minut. Urządzeń używanych wcześniej to nie dotyczy. Jeśli to nie Ty, zmień hasło.',
    ],
    'password_changed' => [
        'subject' => 'Twoje hasło zostało zmienione',
        'line' => 'Hasło do Twojego konta zostało zmienione. Jeśli to nie Ty, od razu ustaw nowe i skontaktuj się z pomocą techniczną.',
    ],
    'two_factor_enabled' => [
        'subject' => 'Włączono logowanie dwuskładnikowe',
        'line' => 'Logowanie dwuskładnikowe jest teraz włączone na Twoim koncie. Jeśli to nie Ty, skontaktuj się z pomocą techniczną.',
    ],
    'two_factor_disabled' => [
        'subject' => 'Wyłączono logowanie dwuskładnikowe',
        'line' => 'Logowanie dwuskładnikowe jest teraz wyłączone na Twoim koncie. Jeśli to nie Ty, zmień hasło i skontaktuj się z pomocą techniczną.',
    ],
];
