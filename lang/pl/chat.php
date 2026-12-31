<?php

return [

    'labels' => [
        'tampered' => 'Nie można wyświetlić tej wiadomości: nie przeszła kontroli bezpieczeństwa.',
        'self_read_only' => 'Zapisane wiadomości to magazyn: przekaż tu wiadomości, które chcesz zachować.',
        'writing_unavailable' => 'W tym widoku nie można jeszcze pisać.',
        'only_admins_can_send' => 'Tylko administratorzy mogą wysyłać wiadomości',
        'video_unsupported' => 'Twoja przeglądarka nie obsługuje wideo HTML5.',
        'validation_error' => 'Błąd walidacji: :error',
        'upload_failed' => 'Nie udało się przesłać pliku.',
        'this_app' => 'ta aplikacja',
        'edited' => 'edytowano',
        'message_actions' => 'Opcje wiadomości',
        'you_replied_to_yourself' => 'Twoja odpowiedź na własną wiadomość',
        'participant_replied_to_you' => ':sender odpowiada na Twoją wiadomość',
        'participant_replied_to_themself' => ':sender odpowiada na własną wiadomość',
        'participant_replied_other_participant' => ':sender odpowiada na wiadomość użytkownika :receiver',
        'you' => 'Ty',
        'user' => 'Użytkownik',
        'replying_to' => 'Odpowiadasz na wiadomość użytkownika :participant',
        'replying_to_yourself' => 'Odpowiadasz na własną wiadomość',
        'attachment' => 'Załącznik',
    ],
    'inputs' => [
        'message' => [
            'label' => 'Wiadomość',
            'placeholder' => 'Wiadomość',
        ],
        'media' => [
            'label' => 'Multimedia',
            'placeholder' => 'Multimedia',
        ],
        'files' => [
            'label' => 'Pliki',
            'placeholder' => 'Pliki',
        ],
    ],
    'message_groups' => [
        'today' => 'Dzisiaj',
        'yesterday' => 'Wczoraj',
    ],
    'date_formats' => [
        'date' => 'd.m.Y',
        'date_time' => 'd.m.Y H:i',
    ],
    'emoji_picker' => [
        'categoriesLabel' => 'Kategorie',
        'emojiUnsupportedMessage' => 'Twoja przeglądarka nie obsługuje kolorowych emoji.',
        'favoritesLabel' => 'Ulubione',
        'loadingMessage' => 'Wczytywanie…',
        'networkErrorMessage' => 'Nie udało się wczytać emoji.',
        'regionLabel' => 'Wybór emoji',
        'searchDescription' => 'Gdy pojawią się wyniki wyszukiwania, użyj strzałek w górę i w dół, a wybór zatwierdź klawiszem Enter.',
        'searchLabel' => 'Szukaj',
        'searchResultsLabel' => 'Wyniki wyszukiwania',
        'skinToneDescription' => 'Po rozwinięciu listy użyj strzałek w górę i w dół, a wybór zatwierdź klawiszem Enter.',
        'skinToneLabel' => 'Wybierz odcień skóry (obecny: {skinTone})',
        'skinTonesLabel' => 'Odcienie skóry',
        'skinTones' => [
            'Domyślny',
            'Jasny',
            'Średniojasny',
            'Średni',
            'Średniociemny',
            'Ciemny',
        ],
        'categories' => [
            'custom' => 'Niestandardowe',
            'smileys-emotion' => 'Buźki i emotikony',
            'people-body' => 'Ludzie i ciało',
            'animals-nature' => 'Zwierzęta i przyroda',
            'food-drink' => 'Jedzenie i napoje',
            'travel-places' => 'Podróże i miejsca',
            'activities' => 'Aktywności',
            'objects' => 'Przedmioty',
            'symbols' => 'Symbole',
            'flags' => 'Flagi',
        ],
    ],
    'actions' => [
        'copy_message' => [
            'label' => 'Kopiuj',
            'success_message' => 'Skopiowano wiadomość',
            'prompt' => 'Kopiuj wiadomość',
        ],
        'download_attachment' => [
            'label' => 'Pobierz',
        ],
        'edit_message' => [
            'label' => 'Edytuj',
            'heading' => 'Edytuj wiadomość',
            'save' => 'Zapisz',
            'cancel' => 'Anuluj',
        ],
        'react' => [
            'label' => 'Zareaguj za pomocą :emoji',
        ],
        'open_group_info' => [
            'label' => 'Informacje o grupie',
        ],
        'open_chat_info' => [
            'label' => 'Informacje o czacie',
        ],
        'close_chat' => [
            'label' => 'Zamknij czat',
        ],
        'clear_chat' => [
            'label' => 'Wyczyść historię czatu',
            'confirmation_message' => 'Czy na pewno chcesz wyczyścić historię czatu? Zniknie ona tylko u Ciebie. Pozostali uczestnicy nadal będą ją widzieć.',
        ],
        'delete_chat' => [
            'label' => 'Usuń czat',
            'confirmation_message' => 'Czy na pewno chcesz usunąć ten czat? Zniknie on tylko u Ciebie. Pozostali uczestnicy nadal będą go widzieć.',
        ],
        'delete_for_everyone' => [
            'label' => 'Usuń u wszystkich',
            'confirmation_message' => 'Na pewno?',
        ],
        'delete_for_me' => [
            'label' => 'Usuń u mnie',
            'confirmation_message' => 'Na pewno?',
        ],
        'delete_message' => [
            'label' => 'Usuń',
            'heading' => 'Usunąć wiadomość?',
            'heading_many' => 'Usunąć zaznaczone wiadomości?',
            'also_for' => 'Usuń także u użytkownika :name',
            'cancel' => 'Anuluj',
            'confirm' => 'Usuń',
            'deleted_quote' => 'Wiadomość usunięta',
        ],
        'forward' => [
            'label' => 'Przekaż',
            'select' => 'Zaznacz',
            'from' => 'Przekazane od',
            'heading' => 'Przekaż wiadomości (:count)',
            'search' => 'Szukaj czatów i osób',
            'saved' => 'Zapisane wiadomości',
            'hide_name' => 'Ukryj nazwę nadawcy',
            'hide_captions' => 'Ukryj podpisy',
            'comment' => 'Dodaj komentarz',
            'send' => 'Wyślij',
            'sent' => 'Przekazano. Czaty: :count',
            'file_failed' => 'Nie przekazano: ten serwer nie mógł przetworzyć jednego z plików.',
            'cancel' => 'Anuluj',
            'selected' => 'Zaznaczone:',
        ],
        'quote' => [
            'label' => 'Cytuj',
            'heading' => 'Zaznacz fragment do zacytowania',
            'confirm' => 'Cytuj zaznaczone',
            'cancel' => 'Anuluj',
            'jump' => 'Pokaż cytowaną wiadomość',
        ],
        'reply' => [
            'label' => 'Odpowiedz',
        ],
        'exit_group' => [
            'label' => 'Opuść grupę',
            'confirmation_message' => 'Czy na pewno chcesz opuścić tę grupę?',
        ],
        'upload_file' => [
            'label' => 'Plik',
        ],
        'upload_media' => [
            'label' => 'Zdjęcia i filmy',
        ],
    ],
    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Nie można opuścić czatu ze sobą ani czatu prywatnego.',
        'owner_cannot_exit_conversation' => 'Właściciel nie może opuścić czatu.',
        'rate_limit' => 'Zbyt wiele prób. Odczekaj chwilę.',
        'conversation_not_found' => 'Nie znaleziono czatu.',
        'conversation_id_required' => 'Wymagany jest identyfikator czatu.',
        'invalid_conversation_input' => 'Nieprawidłowe dane czatu.',
        'replies_unavailable' => 'W tym czacie nie można wysyłać wiadomości.',
    ],
    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Załącznik będzie widoczny po zaakceptowaniu prośby.',
            'heading' => 'Prośba o rozmowę',
            'description' => 'Otwórz czat i zaakceptuj prośbę, aby odpowiedzieć.',
            'outgoing_notice' => 'Prośba o rozmowę nadal czeka na akceptację. Odbiorca może przeczytać wiadomości, zanim dołączy do czatu.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Akceptuj',
            ],
            'dismiss' => [
                'label' => 'Odrzuć',
            ],
        ],
        'messages' => [
            'accepted' => 'Zaakceptowano prośbę o rozmowę.',
            'dismissed' => 'Odrzucono prośbę o rozmowę.',
            'accept_required' => 'Zaakceptuj prośbę o rozmowę, aby wysyłać wiadomości.',
            'unavailable' => 'Nie możesz teraz wysłać tej osobie prośby o rozmowę.',
            'pending_limit' => 'Limit wiadomości przed zaakceptowaniem prośby wynosi :limit. Pozostało do wysłania: :remaining.',
            'some_not_sent' => 'Nie można teraz wysłać prośby o rozmowę. Liczba pominiętych odbiorców: :count.',
        ],
    ],
    'info' => [
        'heading' => [
            'label' => 'Informacje o czacie',
        ],
        'actions' => [
            'message' => ['label' => 'Wiadomość'],
            'search' => ['label' => 'Szukaj'],
            'more' => ['label' => 'Więcej'],
            'delete_chat' => [
                'label' => 'Usuń czat',
                'confirmation_message' => 'Czy na pewno chcesz usunąć ten czat? Zniknie on tylko u Ciebie. Pozostali uczestnicy nadal będą go widzieć.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Dozwolone są tylko czaty prywatne i czaty ze sobą.',
        ],
    ],
    'group' => [
        'verified' => 'Zweryfikowana grupa',
        'announcement' => 'Ogłoszenie',
        'invite_message' => [
            'labels' => [
                'type' => 'Zaproszenie do czatu grupowego',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Zobacz grupę',
                ],
            ],
        ],
        'info' => [
            'heading' => [
                'label' => 'Informacje o grupie',
            ],
            'labels' => [
                'members' => 'Członkowie',
                'add_description' => 'Dodaj opis grupy',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Nazwa grupy',
                    'placeholder' => 'Wpisz nazwę',
                ],
                'description' => [
                    'label' => 'Opis',
                    'placeholder' => 'Opcjonalnie',
                ],
                'photo' => [
                    'label' => 'Zdjęcie',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Czy na pewno chcesz usunąć zdjęcie?',
                ],
                'delete_group' => [
                    'label' => 'Usuń grupę',
                    'confirmation_message' => 'Czy na pewno chcesz usunąć tę grupę?',
                    'helper_text' => 'Aby usunąć grupę, najpierw usuń z niej wszystkich członków.',
                ],
                'add_members' => [
                    'label' => 'Dodaj członków',
                ],
                'group_permissions' => [
                    'label' => 'Uprawnienia grupy',
                ],
                'invite_via_link' => [
                    'label' => 'Zaproś przez link do grupy',
                ],
                'exit_group' => [
                    'label' => 'Opuść grupę',
                    'confirmation_message' => 'Czy na pewno chcesz opuścić tę grupę?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Nie masz uprawnień do edycji tej grupy.',
                'invalid_conversation_type_error' => 'Dozwolone są tylko czaty grupowe.',
            ],
        ],
        'members' => [
            'heading' => [
                'label' => 'Członkowie',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Szukaj',
                    'placeholder' => 'Szukaj członków',
                ],
            ],
            'labels' => [
                'members' => 'Członkowie',
                'owner' => 'Właściciel',
                'admin' => 'Administrator',
                'no_members_found' => 'Nie znaleziono członków',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Napisz do siebie',
                ],
                'send_message_to_member' => [
                    'label' => 'Napisz do użytkownika :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Odbierz uprawnienia administratora',
                    'confirmation_message' => 'Czy na pewno chcesz odebrać uprawnienia administratora osobie :member?',
                ],
                'make_admin' => [
                    'label' => 'Nadaj uprawnienia administratora',
                    'confirmation_message' => 'Czy na pewno chcesz nadać uprawnienia administratora osobie :member?',
                ],
                'remove_from_group' => [
                    'label' => 'Usuń',
                    'confirmation_message' => 'Czy na pewno chcesz usunąć osobę :member z tej grupy?',
                ],
                'block_member' => [
                    'label' => 'Zablokuj członka',
                    'confirmation_message' => 'Czy na pewno chcesz zablokować osobę :member w tej grupie?',
                ],
                'ban_member' => [
                    'label' => 'Zablokuj członka',
                    'confirmation_message' => 'Czy na pewno chcesz zablokować osobę :member w tej grupie?',
                ],
                'past_members' => [
                    'label' => 'Byli członkowie',
                ],
                'blocked_members' => [
                    'label' => 'Zablokowani członkowie',
                ],
                'banned_members' => [
                    'label' => 'Zablokowani członkowie',
                ],
                'load_more' => [
                    'label' => 'Wczytaj więcej',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Dozwolone są tylko czaty grupowe.',
            ],
        ],
        'add_members' => [
            'heading' => [
                'label' => 'Dodaj członków',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Szukaj',
                    'placeholder' => 'Szukaj',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Zapisz',
                ],
                'invite_via_link' => [
                    'label' => 'Zaproś do grupy przez link',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Dozwolone są tylko czaty grupowe.',
                'members_limit_error' => 'Maksymalna liczba członków to :count.',
                'member_already_exists' => 'Ta osoba jest już w grupie.',
                'member_blocked' => 'Ta osoba jest zablokowana w tej grupie.',
                'group_add_privacy_denied' => 'Ustawienia prywatności użytkownika :member nie pozwalają na dodawanie go do grup.',
                'group_add_contacts_only' => 'Nie możesz dodać tej osoby, bo nie masz jeszcze czatu z użytkownikiem :member.',
                'group_add_contacts_only_invite' => 'Nie możesz dodać tej osoby, bo nie masz jeszcze czatu z użytkownikiem :member. Wyślij jej link z zaproszeniem do grupy.',
                'contacts_only_hint' => 'Możesz dodawać tylko osoby, z którymi już rozmawiasz.',
                'contacts_only_hint_invite' => 'Możesz dodawać tylko osoby, z którymi już rozmawiasz. Pozostali mogą dołączyć przez link z zaproszeniem.',
                'contacts_only_hint_after_create' => 'Możesz dodawać tylko osoby, z którymi już rozmawiasz. Utwórz grupę, a następnie udostępnij innym link z zaproszeniem.',
                'contacts_only_label' => 'Brak wspólnego czatu',
            ],
        ],
        'permissions' => [
            'heading' => [
                'label' => 'Uprawnienia',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Szukaj',
                    'placeholder' => 'Szukaj',
                ],
            ],
            'labels' => [
                'members_can' => 'Członkowie mogą',
                'admins_can' => 'Administratorzy mogą',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Edytować informacje o grupie',
                    'helper_text' => 'Obejmuje to nazwę, ikonę i opis',
                ],
                'send_messages' => [
                    'label' => 'Wysyłać wiadomości',
                ],
                'add_other_members' => [
                    'label' => 'Dodawać innych członków',
                ],
                'invite_others_via_link' => [
                    'label' => 'Zapraszać innych przez link',
                    'helper_text' => 'Zezwól członkom na kopiowanie i wysyłanie głównego linku z zaproszeniem do grupy',
                ],
                'admin_approval' => [
                    'label' => 'Zatwierdzać nowych członków',
                    'helper_text' => 'Wymagaj zgody administratora na dołączenie przez link z zaproszeniem',
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Linki z zaproszeniami',
            ],
            'labels' => [
                'description' => 'Każda osoba z kontem może otworzyć jeden z tych linków i dołączyć do grupy zgodnie z jej ustawieniami dostępu.',
                'primary_link' => 'Główny link',
                'admin_approval_enabled' => 'Dołączenie do tej grupy wymaga zgody administratora.',
                'admin_approval_disabled' => 'Dołączenie do tej grupy nie wymaga zgody administratora.',
                'primary_link_usage_empty' => 'Nikt jeszcze nie dołączył',
                'primary_link_usage_limited' => 'Użycia: :usages / :limit',
                'primary_link_usage_total' => 'Liczba dołączeń: :usages',
                'group_access' => 'Dostęp do grupy',
                'group_access_requires_approval' => 'Osoby, które otworzą te linki, muszą uzyskać zgodę administratora, aby dołączyć.',
                'group_access_open' => 'Osoby, które otworzą te linki, mogą dołączyć od razu.',
                'join_requests' => 'Prośby o dołączenie',
                'join_requests_helper' => 'Sprawdź, kto chce dołączyć do tej grupy.',
                'additional_links' => 'Dodatkowe linki',
                'additional_links_helper' => 'Utwórz dodatkowe linki z zaproszeniami i ustal dla każdego termin ważności oraz limit użyć.',
                'additional_link_usage_limited' => 'Użycia: :usages / :limit',
                'additional_link_usage_total' => 'Liczba użyć: :usages',
                'additional_link_expires' => 'Wygasa :time',
                'additional_link_never_expires' => 'Nie wygasa',
                'additional_links_empty' => 'Nie ma jeszcze dodatkowych linków. Utwórz link na potrzeby akcji promocyjnej, tymczasowego zaproszenia lub prywatnego naboru do grupy.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Uprawnienia grupy',
                ],
                'send_via_chat' => [
                    'label' => 'Wyślij link na czacie',
                ],
                'copy_link' => [
                    'label' => 'Kopiuj link',
                ],
                'reset_link' => [
                    'label' => 'Zresetuj link',
                ],
                'create_new_link' => [
                    'label' => 'Utwórz nowy link',
                ],
                'load_more' => [
                    'label' => 'Wczytaj więcej',
                ],
            ],
            'messages' => [
                'copied_success' => 'Skopiowano link z zaproszeniem.',
                'copy_prompt' => 'Skopiuj ten link',
                'reset_success' => 'Zresetowano link z zaproszeniem do grupy.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Nowy link z zaproszeniem',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Nazwa linku (opcjonalna)',
                        'helper_text' => 'Tę nazwę widzą tylko administratorzy.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Okres ważności linku',
                    ],
                    'usage' => [
                        'label' => 'Limit dołączeń',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 godzina',
                        '1_day' => '1 dzień',
                        '1_week' => '1 tydzień',
                        'never' => 'Nigdy',
                    ],
                    'usage' => [
                        'unlimited' => 'Bez limitu',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Nadal obowiązują ustawienia dostępu do grupy. Do grup publicznych można dołączyć od razu. W grupach prywatnych lub wymagających zatwierdzenia zostanie wysłana prośba o dołączenie.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Utwórz link',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Utworzono link z zaproszeniem.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Link z zaproszeniem',
                ],
                'labels' => [
                    'link' => 'Link',
                    'created_by' => 'Autor linku',
                    'unknown' => 'Nieznany',
                    'uses' => 'Użycia',
                    'limit' => 'Limit',
                    'unlimited' => 'Bez limitu',
                    'expires' => 'Wygasa',
                    'never' => 'Nigdy',
                    'keep_current' => 'Bez zmian: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Edytuj link',
                    ],
                    'save' => [
                        'label' => 'Zapisz zmiany',
                    ],
                    'copy_link' => [
                        'label' => 'Kopiuj link',
                    ],
                    'share_link' => [
                        'label' => 'Udostępnij link',
                    ],
                    'revoke' => [
                        'label' => 'Unieważnij link',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Zaktualizowano link zapraszający.',
                    'limit_too_low' => 'Wybierz limit większy niż dotychczasowa liczba użyć (:count).',
                    'copied_success' => 'Skopiowano link z zaproszeniem.',
                    'copy_prompt' => 'Skopiuj ten link',
                    'revoke_confirmation' => 'Czy na pewno chcesz unieważnić ten link z zaproszeniem?',
                    'revoked_success' => 'Unieważniono link z zaproszeniem.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Wyślij link z zaproszeniem',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Szukaj użytkowników',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Wyślij',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Dołącz do grupy „:group” przez ten link: :url',
                    'unavailable_left' => 'Po opuszczeniu tej grupy użytkownik :member musi osobiście otworzyć link z zaproszeniem, aby wrócić.',
                    'unavailable_removed' => 'Nie można wysłać linku z zaproszeniem osobie :member, ponieważ usunięto ją z tej grupy.',
                    'unavailable_blocked' => 'Nie można wysłać linku z zaproszeniem osobie :member, ponieważ jest zablokowana w tej grupie.',
                    'sent_success' => 'Wysłano link z zaproszeniem. Liczba czatów: :count.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Masz zaproszenie do grupy',
                    'group_fallback' => 'Grupa',
                    'invite_title' => 'Zaproszenie do czatu grupowego',
                    'members_count' => 'Liczba członków: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Anuluj',
                    ],
                    'continue' => [
                        'label' => 'Kontynuuj',
                    ],
                    'join_group' => [
                        'label' => 'Dołącz do grupy',
                    ],
                    'request_to_join' => [
                        'label' => 'Poproś o dołączenie',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Masz zaproszenie do tej grupy w aplikacji :app.',
                    'join_directly' => 'Za pomocą tego linku możesz od razu dołączyć do grupy.',
                    'request_required' => 'Nowi członkowie mogą dołączyć do grupy po zatwierdzeniu przez administratora.',
                    'request_pending' => 'Twoja prośba o dołączenie czeka na zatwierdzenie przez administratora.',
                    'request_submitted' => 'Twoja prośba o dołączenie została wysłana do administratorów grupy.',
                    'join_blocked' => 'Nie możesz teraz dołączyć do tej grupy przez ten link.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Prośby o dołączenie',
                ],
                'labels' => [
                    'description' => 'Przejrzyj i rozpatrz prośby o dołączenie do tej grupy wysłane przez link z zaproszeniem.',
                    'review' => 'Sprawdź',
                    'summary' => 'prośbę o dołączenie|prośby o dołączenie|próśb o dołączenie',
                    'unknown_user' => 'Nieznany użytkownik',
                    'requested_at' => 'Prośba wysłana :time',
                    'via_invite_link' => 'przez link z zaproszeniem',
                    'empty_state' => 'Nie ma oczekujących próśb o dołączenie.',
                    'count' => ':count prośba o dołączenie|:count prośby o dołączenie|:count próśb o dołączenie',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Dodaj do grupy',
                    ],
                    'approve_all' => [
                        'label' => 'Akceptuj wszystkie',
                        'confirmation_message' => 'Czy na pewno chcesz zaakceptować wszystkie oczekujące prośby o dołączenie?',
                    ],
                    'dismiss' => [
                        'label' => 'Odrzuć',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Ukryj baner próśb o dołączenie',
                    ],
                    'dismiss_all' => [
                        'label' => 'Odrzuć wszystkie',
                        'confirmation_message' => 'Czy na pewno chcesz odrzucić wszystkie oczekujące prośby o dołączenie?',
                    ],
                    'load_more' => [
                        'label' => 'Wczytaj więcej',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Liczba niezatwierdzonych próśb: :count. Grupa jest pełna lub link z zaproszeniem jest już nieaktywny.',
                    'invite_inactive' => 'Nie można zatwierdzić prośby, ponieważ link z zaproszeniem jest już nieaktywny.',
                    'approved_success' => 'Zatwierdzono prośbę o dołączenie.',
                    'approved_all_success' => 'Zatwierdzono :count prośbę o dołączenie.|Zatwierdzono :count prośby o dołączenie.|Zatwierdzono :count próśb o dołączenie.',
                    'dismissed_success' => 'Odrzucono prośbę o dołączenie.',
                    'dismissed_all_success' => 'Odrzucono :count prośbę o dołączenie.|Odrzucono :count prośby o dołączenie.|Odrzucono :count próśb o dołączenie.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Dołącz do grupy',
                ],
                'labels' => [
                    'default_group_name' => 'Grupa',
                    'members_count' => ':count członek|:count członków|:count członków',
                    'more_members' => 'Jeszcze :count osoba|Jeszcze :count osoby|Jeszcze :count osób',
                    'already_member' => 'Należysz już do tej grupy.',
                    'join_blocked' => 'Nie możesz teraz dołączyć do tej grupy z tym zaproszeniem.',
                    'pending_review' => 'Twoja prośba o dołączenie już czeka na rozpatrzenie przez administratora.',
                    'requires_approval' => 'Nowi członkowie mogą dołączyć do grupy po zatwierdzeniu przez administratora.',
                    'open_access' => 'Możesz od razu dołączyć do tej grupy.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Anuluj',
                    ],
                    'open_group' => [
                        'label' => 'Otwórz grupę',
                    ],
                    'request_pending' => [
                        'label' => 'Prośba oczekuje',
                    ],
                    'request_to_join' => [
                        'label' => 'Poproś o dołączenie',
                    ],
                    'join_group' => [
                        'label' => 'Dołącz do grupy',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Ten link z zaproszeniem jest już nieaktywny.',
                    'join_blocked' => 'Nie możesz teraz dołączyć do tej grupy z tym zaproszeniem.',
                    'pending_request' => 'Twoja prośba o dołączenie już czeka na rozpatrzenie.',
                    'request_sent' => 'Wysłano administratorom Twoją prośbę o dołączenie.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Byli członkowie',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Szukaj byłych członków',
                ],
            ],
            'labels' => [
                'no_results' => 'Nie znaleziono byłych członków',
                'reason_left' => 'Opuszczenie grupy',
                'reason_removed' => 'Usunięcie przez administratora',
                'reason_blocked' => 'Blokada przez administratora',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Zablokowani członkowie',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Szukaj zablokowanych członków',
                ],
            ],
            'labels' => [
                'no_results' => 'Nie znaleziono zablokowanych członków',
                'helper' => 'Zablokowani członkowie mogą wrócić do grupy dopiero po zdjęciu blokady.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Zdejmij blokadę',
                    'confirmation_message' => 'Czy na pewno chcesz odblokować osobę :member?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member może ponownie dołączyć do grupy przez link z zaproszeniem.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Zablokowani członkowie',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Szukaj zablokowanych członków',
                ],
            ],
            'labels' => [
                'no_results' => 'Nie znaleziono zablokowanych członków',
                'helper' => 'Zablokowani członkowie mogą wrócić do grupy dopiero po zdjęciu blokady.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Zdejmij blokadę',
                    'confirmation_message' => 'Czy na pewno chcesz odblokować osobę :member?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member może ponownie dołączyć do grupy przez link z zaproszeniem.',
            ],
        ],
    ],
    'accessibility' => [
        'loading' => 'Wczytywanie…',
        'unread_count' => 'Liczba nieprzeczytanych wiadomości',
        'unread_dot' => 'Wskaźnik nieprzeczytanych wiadomości',
        'disappearing' => 'Znikające wiadomości',
        'close' => 'Zamknij',
        'back' => 'Wstecz',
        'message' => 'Wiadomość',
        'chat_options' => 'Opcje czatu',
        'more_options' => 'Więcej opcji',
        'new_chat' => 'Nowy czat',
        'home' => 'Strona główna',
        'emoji' => 'Emoji',
        'attach' => 'Załącz',
        'send' => 'Wyślij',
        'send_like' => 'Wyślij polubienie',
        'remove_upload' => 'Usuń plik :file',
        'cancel_reply' => 'Anuluj odpowiedź',
        'play' => 'Odtwórz',
        'pause' => 'Wstrzymaj',
        'mute' => 'Wycisz',
        'download' => 'Pobierz plik :file',
        'add_media' => 'Dodaj zdjęcia i filmy',
        'add_files' => 'Dodaj pliki',
        'group_photo' => 'Zdjęcie grupy',
        'delete_photo' => 'Usuń zdjęcie',
        'edit_group_name' => 'Edytuj nazwę grupy',
        'save_group_name' => 'Zapisz nazwę grupy',
        'edit_description' => 'Edytuj opis',
        'save_description' => 'Zapisz opis',
        'link_options' => 'Opcje linku',
        'link_name' => 'Nazwa linku',
        'remove_member' => 'Usuń osobę :member',
        'member_actions' => 'Opcje dla osoby :member',
        'search_conversations' => 'Szukaj czatów',
    ],

    'recording' => [
        'delete_question' => 'Usunąć to nagranie?',
        'keep' => 'Zachowaj',
        'voice_message' => 'Wiadomość głosowa',
        'video_message' => 'Wiadomość wideo',
        'record_voice' => 'Nagraj wiadomość głosową',
        'record_video' => 'Nagraj wiadomość wideo',
        'recorder' => 'Rejestrator',
        'starting' => 'Zezwól na dostęp, aby kontynuować…',
        'recording' => 'Nagrywanie',
        'paused' => 'Wstrzymano',
        'sending' => 'Wysyłanie…',
        'start' => 'Rozpocznij nagrywanie',
        'pause' => 'Wstrzymaj',
        'resume' => 'Wznów',
        'stop' => 'Zatrzymaj',
        'retake' => 'Nagraj ponownie',
        'delete' => 'Usuń',
        'send' => 'Wyślij',
        'preview' => 'Odsłuchaj lub obejrzyj przed wysłaniem',
        'live_preview' => 'Podgląd z kamery',
        'camera_label' => 'Kamera',
        'microphone_label' => 'Mikrofon',
        'camera' => 'Kamera :number',
        'microphone' => 'Mikrofon :number',
        'seek' => 'Przewijanie',
        'fullscreen' => 'Pełny ekran',
        'audio_unsupported' => 'Przeglądarka nie może odtworzyć tego dźwięku.',
        'denied' => 'Odmówiono dostępu do kamery lub mikrofonu. Zezwól na niego w ustawieniach przeglądarki.',
        'no_device' => 'Brak dostępnej kamery lub mikrofonu.',
        'unsupported' => 'Przeglądarka nie obsługuje nagrywania.',
        'insecure' => 'Nagrywanie wymaga bezpiecznego połączenia (HTTPS).',
        'failed' => 'Nie udało się wysłać nagrania. Spróbuj ponownie.',
        'too_large' => 'Film jest większy niż :size MB.',
        'too_long' => 'Film jest dłuższy niż :seconds s.',
        'unavailable' => 'Ten serwer nie może przyjmować wiadomości głosowych ani wideo.',
    ],

    'drop' => [
        'here' => 'Upuść tutaj pliki, aby je załączyć',
        'busy' => 'Poczekaj na zakończenie przesyłania.',
        'unavailable' => 'Nie można tu załączać plików.',
    ],
    'important' => [
        'mark' => 'Oznacz jako ważną',
        'unmark' => 'Usuń oznaczenie',
        'badge' => 'Ważne',
        'title' => 'Ważne wiadomości',
        'empty' => 'Tu pojawią się wiadomości oznaczone jako ważne. Widzisz je tylko Ty.',
        'more' => 'Pokaż więcej',
    ],

    'pins' => [
        'title' => 'Przypięta wiadomość',
        'pin' => 'Przypnij',
        'unpin' => 'Odepnij',
        'all' => 'Przypięte wiadomości',
        'close' => 'Zamknij',
        'unpin_all' => 'Odepnij wszystkie',
        'heading' => 'Przypiąć tę wiadomość?',
        'also_for' => 'Przypnij także dla :name',
        'cancel' => 'Anuluj',
        'you_pinned' => 'Przypinasz wiadomość',
        'pinned_by' => ':name przypina wiadomość',
        'line' => 'Przypięto wiadomość',
    ],

    'reactions' => [
        'more' => 'Więcej reakcji',
        'title' => 'Reakcje',
        'quick' => 'Reakcja po dwukrotnym dotknięciu',
        'change' => 'Zmień',
        'choose' => 'Wybierz reakcję po dwukrotnym dotknięciu',
        'off' => 'Wyłączona',
        'close' => 'Zamknij',
    ],

    'read_info' => [
        'today' => 'Przeczytano: dzisiaj o :time',
        'yesterday' => 'Przeczytano: wczoraj o :time',
        'on' => 'Przeczytano: :date o :time',
        'read' => 'Przeczytano',
        'seen_by' => 'Wyświetlili: :count',
    ],

    'search' => [
        'title' => 'Szukaj wiadomości',
        'placeholder' => 'Szukaj',
        'close' => 'Zamknij',
        'older' => 'Starszy wynik',
        'newer' => 'Nowszy wynik',
        'counter' => ':current z :total',
        'none' => 'Nic nie znaleziono',
        'from' => 'Od',
        'members' => 'Szukaj członków',
        'anyone' => 'Wszyscy',
        'calendar' => 'Przejdź do daty',
        'previous_month' => 'Poprzedni miesiąc',
        'next_month' => 'Następny miesiąc',
        'list' => 'Pokaż jako listę',
        'more' => 'Wczytaj więcej',
        'all' => 'Wszystko',
        'media' => 'Media',
        'files' => 'Pliki',
        'links' => 'Linki',
        'music' => 'Muzyka',
        'voice' => 'Głosowe',
        'shared' => 'Udostępnione media',
        'date' => 'Data',
        'show_in_chat' => 'Pokaż na czacie',
        'download' => 'Pobierz',
        'file_name' => 'Szukaj po nazwie pliku',
        'hint' => 'Pisz, aby przeszukać wiadomości',
    ],

    'calendar' => [
        'choose_month' => 'Wybierz miesiąc i rok',
        'previous_year' => 'Poprzedni rok',
        'next_year' => 'Następny rok',
        'clear' => 'Wyczyść datę',
    ],

    'chat_menu' => [
        'no_reply' => 'Odpowiedź niepotrzebna',
        'open' => 'Otwórz',
        'read' => 'Oznacz jako przeczytane',
        'unread' => 'Oznacz jako nieprzeczytane',
        'info' => 'Informacje',
        'cancel' => 'Anuluj',
    ],

    'mute' => [
        'mute' => 'Wycisz powiadomienia',
        'unmute' => 'Włącz powiadomienia',
        'muted' => 'Wyciszono',
        'mentions' => 'Wzmianki o tobie nadal powiadamiają.',
        'hour' => 'Na 1 godzinę',
        'hours' => 'Na 8 godzin',
        'week' => 'Na 1 tydzień',
        'forever' => 'Dopóki nie włączę',
    ],

    'history' => [
        'unread' => 'Nieprzeczytane wiadomości',
        'first_unread' => 'Pierwsza nieprzeczytana wiadomość',
        'latest' => 'Przejdź do najnowszych wiadomości',
        'latest_new' => 'Przejdź do najnowszych wiadomości (nowe: :count)',
    ],

    'reorder' => [
        'earlier' => 'Przenieś :file wcześniej',
        'later' => 'Przenieś :file później',
        'moved' => ':file: pozycja :position z :total',
    ],

    'next_unread' => [
        'pull' => 'Przeciągnij w górę, aby przejść do następnego nieprzeczytanego czatu',
        'release' => 'Puść, aby otworzyć następny czat',
        'none' => 'Brak innych nieprzeczytanych czatów',
    ],

    'mentions' => [
        'label' => 'Wspomnij o członku',
    ],
];
