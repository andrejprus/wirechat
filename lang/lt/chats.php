<?php

return [

    /**-------------------------
     * Chats
     *------------------------*/
    'labels' => [
        'draft' => 'Juodraštis',
        'heading' => 'Pokalbiai',
        'no_conversations_yet' => 'Pokalbių dar nėra. Kai būsite pasiruošę, pradėkite naują pokalbį.',
        'no_conversations_found' => 'Pokalbių nerasta.',
        'you' => 'Jūs',
        'attachment' => 'Priedas',
        'now' => 'Dabar',
        'load_more' => 'Įkelti daugiau',

    ],

    'inputs' => [
        'search' => [
            'label' => 'Ieškoti pokalbių',
            'placeholder' => 'Paieška',
        ],
    ],

    'requests' => [
        'heading' => 'Žinučių užklausos',
        'actions' => [
            'open' => [
                'label' => 'Užklausos',
            ],
            'close' => [
                'label' => 'Uždaryti užklausas',
            ],
        ],
        'labels' => [
            'description' => 'Peržiūrėkite gautas užklausas ir sekite išsiųstas.',
            'incoming' => 'Gautos',
            'outgoing' => 'Išsiųstos',
            'pending' => 'Laukiama',
            'no_message' => 'Žinučių dar nėra',
            'empty_state' => 'Šiuo metu aktyvių žinučių užklausų neturite.',
            'incoming_empty_state' => 'Šiuo metu gautų žinučių užklausų neturite.',
            'outgoing_empty_state' => 'Šiuo metu aktyvių išsiųstų žinučių užklausų neturite.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'Ieškoti nustatymuose',
            'empty' => 'Nustatymų nerasta',
            'clear' => 'Išvalyti paiešką',
        ],
        'edit_profile' => 'Redaguoti profilį',
        'appearance' => [
            'heading' => 'Išvaizda',
            'system' => 'Sistemos',
            'light' => 'Šviesi',
            'dark' => 'Tamsi',
        ],
        'heading' => 'Nustatymai',
        'actions' => [
            'open' => [
                'label' => 'Nustatymai',
            ],
            'close' => [
                'label' => 'Uždaryti nustatymus',
            ],
            'back' => [
                'label' => 'Atgal',
            ],
        ],
        'labels' => [
            'profile' => 'Profilis',
        ],
        'general' => [
            'heading' => 'Bendrieji',
            'profile' => [
                'description' => 'Jūsų profilis (:app).',
            ],
        ],
        'options' => [
            'chat_list' => [
                'label' => 'Pokalbių sąrašas',
                'description' => 'Neatsakyti pokalbiai, automatinis archyvas',
            ],
            'notifications' => [
                'label' => 'Pranešimai',
                'description' => 'Žinutės, grupės, peržiūros, garsas',
            ],
            'security_privacy' => [
                'label' => 'Saugumas ir privatumas',
                'description' => 'Grupės, skaitymo patvirtinimai',
            ],
        ],
        'chat_list' => [
            'heading' => 'Pokalbių sąrašas',
            'waiting' => [
                'label' => 'Grąžinti neatsakytus pokalbius į viršų',
                'description' => 'Pokalbis grįžta į viršų, kai paskutinė žinutė ne jūsų ir tiek laiko neatsakėte. Grupės tik tada, kai esate paminėti, cituojami ar prašomi atsakyti.',
                'off' => 'Išjungta',
                '1h' => 'Po 1 valandos',
                '4h' => 'Po 4 valandų',
                '24h' => 'Po 24 valandų',
                '3d' => 'Po 3 dienų',
            ],
            'archive' => [
                'label' => 'Archyvuoti neaktyvius pokalbius',
                'description' => 'Pokalbiai be naujų žinučių perkeliami į archyvą. Neskaityti ir neatsakyti pokalbiai, juodraščiai ir pokalbiai su išsaugotomis žinutėmis lieka.',
                'off' => 'Išjungta',
                '7d' => 'Po 7 dienų',
                '30d' => 'Po 30 dienų',
                '3m' => 'Po 3 mėnesių',
                '6m' => 'Po 6 mėnesių',
            ],
        ],
        'notifications' => [
            'heading' => 'Pranešimai',
            'description' => 'Pasirinkite, kaip :app turėtų jums pranešti apie naują veiklą.',
            'options' => [
                'enabled' => [
                    'label' => 'Leisti pranešimus',
                    'description' => 'Rodyti pranešimus apie naujas žinutes.',
                ],
                'messages' => [
                    'label' => 'Žinutės',
                    'description' => 'Pranešti, kai gaunama naujų tiesioginių žinučių.',
                ],
                'groups' => [
                    'label' => 'Grupės',
                    'description' => 'Pranešti, kai grupėse atsiranda naujos veiklos.',
                ],
                'sound' => [
                    'label' => 'Garsas',
                    'description' => 'Gavus naują pranešimą, leisti garsą ir vibruoti.',
                ],
            ],
            'allow_browser' => 'Leisti pranešimus šioje naršyklėje',
            'blocked_browser' => 'Pranešimai užblokuoti. Leiskite juos šiai svetainei naršyklės nustatymuose.',
            'install_to_notify' => 'Norėdami gauti pranešimus, pridėkite programą prie pradžios ekrano ir atidarykite ją iš ten.',
            'content' => [
                'label' => 'Ką rodyti pranešimuose',
                'description' => 'Galioja ir užrakintame ekrane.',
                'name_text' => 'Vardą ir tekstą',
                'name' => 'Tik vardą',
                'count' => 'Tik žinučių skaičių',
                'generic' => 'Tik „Nauja žinutė“',
                'hidden' => 'Slėpti užrakintame ekrane',
                'hidden_hint' => '„Android“ programa nerodo jų užrakintame ekrane; telefono naršyklė nerodo visai.',
                'new_messages' => 'Naujų žinučių: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Nauja žinutė',
                'private_body' => ':sender atsiuntė jums žinutę',
                'group_body' => ':sender atsiuntė žinutę',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Saugumas ir privatumas',
            'description' => 'Tvarkykite privatumo nustatymus, lemiančius, kaip kiti naudotojai gali su jumis bendrauti.',
            'options' => [
                'groups' => [
                    'label' => 'Grupės',
                    'description' => 'Valdykite, kas gali jus pridėti į grupes.',
                ],
            ],
            'groups' => [
                'heading' => 'Grupės',
                'options' => [
                    'add_me' => [
                        'label' => 'Leisti kitiems pridėti mane į grupes',
                        'description' => 'Kai ši parinktis išjungta, žmonės negali jūsų rasti pridėdami narius į grupę ir negali jūsų pridėti į grupes (:app).',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Skaitymo patvirtinimai',
                'options' => [
                    'share' => [
                        'label' => 'Bendrinti mano paskutinio skaitymo laiką',
                        'description' => 'Kai ši parinktis išjungta, laikas, kada paskutinį kartą skaitėte pokalbį, neįtraukiamas į kitiems žmonėms siunčiamus duomenis (:app). Jūsų neskaitytų žinučių skaičiui tai įtakos neturi.',
                    ],
                ],
            ],
            'typing_indicator' => [
                'heading' => 'Rašymo indikatorius',
                'options' => [
                    'share' => [
                        'label' => 'Rodyti, kai rašau',
                        'description' => 'Kai išjungta, kiti nemato, kad rašote, įrašinėjate ar įkeliate failą. Jūs ir toliau matote, kai tai daro jie.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'Nauja grupė',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Reikia atsakymo',
        'mark' => 'Prašyti atsakymo',
        'unmark' => 'Pašalinti atsakymo žymą',
        'owed' => 'Laukiama jūsų atsakymo',
    ],

    'waiting' => [
        'marker' => 'Laukia jūsų atsakymo',
    ],
];
