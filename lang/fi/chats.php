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
            'notifications' => [
                'label' => 'Ilmoitukset',
                'description' => 'Viestit, ryhmät, esikatselut ja ääni',
            ],
            'security_privacy' => [
                'label' => 'Turvallisuus ja yksityisyys',
                'description' => 'Ryhmät ja lukukuittaukset',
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
            'photos' => [
                'heading' => 'Kuvat',
                'refused' => 'Sijaintia ei voitu poistaa tästä kuvasta, joten sitä ei lähetetty.',
                'options' => [
                    'location' => [
                        'label' => 'Poista sijainti kuvista',
                        'description' => 'Kun tämä on päällä, kuvauspaikka ja kameran tiedot poistetaan ennen lähettämistä. Kun se on pois päältä, kuvasi lähetetään sellaisinaan, pienentämättä ja kuvauspaikan kanssa.',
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
];
