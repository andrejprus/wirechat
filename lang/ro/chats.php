<?php

return [
    'labels' => [
        'draft' => 'Ciornă',
        'heading' => 'Conversații',
        'no_conversations_yet' => 'Nu ai încă nicio conversație. Începe una nouă când dorești.',
        'no_conversations_found' => 'Nu s-au găsit conversații.',
        'you' => 'Tu',
        'attachment' => 'Atașament',
        'now' => 'Acum',
        'load_more' => 'Încarcă mai multe',
    ],
    'inputs' => [
        'search' => [
            'label' => 'Caută în conversații',
            'placeholder' => 'Caută',
        ],
    ],
    'requests' => [
        'heading' => 'Cereri de conversație',
        'actions' => [
            'open' => [
                'label' => 'Cereri',
            ],
            'close' => [
                'label' => 'Închide lista de cereri',
            ],
        ],
        'labels' => [
            'description' => 'Verifică cererile primite și urmărește starea celor trimise.',
            'incoming' => 'Primite',
            'outgoing' => 'Trimise',
            'pending' => 'În așteptare',
            'no_message' => 'Niciun mesaj încă',
            'empty_state' => 'Momentan nu ai cereri de conversație active.',
            'incoming_empty_state' => 'Momentan nu ai cereri de conversație primite.',
            'outgoing_empty_state' => 'Nicio cerere de conversație trimisă de tine nu este activă acum.',
        ],
    ],
    'settings' => [
        'search' => [
            'placeholder' => 'Caută în setări',
            'empty' => 'Nu s-au găsit setări',
            'clear' => 'Șterge căutarea',
        ],
        'edit_profile' => 'Editează profilul',
        'appearance' => [
            'heading' => 'Aspect',
            'system' => 'Sistem',
            'light' => 'Luminos',
            'dark' => 'Întunecat',
        ],
        'heading' => 'Setări',
        'actions' => [
            'open' => [
                'label' => 'Setări',
            ],
            'close' => [
                'label' => 'Închide setările',
            ],
            'back' => [
                'label' => 'Înapoi',
            ],
        ],
        'labels' => [
            'profile' => 'Profil',
        ],
        'general' => [
            'heading' => 'General',
            'profile' => [
                'description' => 'Profilul tău în :app.',
            ],
        ],
        'options' => [
            'notifications' => [
                'label' => 'Notificări',
                'description' => 'Mesaje, grupuri, previzualizări, sunet',
            ],
            'security_privacy' => [
                'label' => 'Securitate și confidențialitate',
                'description' => 'Grupuri, confirmări de citire',
            ],
        ],
        'notifications' => [
            'heading' => 'Notificări',
            'description' => 'Alege cum să te anunțe :app când apare o activitate nouă.',
            'options' => [
                'enabled' => [
                    'label' => 'Permite notificările',
                    'description' => 'Afișează notificări pentru mesajele noi.',
                ],
                'messages' => [
                    'label' => 'Mesaje',
                    'description' => 'Anunță-mă când primesc mesaje private noi.',
                ],
                'groups' => [
                    'label' => 'Grupuri',
                    'description' => 'Anunță-mă când apare o activitate nouă în grupuri.',
                ],
                'sound' => [
                    'label' => 'Sunet',
                    'description' => 'Redă un sunet și activează vibrațiile pentru notificări noi.',
                ],
            ],
            'allow_browser' => 'Permite notificările în acest browser',
            'blocked_browser' => 'Notificările sunt blocate. Permite-le pentru acest site în setările browserului.',
            'install_to_notify' => 'Pentru a primi notificări, adaugă aplicația pe ecranul principal și deschide-o de acolo.',
            'content' => [
                'label' => 'Ce arată notificările',
                'description' => 'Se aplică și pe ecranul blocat.',
                'name_text' => 'Numele și mesajul',
                'name' => 'Doar numele',
                'count' => 'Doar numărul de mesaje',
                'generic' => 'Doar „Mesaj nou”',
                'hidden' => 'Ascunde pe ecranul blocat',
                'hidden_hint' => 'Aplicația Android nu le arată pe ecranul blocat; browserul telefonului nu arată niciuna.',
                'new_messages' => 'Mesaje noi: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Mesaj nou',
                'private_body' => ':sender ți-a trimis un mesaj',
                'group_body' => ':sender a trimis un mesaj',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Securitate și confidențialitate',
            'description' => 'Stabilește cum pot interacționa ceilalți utilizatori cu tine.',
            'options' => [
                'groups' => [
                    'label' => 'Grupuri',
                    'description' => 'Alege cine te poate adăuga în grupuri.',
                ],
            ],
            'groups' => [
                'heading' => 'Grupuri',
                'options' => [
                    'add_me' => [
                        'label' => 'Permite altora să mă adauge în grupuri',
                        'description' => 'Dacă dezactivezi opțiunea, ceilalți utilizatori ai aplicației :app nu te vor mai găsi când caută membri noi și nu te vor putea adăuga în grupuri.',
                    ],
                ],
            ],
            'photos' => [
                'heading' => 'Fotografii',
                'refused' => 'Locația nu a putut fi eliminată din această fotografie, așa că nu a fost trimisă.',
                'options' => [
                    'location' => [
                        'label' => 'Elimină locația din fotografii',
                        'description' => 'Când este activată, locul fotografierii și datele aparatului sunt eliminate înainte de trimitere. Când este dezactivată, fotografiile sunt trimise exact așa cum sunt, nemicșorate și cu locul în care au fost făcute.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Confirmări de citire',
                'options' => [
                    'share' => [
                        'label' => 'Arată ora ultimei citiri',
                        'description' => 'Dacă dezactivezi opțiunea, :app nu le va mai comunica celorlalți când ai citit ultima dată o conversație. Numărul mesajelor tale necitite nu va fi afectat.',
                    ],
                ],
            ],
        ],
    ],
    'actions' => [
        'new_group' => [
            'label' => 'Grup nou',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Necesită răspuns',
        'mark' => 'Cere un răspuns',
        'unmark' => 'Elimină marcajul de răspuns',
        'owed' => 'Așteaptă răspunsul tău',
    ],
];
