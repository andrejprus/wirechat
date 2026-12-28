<?php

return [
    'labels' => [
        'draft' => 'Wersja robocza',
        'heading' => 'Czaty',
        'no_conversations_yet' => 'Nie masz jeszcze żadnych czatów. Rozpocznij nowy czat, kiedy zechcesz.',
        'no_conversations_found' => 'Nie znaleziono czatów.',
        'you' => 'Ty',
        'attachment' => 'Załącznik',
        'now' => 'Teraz',
        'load_more' => 'Wczytaj więcej',
    ],
    'inputs' => [
        'search' => [
            'label' => 'Szukaj czatów',
            'placeholder' => 'Szukaj',
        ],
    ],
    'requests' => [
        'heading' => 'Prośby o rozmowę',
        'actions' => [
            'open' => [
                'label' => 'Prośby',
            ],
            'close' => [
                'label' => 'Zamknij prośby',
            ],
        ],
        'labels' => [
            'description' => 'Przejrzyj otrzymane prośby i sprawdź stan wysłanych.',
            'incoming' => 'Otrzymane',
            'outgoing' => 'Wysłane',
            'pending' => 'Oczekuje',
            'no_message' => 'Brak wiadomości',
            'empty_state' => 'Nie masz teraz aktywnych próśb o rozmowę.',
            'incoming_empty_state' => 'Nie masz teraz żadnych przychodzących próśb o rozmowę.',
            'outgoing_empty_state' => 'Żadna z Twoich wysłanych próśb o rozmowę nie jest teraz aktywna.',
        ],
    ],
    'settings' => [
        'search' => [
            'placeholder' => 'Szukaj w ustawieniach',
            'empty' => 'Nie znaleziono ustawień',
            'clear' => 'Wyczyść wyszukiwanie',
        ],
        'edit_profile' => 'Edytuj profil',
        'appearance' => [
            'heading' => 'Wygląd',
            'system' => 'Systemowy',
            'light' => 'Jasny',
            'dark' => 'Ciemny',
        ],
        'heading' => 'Ustawienia',
        'actions' => [
            'open' => [
                'label' => 'Ustawienia',
            ],
            'close' => [
                'label' => 'Zamknij ustawienia',
            ],
            'back' => [
                'label' => 'Wstecz',
            ],
        ],
        'labels' => [
            'profile' => 'Profil',
        ],
        'general' => [
            'heading' => 'Ogólne',
            'profile' => [
                'description' => 'Twój profil w aplikacji :app.',
            ],
        ],
        'options' => [
            'chat_list' => [
                'label' => 'Lista czatów',
                'description' => 'Czaty bez odpowiedzi, automatyczne archiwum',
            ],
            'notifications' => [
                'label' => 'Powiadomienia',
                'description' => 'Wiadomości, grupy, podgląd, dźwięk',
            ],
            'security_privacy' => [
                'label' => 'Bezpieczeństwo i prywatność',
                'description' => 'Grupy, potwierdzenia odczytu',
            ],
        ],
        'chat_list' => [
            'heading' => 'Lista czatów',
            'waiting' => [
                'label' => 'Przywracaj czaty bez odpowiedzi na górę',
                'description' => 'Czat wraca na górę, gdy ostatnia wiadomość nie jest twoja i tak długo nie odpowiadasz. Grupy tylko po wzmiance, cytacie lub prośbie o odpowiedź.',
                'off' => 'Wyłączone',
                '1h' => 'Po 1 godzinie',
                '4h' => 'Po 4 godzinach',
                '24h' => 'Po 24 godzinach',
                '3d' => 'Po 3 dniach',
            ],
            'archive' => [
                'label' => 'Archiwizuj nieaktywne czaty',
                'description' => 'Czaty bez nowych wiadomości trafiają do archiwum. Nieprzeczytane i bez odpowiedzi, wersje robocze i czaty z zapisanymi wiadomościami zostają.',
                'off' => 'Wyłączone',
                '7d' => 'Po 7 dniach',
                '30d' => 'Po 30 dniach',
                '3m' => 'Po 3 miesiącach',
                '6m' => 'Po 6 miesiącach',
            ],
        ],
        'notifications' => [
            'heading' => 'Powiadomienia',
            'description' => 'Wybierz, jak aplikacja :app ma Cię powiadamiać o nowej aktywności.',
            'options' => [
                'enabled' => [
                    'label' => 'Zezwalaj na powiadomienia',
                    'description' => 'Pokazuj powiadomienia o nowych wiadomościach.',
                ],
                'messages' => [
                    'label' => 'Wiadomości',
                    'description' => 'Powiadamiaj o nowych wiadomościach prywatnych.',
                ],
                'groups' => [
                    'label' => 'Grupy',
                    'description' => 'Powiadamiaj o nowej aktywności w grupach.',
                ],
                'sound' => [
                    'label' => 'Dźwięk',
                    'description' => 'Odtwarzaj dźwięk i włączaj wibracje przy nowych powiadomieniach.',
                ],
            ],
            'allow_browser' => 'Zezwól na powiadomienia w tej przeglądarce',
            'blocked_browser' => 'Powiadomienia są zablokowane. Zezwól na nie dla tej witryny w ustawieniach przeglądarki.',
            'install_to_notify' => 'Aby otrzymywać powiadomienia, dodaj aplikację do ekranu początkowego i otwórz ją stamtąd.',
            'content' => [
                'label' => 'Co pokazują powiadomienia',
                'description' => 'Dotyczy też zablokowanego ekranu.',
                'name_text' => 'Imię i treść',
                'name' => 'Tylko imię',
                'count' => 'Tylko liczbę wiadomości',
                'generic' => 'Tylko „Nowa wiadomość”',
                'hidden' => 'Ukrywaj na zablokowanym ekranie',
                'hidden_hint' => 'Aplikacja na Androida nie pokazuje ich na zablokowanym ekranie; przeglądarka w telefonie nie pokazuje ich wcale.',
                'new_messages' => 'Nowe wiadomości: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Nowa wiadomość',
                'private_body' => 'Masz wiadomość od użytkownika :sender',
                'group_body' => 'Nowa wiadomość od użytkownika :sender',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Bezpieczeństwo i prywatność',
            'description' => 'Zdecyduj, w jaki sposób inni użytkownicy mogą się z Tobą kontaktować.',
            'options' => [
                'groups' => [
                    'label' => 'Grupy',
                    'description' => 'Zdecyduj, kto może dodawać Cię do grup.',
                ],
            ],
            'groups' => [
                'heading' => 'Grupy',
                'options' => [
                    'add_me' => [
                        'label' => 'Zezwalaj innym na dodawanie mnie do grup',
                        'description' => 'Po wyłączeniu tej opcji inni użytkownicy aplikacji :app nie znajdą Cię przy wyszukiwaniu nowych członków grup i nie będą mogli Cię do nich dodać.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Potwierdzenia odczytu',
                'options' => [
                    'share' => [
                        'label' => 'Udostępniaj czas ostatniego odczytu',
                        'description' => 'Po wyłączeniu tej opcji aplikacja :app nie będzie wysyłać innym informacji o tym, kiedy ostatnio odczytano czat na Twoim koncie. Twoje liczniki nieprzeczytanych wiadomości nadal będą działać.',
                    ],
                ],
            ],
            'typing_indicator' => [
                'heading' => 'Wskaźnik pisania',
                'options' => [
                    'share' => [
                        'label' => 'Pokazuj, gdy piszę',
                        'description' => 'Po wyłączeniu inni nie widzą, że piszesz, nagrywasz lub przesyłasz plik. Ty nadal widzisz, gdy oni to robią.',
                    ],
                ],
            ],
        ],
    ],
    'actions' => [
        'new_group' => [
            'label' => 'Nowa grupa',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Wymaga odpowiedzi',
        'mark' => 'Poproś o odpowiedź',
        'unmark' => 'Usuń oznaczenie odpowiedzi',
        'owed' => 'Czeka na Twoją odpowiedź',
    ],

    'waiting' => [
        'marker' => 'Czeka na twoją odpowiedź',
    ],
];
