<?php

return [
    'labels' => [
        'draft' => 'Luonnos',
        'heading' => 'Keskustelut',
        'no_conversations_yet' => 'Sinulla ei vielä ole keskusteluja. Aloita uusi keskustelu, kun haluat.',
        'no_conversations_found' => 'Keskusteluja ei löytynyt.',
        'you' => 'Sinä',
        'attachment' => 'Liite',
        'now' => 'Nyt',
        'load_more' => 'Lataa lisää',
    ],

    'inputs' => [
        'search' => [
            'label' => 'Hae keskusteluja',
            'placeholder' => 'Hae',
        ],
    ],

    'requests' => [
        'heading' => 'Viestipyynnöt',
        'actions' => [
            'open' => [
                'label' => 'Pyynnöt',
            ],
            'close' => [
                'label' => 'Sulje pyynnöt',
            ],
        ],
        'labels' => [
            'description' => 'Tarkista saapuneet pyynnöt ja seuraa lähettämiesi pyyntöjen tilaa.',
            'incoming' => 'Saapuneet',
            'outgoing' => 'Lähetetyt',
            'pending' => 'Odottaa vastausta',
            'no_message' => 'Ei vielä viestejä',
            'empty_state' => 'Sinulla ei ole aktiivisia viestipyyntöjä.',
            'incoming_empty_state' => 'Sinulla ei ole saapuneita viestipyyntöjä.',
            'outgoing_empty_state' => 'Yksikään lähettämistäsi viestipyynnöistä ei odota vastausta.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'Hae asetuksista',
            'empty' => 'Asetuksia ei löytynyt',
            'clear' => 'Tyhjennä haku',
        ],
        'edit_profile' => 'Muokkaa profiilia',
        'appearance' => [
            'heading' => 'Ulkoasu',
            'system' => 'Järjestelmä',
            'light' => 'Vaalea',
            'dark' => 'Tumma',
        ],
        'heading' => 'Asetukset',
        'actions' => [
            'open' => [
                'label' => 'Asetukset',
            ],
            'close' => [
                'label' => 'Sulje asetukset',
            ],
            'back' => [
                'label' => 'Takaisin',
            ],
        ],
        'labels' => [
            'profile' => 'Profiili',
        ],
        'general' => [
            'heading' => 'Yleiset',
            'profile' => [
                'description' => 'Profiilisi sovelluksessa :app.',
            ],
        ],
        'options' => [
            'chat_list' => [
                'label' => 'Keskusteluluettelo',
                'description' => 'Vastaamattomat keskustelut, automaattinen arkisto',
            ],
            'notifications' => [
                'label' => 'Ilmoitukset',
                'description' => 'Viestit, ryhmät, esikatselut ja ääni',
            ],
            'security_privacy' => [
                'label' => 'Turvallisuus ja yksityisyys',
                'description' => 'Ryhmät ja lukukuittaukset',
            ],
        ],
        'chat_list' => [
            'heading' => 'Keskusteluluettelo',
            'waiting' => [
                'label' => 'Nosta vastaamattomat keskustelut ylös',
                'description' => 'Keskustelu palaa ylös, kun viimeinen viesti ei ole sinun etkä ole vastannut näin pitkään aikaan. Ryhmät vain, kun sinut mainitaan, sinua lainataan tai pyydetään vastaamaan.',
                'off' => 'Pois',
                '1h' => '1 tunnin kuluttua',
                '4h' => '4 tunnin kuluttua',
                '24h' => '24 tunnin kuluttua',
                '3d' => '3 päivän kuluttua',
            ],
            'archive' => [
                'label' => 'Arkistoi hiljaiset keskustelut',
                'description' => 'Keskustelut ilman uusia viestejä siirtyvät arkistoon. Lukemattomat ja vastaamattomat keskustelut, luonnokset ja tallennettuja viestejä sisältävät jäävät.',
                'off' => 'Pois',
                '7d' => '7 päivän kuluttua',
                '30d' => '30 päivän kuluttua',
                '3m' => '3 kuukauden kuluttua',
                '6m' => '6 kuukauden kuluttua',
            ],
        ],
        'notifications' => [
            'heading' => 'Ilmoitukset',
            'description' => 'Valitse, miten :app ilmoittaa sinulle uusista tapahtumista.',
            'options' => [
                'enabled' => [
                    'label' => 'Salli ilmoitukset',
                    'description' => 'Näytä ilmoitukset uusista viesteistä.',
                ],
                'messages' => [
                    'label' => 'Viestit',
                    'description' => 'Ilmoita uusista yksityisviesteistä.',
                ],
                'groups' => [
                    'label' => 'Ryhmät',
                    'description' => 'Ilmoita ryhmien uusista tapahtumista.',
                ],
                'sound' => [
                    'label' => 'Ääni',
                    'description' => 'Käytä ääntä ja värinää uusissa ilmoituksissa.',
                ],
            ],
            'allow_browser' => 'Salli ilmoitukset tässä selaimessa',
            'blocked_browser' => 'Ilmoitukset on estetty. Salli ne tälle sivustolle selaimen asetuksissa.',
            'install_to_notify' => 'Saat ilmoitukset lisäämällä sovelluksen aloitusnäyttöön ja avaamalla sen sieltä.',
            'content' => [
                'label' => 'Mitä ilmoitukset näyttävät',
                'description' => 'Koskee myös lukitusnäyttöä.',
                'name_text' => 'Nimi ja viesti',
                'name' => 'Vain nimi',
                'count' => 'Vain viestien määrä',
                'generic' => 'Vain ”Uusi viesti”',
                'hidden' => 'Piilota lukitusnäytöllä',
                'hidden_hint' => 'Android-sovellus ei näytä niitä lukitusnäytöllä; puhelimen selain ei näytä niitä lainkaan.',
                'new_messages' => 'Uusia viestejä: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Uusi viesti',
                'private_body' => ':sender lähetti sinulle viestin',
                'group_body' => ':sender lähetti viestin',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Turvallisuus ja yksityisyys',
            'description' => 'Määritä yksityisyysasetuksissa, miten muut käyttäjät voivat olla sinuun yhteydessä.',
            'options' => [
                'groups' => [
                    'label' => 'Ryhmät',
                    'description' => 'Valitse, kuka saa lisätä sinut ryhmiin.',
                ],
            ],
            'groups' => [
                'heading' => 'Ryhmät',
                'options' => [
                    'add_me' => [
                        'label' => 'Salli muiden lisätä minut ryhmiin',
                        'description' => 'Kun asetus on pois päältä, muut eivät löydä sinua etsiessään uusia ryhmän jäseniä eivätkä voi lisätä sinua ryhmiin sovelluksessa :app.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Lukukuittaukset',
                'options' => [
                    'share' => [
                        'label' => 'Jaa, milloin viimeksi luin keskustelun',
                        'description' => 'Kun asetus on pois päältä, :app ei välitä muille tietoa siitä, milloin viimeksi luit keskustelun. Asetus ei vaikuta omien lukemattomien viestiesi määrään.',
                    ],
                ],
            ],
            'typing_indicator' => [
                'heading' => 'Kirjoitusilmaisin',
                'options' => [
                    'share' => [
                        'label' => 'Näytä, kun kirjoitan',
                        'description' => 'Kun tämä on pois päältä, muut eivät näe, että kirjoitat, äänität, kuvaat tai lähetät tiedostoa. Näet edelleen, kun he tekevät niin.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'Uusi ryhmä',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Odottaa vastausta',
        'mark' => 'Pyydä vastausta',
        'unmark' => 'Poista vastausmerkintä',
        'owed' => 'Odottaa vastaustasi',
    ],

    'waiting' => [
        'marker' => 'Odottaa vastaustasi',
    ],
];
