<?php

return [
    'labels' => [
        'draft' => 'Kladde',
        'heading' => 'Chats',
        'no_conversations_yet' => 'Du har ingen samtaler endnu. Start en ny chat, når du har lyst.',
        'no_conversations_found' => 'Ingen samtaler fundet.',
        'you' => 'Du',
        'attachment' => 'Vedhæftet fil',
        'now' => 'Nu',
        'load_more' => 'Indlæs flere',
    ],

    'inputs' => [
        'search' => [
            'label' => 'Søg i samtaler',
            'placeholder' => 'Søg',
        ],
    ],

    'requests' => [
        'heading' => 'Beskedanmodninger',
        'actions' => [
            'open' => [
                'label' => 'Anmodninger',
            ],
            'close' => [
                'label' => 'Luk anmodninger',
            ],
        ],
        'labels' => [
            'description' => 'Gennemgå indgående anmodninger, og følg med i dem, du har sendt.',
            'incoming' => 'Indgående',
            'outgoing' => 'Sendte',
            'pending' => 'Afventer svar',
            'no_message' => 'Ingen beskeder endnu',
            'empty_state' => 'Du har ingen aktive beskedanmodninger.',
            'incoming_empty_state' => 'Du har ingen indgående beskedanmodninger.',
            'outgoing_empty_state' => 'Du har ingen sendte beskedanmodninger, der afventer svar.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'Søg i indstillinger',
            'empty' => 'Ingen indstillinger fundet',
            'clear' => 'Ryd søgning',
        ],
        'edit_profile' => 'Rediger profil',
        'appearance' => [
            'heading' => 'Udseende',
            'system' => 'System',
            'light' => 'Lys',
            'dark' => 'Mørk',
        ],
        'heading' => 'Indstillinger',
        'actions' => [
            'open' => [
                'label' => 'Indstillinger',
            ],
            'close' => [
                'label' => 'Luk indstillinger',
            ],
            'back' => [
                'label' => 'Tilbage',
            ],
        ],
        'labels' => [
            'profile' => 'Profil',
        ],
        'general' => [
            'heading' => 'Generelt',
            'profile' => [
                'description' => 'Din profil i :app.',
            ],
        ],
        'options' => [
            'chat_list' => [
                'label' => 'Chatliste',
                'description' => 'Ubesvarede chats, automatisk arkiv',
            ],
            'notifications' => [
                'label' => 'Notifikationer',
                'description' => 'Beskeder, grupper, forhåndsvisninger og lyd',
            ],
            'security_privacy' => [
                'label' => 'Sikkerhed og privatliv',
                'description' => 'Grupper og læsekvitteringer',
            ],
        ],
        'chat_list' => [
            'heading' => 'Chatliste',
            'waiting' => [
                'label' => 'Flyt ubesvarede chats øverst',
                'description' => 'En chat flyttes øverst igen, når den sidste besked ikke er din, og du ikke har svaret så længe. Grupper kun, når du nævnes, citeres eller bedes svare.',
                'off' => 'Fra',
                '1h' => 'Efter 1 time',
                '4h' => 'Efter 4 timer',
                '24h' => 'Efter 24 timer',
                '3d' => 'Efter 3 dage',
            ],
            'archive' => [
                'label' => 'Arkivér inaktive chats',
                'description' => 'Chats uden nye beskeder flyttes til arkivet. Ulæste og ubesvarede chats, kladder og chats med gemte beskeder bliver.',
                'off' => 'Fra',
                '7d' => 'Efter 7 dage',
                '30d' => 'Efter 30 dage',
                '3m' => 'Efter 3 måneder',
                '6m' => 'Efter 6 måneder',
            ],
        ],
        'notifications' => [
            'heading' => 'Notifikationer',
            'description' => 'Vælg, hvordan :app skal give dig besked om ny aktivitet.',
            'options' => [
                'enabled' => [
                    'label' => 'Tillad notifikationer',
                    'description' => 'Vis notifikationer om nye beskeder.',
                ],
                'messages' => [
                    'label' => 'Beskeder',
                    'description' => 'Vis en notifikation, når du får en ny direkte besked.',
                ],
                'groups' => [
                    'label' => 'Grupper',
                    'description' => 'Giv besked om ny aktivitet i grupper.',
                ],
                'sound' => [
                    'label' => 'Lyd',
                    'description' => 'Afspil en lyd, og aktivér vibration ved nye notifikationer.',
                ],
            ],
            'allow_browser' => 'Tillad notifikationer i denne browser',
            'blocked_browser' => 'Notifikationer er blokeret. Tillad dem for dette websted i browserens indstillinger.',
            'install_to_notify' => 'Føj appen til hjemmeskærmen, og åbn den derfra, for at få notifikationer.',
            'content' => [
                'label' => 'Hvad notifikationer viser',
                'description' => 'Gælder også på låseskærmen.',
                'name_text' => 'Navn og besked',
                'name' => 'Kun navn',
                'count' => 'Kun antal beskeder',
                'generic' => 'Kun “Ny besked”',
                'hidden' => 'Skjul på låseskærmen',
                'hidden_hint' => 'Android-appen viser dem ikke på låseskærmen; en mobilbrowser viser ingen.',
                'new_messages' => 'Nye beskeder: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Ny besked',
                'private_body' => ':sender har sendt dig en besked',
                'group_body' => ':sender har sendt en besked',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Sikkerhed og privatliv',
            'description' => 'Vælg i dine privatlivsindstillinger, hvordan andre brugere kan kontakte dig.',
            'options' => [
                'groups' => [
                    'label' => 'Grupper',
                    'description' => 'Vælg, hvem der må føje dig til grupper.',
                ],
            ],
            'groups' => [
                'heading' => 'Grupper',
                'options' => [
                    'add_me' => [
                        'label' => 'Tillad andre at føje mig til grupper',
                        'description' => 'Hvis du slår dette fra, kan andre hverken finde dig, når de søger efter nye gruppemedlemmer, eller føje dig til grupper i :app.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Læsekvitteringer',
                'options' => [
                    'share' => [
                        'label' => 'Del, hvornår jeg sidst læste en chat',
                        'description' => 'Hvis du slår dette fra, fortæller :app ikke andre, hvornår du sidst læste en chat. Antallet af ulæste beskeder, du selv ser, ændres ikke.',
                    ],
                ],
            ],
            'typing_indicator' => [
                'heading' => 'Skriveindikator',
                'options' => [
                    'share' => [
                        'label' => 'Vis, når jeg skriver',
                        'description' => 'Når det er slået fra, kan andre ikke se, at du skriver, optager eller uploader. Du kan stadig se det, når de gør.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'Ny gruppe',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Kræver svar',
        'mark' => 'Bed om svar',
        'unmark' => 'Fjern svarmarkering',
        'owed' => 'Venter på dit svar',
    ],

    'waiting' => [
        'marker' => 'Venter på dit svar',
    ],
];
