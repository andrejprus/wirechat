<?php

return [
    'labels' => [
        'draft' => 'Utkast',
        'heading' => 'Chattar',
        'no_conversations_yet' => 'Du har inga konversationer än. Starta en ny chatt när du vill.',
        'no_conversations_found' => 'Inga konversationer hittades.',
        'you' => 'Du',
        'attachment' => 'Bilaga',
        'now' => 'Nu',
        'load_more' => 'Läs in fler',
    ],

    'inputs' => [
        'search' => [
            'label' => 'Sök i konversationer',
            'placeholder' => 'Sök',
        ],
    ],

    'requests' => [
        'heading' => 'Meddelandeförfrågningar',
        'actions' => [
            'open' => [
                'label' => 'Förfrågningar',
            ],
            'close' => [
                'label' => 'Stäng förfrågningar',
            ],
        ],
        'labels' => [
            'description' => 'Granska inkommande förfrågningar och följ upp dem du har skickat.',
            'incoming' => 'Inkommande',
            'outgoing' => 'Skickade',
            'pending' => 'Väntar på svar',
            'no_message' => 'Inget meddelande än',
            'empty_state' => 'Du har inga aktiva meddelandeförfrågningar.',
            'incoming_empty_state' => 'Du har inga inkommande meddelandeförfrågningar.',
            'outgoing_empty_state' => 'Du har inga skickade meddelandeförfrågningar som väntar på svar.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'Sök i inställningar',
            'empty' => 'Inga inställningar hittades',
            'clear' => 'Rensa sökning',
        ],
        'edit_profile' => 'Redigera profil',
        'appearance' => [
            'heading' => 'Utseende',
            'system' => 'System',
            'light' => 'Ljust',
            'dark' => 'Mörkt',
        ],
        'heading' => 'Inställningar',
        'actions' => [
            'open' => [
                'label' => 'Inställningar',
            ],
            'close' => [
                'label' => 'Stäng inställningar',
            ],
            'back' => [
                'label' => 'Tillbaka',
            ],
        ],
        'labels' => [
            'profile' => 'Profil',
        ],
        'general' => [
            'heading' => 'Allmänt',
            'profile' => [
                'description' => 'Din profil i :app.',
            ],
        ],
        'options' => [
            'notifications' => [
                'label' => 'Aviseringar',
                'description' => 'Meddelanden, grupper, förhandsvisningar och ljud',
            ],
            'security_privacy' => [
                'label' => 'Säkerhet och integritet',
                'description' => 'Grupper och läskvitton',
            ],
        ],
        'notifications' => [
            'heading' => 'Aviseringar',
            'description' => 'Välj hur :app ska meddela dig om ny aktivitet.',
            'options' => [
                'enabled' => [
                    'label' => 'Tillåt aviseringar',
                    'description' => 'Visa aviseringar om nya meddelanden.',
                ],
                'messages' => [
                    'label' => 'Meddelanden',
                    'description' => 'Meddela mig när jag får nya direktmeddelanden.',
                ],
                'groups' => [
                    'label' => 'Grupper',
                    'description' => 'Meddela mig om ny aktivitet i grupper.',
                ],
                'sound' => [
                    'label' => 'Ljud',
                    'description' => 'Spela upp ett ljud och vibrera vid nya aviseringar.',
                ],
            ],
            'allow_browser' => 'Tillåt aviseringar i den här webbläsaren',
            'blocked_browser' => 'Aviseringar är blockerade. Tillåt dem för den här webbplatsen i webbläsarens inställningar.',
            'install_to_notify' => 'Lägg till appen på hemskärmen och öppna den därifrån för att få aviseringar.',
            'content' => [
                'label' => 'Vad aviseringar visar',
                'description' => 'Gäller även på låsskärmen.',
                'name_text' => 'Namn och meddelande',
                'name' => 'Endast namn',
                'count' => 'Endast antal meddelanden',
                'generic' => 'Endast ”Nytt meddelande”',
                'hidden' => 'Dölj på låsskärmen',
                'hidden_hint' => 'Android-appen visar dem inte på låsskärmen; en mobilwebbläsare visar inga.',
                'new_messages' => 'Nya meddelanden: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Nytt meddelande',
                'private_body' => ':sender har skickat ett meddelande till dig',
                'group_body' => ':sender har skickat ett meddelande',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Säkerhet och integritet',
            'description' => 'Hantera dina integritetsinställningar och välj hur andra användare får kontakta dig.',
            'options' => [
                'groups' => [
                    'label' => 'Grupper',
                    'description' => 'Välj vilka som får lägga till dig i grupper.',
                ],
            ],
            'groups' => [
                'heading' => 'Grupper',
                'options' => [
                    'add_me' => [
                        'label' => 'Tillåt andra att lägga till mig i grupper',
                        'description' => 'Om du stänger av detta kan andra varken hitta dig när de söker efter nya gruppmedlemmar eller lägga till dig i grupper i :app.',
                    ],
                ],
            ],
            'photos' => [
                'heading' => 'Foton',
                'refused' => 'Platsen kunde inte tas bort från fotot, så det skickades inte.',
                'options' => [
                    'location' => [
                        'label' => 'Ta bort plats från foton',
                        'description' => 'När detta är på tas platsen där fotot togs och kamerauppgifterna bort innan det skickas. När det är av skickas dina foton precis som de är, utan att förminskas och med platsen.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Läskvitton',
                'options' => [
                    'share' => [
                        'label' => 'Dela när jag senast läste en chatt',
                        'description' => 'Om du stänger av detta skickar :app ingen information till andra om när du senast läste en chatt. Antalet olästa meddelanden som visas för dig påverkas inte.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'Ny grupp',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Kräver svar',
        'mark' => 'Be om svar',
        'unmark' => 'Ta bort svarsmarkering',
        'owed' => 'Väntar på ditt svar',
    ],
];
