<?php

return [
    'labels' => [
        'draft' => 'Piszkozat',
        'heading' => 'Beszélgetések',
        'no_conversations_yet' => 'Még nincs beszélgetésed. Ha szeretnél, indíts egy újat.',
        'no_conversations_found' => 'Nem található beszélgetés.',
        'you' => 'Te',
        'attachment' => 'Melléklet',
        'now' => 'Most',
        'load_more' => 'Továbbiak betöltése',
    ],
    'inputs' => [
        'search' => [
            'label' => 'Keresés a beszélgetésekben',
            'placeholder' => 'Keresés',
        ],
    ],
    'requests' => [
        'heading' => 'Üzenetküldési kérelmek',
        'actions' => [
            'open' => [
                'label' => 'Kérelmek',
            ],
            'close' => [
                'label' => 'Kérelmek bezárása',
            ],
        ],
        'labels' => [
            'description' => 'Nézd át a beérkezett kérelmeket, és kövesd az elküldött kérelmek állapotát.',
            'incoming' => 'Beérkezett',
            'outgoing' => 'Elküldött',
            'pending' => 'Függőben',
            'no_message' => 'Még nincs üzenet',
            'empty_state' => 'Jelenleg nincs aktív üzenetküldési kérelmed.',
            'incoming_empty_state' => 'Jelenleg nincs beérkezett üzenetküldési kérelmed.',
            'outgoing_empty_state' => 'Jelenleg egyetlen elküldött üzenetküldési kérelmed sem aktív.',
        ],
    ],
    'settings' => [
        'search' => [
            'placeholder' => 'Keresés a beállításokban',
            'empty' => 'Nincs ilyen beállítás',
            'clear' => 'Keresés törlése',
        ],
        'edit_profile' => 'Profil szerkesztése',
        'appearance' => [
            'heading' => 'Megjelenés',
            'system' => 'Rendszer',
            'light' => 'Világos',
            'dark' => 'Sötét',
        ],
        'heading' => 'Beállítások',
        'actions' => [
            'open' => [
                'label' => 'Beállítások',
            ],
            'close' => [
                'label' => 'Beállítások bezárása',
            ],
            'back' => [
                'label' => 'Vissza',
            ],
        ],
        'labels' => [
            'profile' => 'Profil',
        ],
        'general' => [
            'heading' => 'Általános',
            'profile' => [
                'description' => 'A profilod a(z) :app alkalmazásban.',
            ],
        ],
        'options' => [
            'chat_list' => [
                'label' => 'Csevegéslista',
                'description' => 'Megválaszolatlan csevegések, automatikus archívum',
            ],
            'notifications' => [
                'label' => 'Értesítések',
                'description' => 'Üzenetek, csoportok, előnézetek, hang',
            ],
            'security_privacy' => [
                'label' => 'Biztonság és adatvédelem',
                'description' => 'Csoportok, olvasási visszajelzések',
            ],
        ],
        'chat_list' => [
            'heading' => 'Csevegéslista',
            'waiting' => [
                'label' => 'Megválaszolatlan csevegések a lista tetejére',
                'description' => 'A csevegés visszakerül a tetejére, ha az utolsó üzenet nem a tiéd, és ennyi ideje nem válaszoltál. Csoportok csak akkor, ha megemlítenek, idéznek vagy választ kérnek.',
                'off' => 'Ki',
                '1h' => '1 óra után',
                '4h' => '4 óra után',
                '24h' => '24 óra után',
                '3d' => '3 nap után',
            ],
            'archive' => [
                'label' => 'Inaktív csevegések archiválása',
                'description' => 'Az új üzenet nélküli csevegések az archívumba kerülnek. Az olvasatlan és megválaszolatlan csevegések, a piszkozatok és a mentett üzeneteket tartalmazók maradnak.',
                'off' => 'Ki',
                '7d' => '7 nap után',
                '30d' => '30 nap után',
                '3m' => '3 hónap után',
                '6m' => '6 hónap után',
            ],
        ],
        'notifications' => [
            'heading' => 'Értesítések',
            'description' => 'Válaszd ki, hogyan értesítsen a(z) :app az új eseményekről.',
            'options' => [
                'enabled' => [
                    'label' => 'Értesítések engedélyezése',
                    'description' => 'Értesítések megjelenítése az új üzenetekről.',
                ],
                'messages' => [
                    'label' => 'Üzenetek',
                    'description' => 'Értesítés új privát üzenetek érkezésekor.',
                ],
                'groups' => [
                    'label' => 'Csoportok',
                    'description' => 'Értesítés a csoportok új eseményeiről.',
                ],
                'sound' => [
                    'label' => 'Hang',
                    'description' => 'Hangjelzés és rezgés új értesítés érkezésekor.',
                ],
            ],
            'allow_browser' => 'Értesítések engedélyezése ebben a böngészőben',
            'blocked_browser' => 'Az értesítések le vannak tiltva. Engedélyezze őket ehhez a webhelyhez a böngésző beállításaiban.',
            'install_to_notify' => 'Az értesítésekhez adja hozzá az alkalmazást a Főképernyőhöz, és onnan nyissa meg.',
            'content' => [
                'label' => 'Mit mutassanak az értesítések',
                'description' => 'A zárolt képernyőn is érvényes.',
                'name_text' => 'Nevet és üzenetet',
                'name' => 'Csak a nevet',
                'count' => 'Csak az üzenetek számát',
                'generic' => 'Csak „Új üzenet”',
                'hidden' => 'Elrejtés a zárolt képernyőn',
                'hidden_hint' => 'Az Android-alkalmazás nem mutatja őket a zárolt képernyőn; a telefon böngészője egyáltalán nem.',
                'new_messages' => 'Új üzenetek: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Új üzenet',
                'private_body' => ':sender üzenetet küldött neked',
                'group_body' => ':sender üzenetet küldött',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Biztonság és adatvédelem',
            'description' => 'Állítsd be, hogyan léphetnek kapcsolatba veled más felhasználók.',
            'options' => [
                'groups' => [
                    'label' => 'Csoportok',
                    'description' => 'Határozd meg, ki adhat hozzá csoportokhoz.',
                ],
            ],
            'groups' => [
                'heading' => 'Csoportok',
                'options' => [
                    'add_me' => [
                        'label' => 'Mások hozzáadhatnak csoportokhoz',
                        'description' => 'Ha kikapcsolod, mások nem találnak meg a(z) :app alkalmazásban, amikor új csoporttagokat keresnek, és nem adhatnak hozzá csoportokhoz.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Olvasási visszajelzések',
                'options' => [
                    'share' => [
                        'label' => 'Utolsó olvasás időpontjának megosztása',
                        'description' => 'Ha kikapcsolod, a(z) :app nem közli másokkal, mikor olvastad utoljára a beszélgetést. Ez nem érinti az olvasatlan üzeneteid számlálóit.',
                    ],
                ],
            ],
            'typing_indicator' => [
                'heading' => 'Gépelésjelző',
                'options' => [
                    'share' => [
                        'label' => 'Mutassa, ha írok',
                        'description' => 'Kikapcsolva mások nem látják, hogy írsz, felvételt készítesz vagy feltöltesz. Te továbbra is látod, ha ők teszik.',
                    ],
                ],
            ],
        ],
    ],
    'actions' => [
        'new_group' => [
            'label' => 'Új csoport',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Választ vár',
        'mark' => 'Válasz kérése',
        'unmark' => 'Válaszjelölés eltávolítása',
        'owed' => 'A válaszodra vár',
    ],

    'waiting' => [
        'marker' => 'A válaszodra vár',
    ],
];
