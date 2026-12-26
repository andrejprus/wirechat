<?php

return [
    'login' => [
        'title' => 'Zaloguj się',
        'submit' => 'Zaloguj się',
        'remember' => 'Zapamiętaj mnie',
        'forgot' => 'Nie pamiętasz hasła?',
        'no_account' => 'Nie masz jeszcze konta?',
    ],
    'register' => [
        'title' => 'Utwórz konto',
        'submit' => 'Utwórz konto',
        'have_account' => 'Masz już konto?',
    ],
    'forgot' => [
        'title' => 'Nie pamiętasz hasła?',
        'intro' => 'Podaj adres e-mail, a wyślemy Ci link do ustawienia nowego hasła.',
        'submit' => 'Wyślij link do zmiany hasła',
        'sent' => 'Jeśli istnieje konto powiązane z tym adresem, wysłaliśmy na niego link do zmiany hasła.',
    ],
    'reset' => [
        'title' => 'Ustaw nowe hasło',
        'submit' => 'Zapisz hasło',
        'done' => 'Hasło zostało zmienione. Możesz się już zalogować.',
        'again' => 'Poproś o nowy link',
    ],
    'verify' => [
        'title' => 'Potwierdź adres e-mail',
        'intro' => 'Musimy sprawdzić, czy adres :email należy do Ciebie. Otwórz link z wysłanej przez nas wiadomości, aby przejść do swoich czatów.',
        'resend' => 'Wyślij link ponownie',
        'sent' => 'Wysłaliśmy link potwierdzający na Twój adres e-mail.',
        'mail' => [
            'subject' => 'Potwierdź swój adres e-mail',
            'intro' => 'Kliknij przycisk, aby potwierdzić adres e-mail i zacząć rozmawiać.',
            'action' => 'Potwierdź adres e-mail',
            'expires' => 'Link wygaśnie za :count min.',
            'ignore' => 'Jeśli to nie Ty zakładasz konto, zignoruj tę wiadomość.',
        ],
    ],
    'language' => 'Język',
    'back' => 'Wróć do logowania',
    'show_password' => 'Pokaż hasło',
    'logout' => 'Wyloguj się',
    'fields' => [
        'name' => 'Imię',
        'email' => 'Adres e-mail',
        'password' => 'Hasło',
        'new_password' => 'Nowe hasło',
        'password_confirmation' => 'Potwierdź hasło',
    ],
    'errors' => [
        'failed' => 'Nieprawidłowy adres e-mail lub hasło.',
        'throttle' => 'Zbyt wiele prób. Spróbuj ponownie za :seconds s.',
        'reset' => 'Link do zmiany hasła jest nieprawidłowy lub wygasł.',
    ],
    'validation' => [
        'required' => 'Wypełnij pole „:attribute”.',
        'string' => 'Pole „:attribute” musi zawierać tekst.',
        'email' => 'Podaj prawidłowy adres e-mail.',
        'max' => [
            'string' => 'Maksymalna liczba znaków w polu „:attribute” to :max.',
        ],
        'min' => [
            'string' => 'Minimalna liczba znaków w polu „:attribute” to :min.',
        ],
        'confirmed' => 'Hasła nie są takie same.',
        'unique' => 'Wartość pola „:attribute” jest już zarejestrowana.',
    ],
    'attributes' => [
        'name' => 'imię',
        'email' => 'adres e-mail',
        'password' => 'hasło',
        'token' => 'link do zmiany hasła',
    ],
    'mail' => [
        'subject' => 'Zmień hasło do konta',
        'greeting' => 'Cześć, :name!',
        'intro' => 'Otrzymaliśmy prośbę o zmianę hasła do Twojego konta.',
        'action' => 'Zmień hasło',
        'expires' => 'Link jest jednorazowy i wygaśnie za :count min.',
        'ignore' => 'Jeśli to nie Ty prosisz o zmianę hasła, zignoruj tę wiadomość.',
    ],
];
