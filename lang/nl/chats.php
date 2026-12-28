<?php

return [
    'labels' => [
        'draft' => 'Concept',
        'heading' => 'Chats',
        'no_conversations_yet' => 'Je hebt nog geen gesprekken. Begin een nieuwe chat wanneer je wilt.',
        'no_conversations_found' => 'Geen gesprekken gevonden.',
        'you' => 'Jij',
        'attachment' => 'Bijlage',
        'now' => 'Nu',
        'load_more' => 'Meer laden',
    ],

    'inputs' => [
        'search' => [
            'label' => 'Gesprekken zoeken',
            'placeholder' => 'Zoeken',
        ],
    ],

    'requests' => [
        'heading' => 'Berichtverzoeken',
        'actions' => [
            'open' => [
                'label' => 'Verzoeken',
            ],
            'close' => [
                'label' => 'Verzoeken sluiten',
            ],
        ],
        'labels' => [
            'description' => 'Bekijk binnengekomen verzoeken en volg de status van je verstuurde verzoeken.',
            'incoming' => 'Ontvangen',
            'outgoing' => 'Verstuurd',
            'pending' => 'In afwachting',
            'no_message' => 'Nog geen bericht',
            'empty_state' => 'Je hebt geen actieve berichtverzoeken.',
            'incoming_empty_state' => 'Je hebt geen inkomende berichtverzoeken.',
            'outgoing_empty_state' => 'Je hebt geen verstuurde berichtverzoeken die nog openstaan.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'Zoeken in instellingen',
            'empty' => 'Geen instellingen gevonden',
            'clear' => 'Zoekopdracht wissen',
        ],
        'edit_profile' => 'Profiel bewerken',
        'appearance' => [
            'heading' => 'Weergave',
            'system' => 'Systeem',
            'light' => 'Licht',
            'dark' => 'Donker',
        ],
        'heading' => 'Instellingen',
        'actions' => [
            'open' => [
                'label' => 'Instellingen',
            ],
            'close' => [
                'label' => 'Instellingen sluiten',
            ],
            'back' => [
                'label' => 'Terug',
            ],
        ],
        'labels' => [
            'profile' => 'Profiel',
        ],
        'general' => [
            'heading' => 'Algemeen',
            'profile' => [
                'description' => 'Je profiel in :app.',
            ],
        ],
        'options' => [
            'notifications' => [
                'label' => 'Meldingen',
                'description' => 'Berichten, groepen, voorvertoningen en geluid',
            ],
            'security_privacy' => [
                'label' => 'Beveiliging en privacy',
                'description' => 'Groepen en leesbevestigingen',
            ],
        ],
        'notifications' => [
            'heading' => 'Meldingen',
            'description' => 'Kies hoe :app je op de hoogte houdt van nieuwe activiteit.',
            'options' => [
                'enabled' => [
                    'label' => 'Meldingen toestaan',
                    'description' => 'Toon meldingen voor nieuwe berichten.',
                ],
                'messages' => [
                    'label' => 'Berichten',
                    'description' => 'Geef een melding bij nieuwe privéberichten.',
                ],
                'groups' => [
                    'label' => 'Groepen',
                    'description' => 'Geef een melding bij nieuwe activiteit in groepen.',
                ],
                'sound' => [
                    'label' => 'Geluid',
                    'description' => 'Speel een geluid af en tril bij nieuwe meldingen.',
                ],
            ],
            'allow_browser' => 'Meldingen in deze browser toestaan',
            'blocked_browser' => 'Meldingen zijn geblokkeerd. Sta ze voor deze site toe in de instellingen van je browser.',
            'install_to_notify' => 'Zet de app op je beginscherm en open haar daar om meldingen te ontvangen.',
            'content' => [
                'label' => 'Wat meldingen tonen',
                'description' => 'Geldt ook op het vergrendelscherm.',
                'name_text' => 'Naam en bericht',
                'name' => 'Alleen de naam',
                'count' => 'Alleen het aantal berichten',
                'generic' => 'Alleen ‘Nieuw bericht’',
                'hidden' => 'Verbergen op het vergrendelscherm',
                'hidden_hint' => 'De Android-app toont ze niet op het vergrendelscherm; een telefoonbrowser toont er geen.',
                'new_messages' => 'Nieuwe berichten: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Nieuw bericht',
                'private_body' => ':sender heeft je een bericht gestuurd',
                'group_body' => ':sender heeft een bericht gestuurd',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Beveiliging en privacy',
            'description' => 'Bepaal met je privacyinstellingen hoe andere gebruikers contact met je kunnen opnemen.',
            'options' => [
                'groups' => [
                    'label' => 'Groepen',
                    'description' => 'Bepaal wie je aan groepen mag toevoegen.',
                ],
            ],
            'groups' => [
                'heading' => 'Groepen',
                'options' => [
                    'add_me' => [
                        'label' => 'Anderen toestaan mij aan groepen toe te voegen',
                        'description' => 'Als je dit uitschakelt, kunnen anderen je in :app niet vinden bij het zoeken naar nieuwe groepsleden en je niet aan groepen toevoegen.',
                    ],
                ],
            ],
            'photos' => [
                'heading' => 'Foto’s',
                'refused' => 'De locatie kon niet uit deze foto worden verwijderd, dus de foto is niet verzonden.',
                'options' => [
                    'location' => [
                        'label' => 'Locatie uit foto’s verwijderen',
                        'description' => 'Staat dit aan, dan worden de opnameplaats en cameragegevens vóór het verzenden verwijderd. Staat het uit, dan worden je foto’s precies zoals ze zijn verzonden, niet verkleind en met de opnameplaats.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Leesbevestigingen',
                'options' => [
                    'share' => [
                        'label' => 'Delen wanneer ik een chat voor het laatst las',
                        'description' => 'Als je dit uitschakelt, deelt :app niet meer met anderen wanneer je een chat voor het laatst hebt gelezen. Het aantal ongelezen berichten dat je zelf ziet, blijft gelijk.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'Nieuwe groep',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Antwoord nodig',
        'mark' => 'Om antwoord vragen',
        'unmark' => 'Antwoordmarkering verwijderen',
        'owed' => 'Wacht op je antwoord',
    ],
];
