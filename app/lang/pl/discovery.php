<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Nie pozwalaj znaleźć mnie po numerze telefonu',
            'description' => 'Domyślnie włączone: numerów nie można tu zweryfikować, bo nie wysyłamy SMS-ów. Wyłącz, aby można było Cię znaleźć po pełnym numerze. Numer podany na dwóch kontach nie znajduje żadnego.',
        ],
        'hide_email' => [
            'label' => 'Nie pozwalaj znaleźć mnie po adresie e-mail',
            'description' => 'Gdy włączone, wyszukanie pełnego adresu Cię nie znajdzie. Imię i nazwa użytkownika nadal działają. Logowanie i reset hasła bez zmian.',
        ],
    ],
    'phone' => [
        'label' => 'Numer telefonu',
        'hint' => 'Opcjonalnie. Zacznij od + i numeru kierunkowego kraju (:code). Inni go nie widzą. Zapisz puste pole, aby usunąć.',
        'format' => 'Wpisz pełny numer, zaczynając od + i numeru kierunkowego kraju.',
        'too_many' => 'Zbyt często zmieniano numer. Spróbuj jutro.',
        'save' => 'Zapisz numer',
        'saved' => 'Zapisano numer telefonu.',
        'removed' => 'Usunięto numer telefonu.',
    ],
];
