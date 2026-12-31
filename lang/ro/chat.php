<?php

return [

    'labels' => [
        'tampered' => 'Acest mesaj nu poate fi afișat: nu a trecut verificarea de securitate.',
        'self_read_only' => 'Mesajele salvate sunt doar pentru păstrare: redirecționați aici mesajele pe care vreți să le păstrați.',
        'writing_unavailable' => 'În această vizualizare nu se poate scrie încă.',
        'only_admins_can_send' => 'Doar administratorii pot trimite mesaje',
        'video_unsupported' => 'Browserul tău nu acceptă redarea video HTML5.',
        'validation_error' => 'Eroare de validare: :error',
        'upload_failed' => 'Fișierul nu a putut fi încărcat.',
        'this_app' => 'această aplicație',
        'edited' => 'editat',
        'message_actions' => 'Acțiuni pentru mesaj',
        'you_replied_to_yourself' => 'Ai răspuns la propriul mesaj',
        'participant_replied_to_you' => ':sender ți-a răspuns',
        'participant_replied_to_themself' => ':sender a răspuns la propriul mesaj',
        'participant_replied_other_participant' => ':sender a răspuns la mesajul de la :receiver',
        'you' => 'Tu',
        'user' => 'Utilizator',
        'replying_to' => 'Răspunzi la mesajul de la :participant',
        'replying_to_yourself' => 'Răspunzi la propriul mesaj',
        'attachment' => 'Atașament',
    ],
    'inputs' => [
        'message' => [
            'label' => 'Mesaj',
            'placeholder' => 'Scrie un mesaj',
        ],
        'media' => [
            'label' => 'Fișiere media',
            'placeholder' => 'Fișiere media',
        ],
        'files' => [
            'label' => 'Fișiere',
            'placeholder' => 'Fișiere',
        ],
    ],
    'message_groups' => [
        'today' => 'Astăzi',
        'yesterday' => 'Ieri',
    ],
    'date_formats' => [
        'date' => 'd.m.Y',
        'date_time' => 'd.m.Y H:i',
    ],
    'emoji_picker' => [
        'categoriesLabel' => 'Categorii',
        'emojiUnsupportedMessage' => 'Browserul tău nu acceptă emoji colorate.',
        'favoritesLabel' => 'Preferate',
        'loadingMessage' => 'Se încarcă…',
        'networkErrorMessage' => 'Nu s-au putut încărca simbolurile emoji.',
        'regionLabel' => 'Selector de emoji',
        'searchDescription' => 'Când apar rezultatele căutării, folosește săgețile în sus și în jos pentru a alege un rezultat și apasă Enter pentru a confirma.',
        'searchLabel' => 'Caută',
        'searchResultsLabel' => 'Rezultatele căutării',
        'skinToneDescription' => 'După extindere, folosește săgețile în sus și în jos pentru a alege o opțiune și apasă Enter pentru a confirma.',
        'skinToneLabel' => 'Alege o nuanță a pielii (acum: {skinTone})',
        'skinTonesLabel' => 'Nuanțe ale pielii',
        'skinTones' => [
            'Implicită',
            'Deschisă',
            'Mediu deschisă',
            'Medie',
            'Mediu închisă',
            'Închisă',
        ],
        'categories' => [
            'custom' => 'Personalizate',
            'smileys-emotion' => 'Fețe zâmbitoare și emoticoane',
            'people-body' => 'Oameni și corp',
            'animals-nature' => 'Animale și natură',
            'food-drink' => 'Mâncare și băuturi',
            'travel-places' => 'Călătorii și locuri',
            'activities' => 'Activități',
            'objects' => 'Obiecte',
            'symbols' => 'Simboluri',
            'flags' => 'Steaguri',
        ],
    ],
    'actions' => [
        'copy_message' => [
            'label' => 'Copiază',
            'success_message' => 'Mesaj copiat',
            'prompt' => 'Copiază mesajul',
        ],
        'download_attachment' => [
            'label' => 'Descarcă',
        ],
        'edit_message' => [
            'label' => 'Editează',
            'heading' => 'Editează mesajul',
            'save' => 'Salvează',
            'cancel' => 'Anulează',
        ],
        'react' => [
            'label' => 'Reacționează cu :emoji',
        ],
        'open_group_info' => [
            'label' => 'Informații despre grup',
        ],
        'open_chat_info' => [
            'label' => 'Informații despre conversație',
        ],
        'close_chat' => [
            'label' => 'Închide conversația',
        ],
        'clear_chat' => [
            'label' => 'Șterge istoricul conversației',
            'confirmation_message' => 'Sigur vrei să ștergi istoricul conversației? Istoricul va fi șters doar pentru tine. Ceilalți participanți îl vor vedea în continuare.',
        ],
        'delete_chat' => [
            'label' => 'Șterge conversația',
            'confirmation_message' => 'Sigur vrei să ștergi această conversație? Va fi ștearsă doar pentru tine. Ceilalți participanți o vor vedea în continuare.',
        ],
        'delete_for_everyone' => [
            'label' => 'Șterge pentru toată lumea',
            'confirmation_message' => 'Sigur vrei să continui?',
        ],
        'delete_for_me' => [
            'label' => 'Șterge pentru mine',
            'confirmation_message' => 'Sigur vrei să continui?',
        ],
        'delete_message' => [
            'label' => 'Șterge',
            'heading' => 'Ștergeți mesajul?',
            'heading_many' => 'Ștergi mesajele selectate?',
            'also_for' => 'Șterge și pentru :name',
            'cancel' => 'Anulează',
            'confirm' => 'Șterge',
            'deleted_quote' => 'Mesaj șters',
        ],
        'forward' => [
            'label' => 'Redirecționează',
            'select' => 'Selectează',
            'from' => 'Redirecționat de la',
            'heading' => 'Redirecționează mesaje (:count)',
            'search' => 'Caută conversații și persoane',
            'saved' => 'Mesaje salvate',
            'hide_name' => 'Ascunde numele expeditorului',
            'hide_captions' => 'Ascunde descrierile',
            'comment' => 'Adaugă un comentariu',
            'send' => 'Trimite',
            'sent' => 'Redirecționat. Conversații: :count',
            'file_failed' => 'Nu s-a redirecționat: acest server nu a putut procesa unul dintre fișiere.',
            'cancel' => 'Anulează',
            'selected' => 'Selectate:',
        ],
        'quote' => [
            'label' => 'Citează',
            'heading' => 'Selectați partea de citat',
            'confirm' => 'Citează selecția',
            'cancel' => 'Anulează',
            'jump' => 'Arată mesajul citat',
        ],
        'reply' => [
            'label' => 'Răspunde',
        ],
        'exit_group' => [
            'label' => 'Ieși din grup',
            'confirmation_message' => 'Sigur vrei să ieși din acest grup?',
        ],
        'upload_file' => [
            'label' => 'Fișier',
        ],
        'upload_media' => [
            'label' => 'Fotografii și videoclipuri',
        ],
    ],
    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Nu poți părăsi o conversație privată sau una în care îți scrii doar ție.',
        'owner_cannot_exit_conversation' => 'Proprietarul nu poate părăsi conversația.',
        'rate_limit' => 'Prea multe încercări. Așteaptă puțin.',
        'conversation_not_found' => 'Conversația nu a fost găsită.',
        'conversation_id_required' => 'Este necesar identificatorul conversației.',
        'invalid_conversation_input' => 'Datele conversației nu sunt valide.',
        'replies_unavailable' => 'Nu poți trimite mesaje în această conversație.',
    ],
    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Atașamentul va fi afișat după ce accepți cererea.',
            'heading' => 'Cerere de conversație',
            'description' => 'Deschide conversația și acceptă cererea pentru a putea răspunde.',
            'outgoing_notice' => 'Cererea de conversație este încă în așteptare. Destinatarul poate citi mesajele înainte de a se alătura.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Acceptă',
            ],
            'dismiss' => [
                'label' => 'Respinge',
            ],
        ],
        'messages' => [
            'accepted' => 'Cererea de conversație a fost acceptată.',
            'dismissed' => 'Cererea de conversație a fost respinsă.',
            'accept_required' => 'Acceptă cererea de conversație înainte de a trimite mesaje.',
            'unavailable' => 'Momentan nu îi poți trimite acestei persoane o cerere de conversație.',
            'pending_limit' => 'Limita de mesaje înainte de acceptarea cererii este :limit. Mai poți trimite: :remaining.',
            'some_not_sent' => 'Numărul de destinatari cărora nu li s-a trimis mesajul: :count. Momentan nu se poate trimite o cerere de conversație.',
        ],
    ],
    'info' => [
        'heading' => [
            'label' => 'Informații despre conversație',
        ],
        'actions' => [
            'message' => ['label' => 'Mesaj'],
            'search' => ['label' => 'Căutare'],
            'more' => ['label' => 'Mai mult'],
            'delete_chat' => [
                'label' => 'Șterge conversația',
                'confirmation_message' => 'Sigur vrei să ștergi această conversație? Va fi ștearsă doar pentru tine. Ceilalți participanți o vor vedea în continuare.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Sunt permise doar conversațiile private și cele în care îți scrii doar ție.',
        ],
    ],
    'group' => [
        'verified' => 'Grup verificat',
        'announcement' => 'Anunț',
        'invite_message' => [
            'labels' => [
                'type' => 'Invitație la o conversație de grup',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Vezi grupul',
                ],
            ],
        ],
        'info' => [
            'heading' => [
                'label' => 'Informații despre grup',
            ],
            'labels' => [
                'members' => 'Membri',
                'add_description' => 'Adaugă o descriere a grupului',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Numele grupului',
                    'placeholder' => 'Introdu numele',
                ],
                'description' => [
                    'label' => 'Descriere',
                    'placeholder' => 'Opțional',
                ],
                'photo' => [
                    'label' => 'Fotografie',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Sigur vrei să ștergi fotografia?',
                ],
                'delete_group' => [
                    'label' => 'Șterge grupul',
                    'confirmation_message' => 'Sigur vrei să ștergi acest grup?',
                    'helper_text' => 'Înainte de a șterge grupul, trebuie să elimini toți membrii.',
                ],
                'add_members' => [
                    'label' => 'Adaugă membri',
                ],
                'group_permissions' => [
                    'label' => 'Permisiunile grupului',
                ],
                'invite_via_link' => [
                    'label' => 'Invită prin linkul grupului',
                ],
                'exit_group' => [
                    'label' => 'Ieși din grup',
                    'confirmation_message' => 'Sigur vrei să ieși din acest grup?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Nu ai permisiunea de a edita acest grup.',
                'invalid_conversation_type_error' => 'Sunt permise doar conversațiile de grup.',
            ],
        ],
        'members' => [
            'heading' => [
                'label' => 'Membri',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Caută',
                    'placeholder' => 'Caută membri',
                ],
            ],
            'labels' => [
                'members' => 'Membri',
                'owner' => 'Proprietar',
                'admin' => 'Administrator',
                'no_members_found' => 'Nu s-au găsit membri',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Scrie-ți un mesaj',
                ],
                'send_message_to_member' => [
                    'label' => 'Mesaj pentru :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Retrage rolul de administrator',
                    'confirmation_message' => 'Sigur vrei să îi retragi lui :member rolul de administrator?',
                ],
                'make_admin' => [
                    'label' => 'Acordă rolul de administrator',
                    'confirmation_message' => 'Sigur vrei să îi acorzi lui :member rolul de administrator?',
                ],
                'remove_from_group' => [
                    'label' => 'Elimină',
                    'confirmation_message' => 'Sigur vrei să elimini din grup utilizatorul :member?',
                ],
                'block_member' => [
                    'label' => 'Blochează membrul',
                    'confirmation_message' => 'Sigur vrei să blochezi utilizatorul :member în acest grup?',
                ],
                'ban_member' => [
                    'label' => 'Blochează membrul',
                    'confirmation_message' => 'Sigur vrei să blochezi utilizatorul :member în acest grup?',
                ],
                'past_members' => [
                    'label' => 'Foști membri',
                ],
                'blocked_members' => [
                    'label' => 'Membri blocați',
                ],
                'banned_members' => [
                    'label' => 'Membri blocați',
                ],
                'load_more' => [
                    'label' => 'Încarcă mai multe',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Sunt permise doar conversațiile de grup.',
            ],
        ],
        'add_members' => [
            'heading' => [
                'label' => 'Adaugă membri',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Caută',
                    'placeholder' => 'Caută',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Salvează',
                ],
                'invite_via_link' => [
                    'label' => 'Invită în grup printr-un link',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Sunt permise doar conversațiile de grup.',
                'members_limit_error' => 'Numărul maxim de membri este :count.',
                'member_already_exists' => 'Această persoană a fost deja adăugată în grup.',
                'member_blocked' => 'Această persoană este blocată în grup.',
                'group_add_privacy_denied' => 'Setările de confidențialitate ale utilizatorului :member nu permit adăugarea în grupuri.',
                'group_add_contacts_only' => 'Nu poți adăuga această persoană, deoarece nu ai încă o conversație cu :member.',
                'group_add_contacts_only_invite' => 'Nu poți adăuga această persoană, deoarece nu ai încă o conversație cu :member. Trimite-i linkul de invitație al grupului.',
                'contacts_only_hint' => 'Poți adăuga doar persoane cu care ai deja o conversație.',
                'contacts_only_hint_invite' => 'Poți adăuga doar persoane cu care ai deja o conversație. Celelalte se pot alătura prin linkul de invitație.',
                'contacts_only_hint_after_create' => 'Poți adăuga doar persoane cu care ai deja o conversație. Creează grupul, apoi trimite-le celorlalte persoane linkul de invitație.',
                'contacts_only_label' => 'Nu apare încă în conversațiile tale',
            ],
        ],
        'permissions' => [
            'heading' => [
                'label' => 'Permisiuni',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Caută',
                    'placeholder' => 'Caută',
                ],
            ],
            'labels' => [
                'members_can' => 'Membrii pot',
                'admins_can' => 'Administratorii pot',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Edita informațiile grupului',
                    'helper_text' => 'Include numele, pictograma și descrierea',
                ],
                'send_messages' => [
                    'label' => 'Trimite mesaje',
                ],
                'add_other_members' => [
                    'label' => 'Adăuga alți membri',
                ],
                'invite_others_via_link' => [
                    'label' => 'Invita alte persoane prin link',
                    'helper_text' => 'Permite membrilor să copieze și să trimită linkul principal de invitație al grupului',
                ],
                'admin_approval' => [
                    'label' => 'Aproba membri noi',
                    'helper_text' => 'Solicită aprobarea administratorilor pentru persoanele care se alătură printr-un link de invitație',
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Linkuri de invitație',
            ],
            'labels' => [
                'description' => 'Oricine are un cont poate deschide unul dintre aceste linkuri și se poate alătura grupului în funcție de setările de acces.',
                'primary_link' => 'Link principal',
                'admin_approval_enabled' => 'Pentru a intra în acest grup este necesară aprobarea unui administrator.',
                'admin_approval_disabled' => 'Pentru a intra în acest grup nu este necesară aprobarea unui administrator.',
                'primary_link_usage_empty' => 'Nu s-a alăturat nimeni încă',
                'primary_link_usage_limited' => 'Utilizări: :usages din :limit',
                'primary_link_usage_total' => 'Persoane care s-au alăturat până acum: :usages',
                'group_access' => 'Acces la grup',
                'group_access_requires_approval' => 'Cei care deschid aceste linkuri au nevoie de aprobarea unui administrator înainte de a intra în grup.',
                'group_access_open' => 'Cei care deschid aceste linkuri pot intra imediat în grup.',
                'join_requests' => 'Cereri de înscriere',
                'join_requests_helper' => 'Vezi cine a cerut să intre în acest grup.',
                'additional_links' => 'Linkuri suplimentare',
                'additional_links_helper' => 'Creează linkuri de invitație suplimentare cu date de expirare și limite de utilizare proprii.',
                'additional_link_usage_limited' => 'Utilizări: :usages din :limit',
                'additional_link_usage_total' => 'Utilizări: :usages',
                'additional_link_expires' => 'Expiră :time',
                'additional_link_never_expires' => 'Nu expiră niciodată',
                'additional_links_empty' => 'Nu există încă linkuri suplimentare. Creează unul pentru o campanie limitată, o invitație temporară sau înscrieri private.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Permisiunile grupului',
                ],
                'send_via_chat' => [
                    'label' => 'Trimite linkul în conversație',
                ],
                'copy_link' => [
                    'label' => 'Copiază linkul',
                ],
                'reset_link' => [
                    'label' => 'Resetează linkul',
                ],
                'create_new_link' => [
                    'label' => 'Creează un link nou',
                ],
                'load_more' => [
                    'label' => 'Încarcă mai multe',
                ],
            ],
            'messages' => [
                'copied_success' => 'Linkul de invitație a fost copiat.',
                'copy_prompt' => 'Copiază acest link',
                'reset_success' => 'Linkul de invitație al grupului a fost resetat.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Link nou de invitație',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Numele linkului (opțional)',
                        'helper_text' => 'Doar administratorii pot vedea acest nume.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Valabilitatea linkului',
                    ],
                    'usage' => [
                        'label' => 'Limită de înscrieri',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 oră',
                        '1_day' => '1 zi',
                        '1_week' => '1 săptămână',
                        'never' => 'Niciodată',
                    ],
                    'usage' => [
                        'unlimited' => 'Fără limită',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Se aplică în continuare setările de acces ale grupului. În grupurile publice se poate intra imediat. Pentru grupurile private sau cele care necesită aprobare se creează o cerere de înscriere.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Creează linkul',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Linkul de invitație a fost creat.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Link de invitație',
                ],
                'labels' => [
                    'link' => 'Link',
                    'created_by' => 'Autorul linkului',
                    'unknown' => 'Necunoscut',
                    'uses' => 'Utilizări',
                    'limit' => 'Limită',
                    'unlimited' => 'Fără limită',
                    'expires' => 'Expiră',
                    'never' => 'Niciodată',
                    'keep_current' => 'Păstrează: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Editează linkul',
                    ],
                    'save' => [
                        'label' => 'Salvează modificările',
                    ],
                    'copy_link' => [
                        'label' => 'Copiază linkul',
                    ],
                    'share_link' => [
                        'label' => 'Distribuie linkul',
                    ],
                    'revoke' => [
                        'label' => 'Revocă linkul',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Linkul de invitație a fost actualizat.',
                    'limit_too_low' => 'Alegeți o limită mai mare decât numărul de utilizări de până acum (:count).',
                    'copied_success' => 'Linkul de invitație a fost copiat.',
                    'copy_prompt' => 'Copiază acest link',
                    'revoke_confirmation' => 'Sigur vrei să revoci acest link de invitație?',
                    'revoked_success' => 'Linkul de invitație a fost revocat.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Trimite linkul de invitație',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Caută utilizatori',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Trimite',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Alătură-te grupului „:group” prin acest link de invitație: :url',
                    'unavailable_left' => ':member a părăsit grupul și trebuie să deschidă personal linkul de invitație pentru a reveni.',
                    'unavailable_removed' => 'Utilizatorul :member a fost eliminat din grup și nu poate primi un link de invitație.',
                    'unavailable_blocked' => 'Utilizatorul :member este blocat în grup și nu poate primi un link de invitație.',
                    'sent_success' => 'Linkul de invitație a fost trimis. Numărul de conversații: :count.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Ai primit o invitație într-un grup',
                    'group_fallback' => 'Grup',
                    'invite_title' => 'Invitație la o conversație de grup',
                    'members_count' => 'Membri: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Anulează',
                    ],
                    'continue' => [
                        'label' => 'Continuă',
                    ],
                    'join_group' => [
                        'label' => 'Intră în grup',
                    ],
                    'request_to_join' => [
                        'label' => 'Solicită înscrierea',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Ai primit o invitație în acest grup pe :app.',
                    'join_directly' => 'Poți intra imediat în grup prin acest link de invitație.',
                    'request_required' => 'Administratorii trebuie să aprobe membrii noi înainte ca aceștia să intre în grup.',
                    'request_pending' => 'Cererea ta de înscriere așteaptă aprobarea administratorilor.',
                    'request_submitted' => 'Cererea ta de înscriere a fost trimisă administratorilor grupului.',
                    'join_blocked' => 'Momentan nu poți intra în grup prin acest link de invitație.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Cereri de înscriere',
                ],
                'labels' => [
                    'description' => 'Examinează și soluționează cererile de înscriere trimise printr-un link de invitație la acest grup.',
                    'review' => 'Verifică',
                    'summary' => 'cerere de înscriere|cereri de înscriere|de cereri de înscriere',
                    'unknown_user' => 'Utilizator necunoscut',
                    'requested_at' => 'Cerere trimisă :time',
                    'via_invite_link' => 'prin link de invitație',
                    'empty_state' => 'Nu există cereri de înscriere în așteptare.',
                    'count' => ':count cerere de înscriere|:count cereri de înscriere|:count de cereri de înscriere',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Adaugă în grup',
                    ],
                    'approve_all' => [
                        'label' => 'Acceptă tot',
                        'confirmation_message' => 'Sigur vrei să accepți toate cererile de înscriere în așteptare?',
                    ],
                    'dismiss' => [
                        'label' => 'Respinge',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Ascunde bannerul cu cereri de înscriere',
                    ],
                    'dismiss_all' => [
                        'label' => 'Respinge tot',
                        'confirmation_message' => 'Sigur vrei să respingi toate cererile de înscriere în așteptare?',
                    ],
                    'load_more' => [
                        'label' => 'Încarcă mai multe',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Cereri neaprobate: :count. Grupul este plin sau linkul de invitație nu mai este activ.',
                    'invite_inactive' => 'Linkul de invitație nu mai este activ, așa că cererea nu poate fi aprobată.',
                    'approved_success' => 'Cererea de înscriere a fost aprobată.',
                    'approved_all_success' => ':count cerere de înscriere aprobată.|:count cereri de înscriere aprobate.|:count de cereri de înscriere aprobate.',
                    'dismissed_success' => 'Cererea de înscriere a fost respinsă.',
                    'dismissed_all_success' => ':count cerere de înscriere respinsă.|:count cereri de înscriere respinse.|:count de cereri de înscriere respinse.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Intră în grup',
                ],
                'labels' => [
                    'default_group_name' => 'Grup',
                    'members_count' => ':count membru|:count membri|:count de membri',
                    'more_members' => 'Încă :count membru|Încă :count membri|Încă :count de membri',
                    'already_member' => 'Faci deja parte din acest grup.',
                    'join_blocked' => 'Momentan nu poți intra în grup cu această invitație.',
                    'pending_review' => 'Administratorii au primit deja cererea ta de înscriere și urmează să o verifice.',
                    'requires_approval' => 'Administratorii trebuie să aprobe membrii noi înainte ca aceștia să intre în grup.',
                    'open_access' => 'Poți intra imediat în acest grup.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Anulează',
                    ],
                    'open_group' => [
                        'label' => 'Deschide grupul',
                    ],
                    'request_pending' => [
                        'label' => 'Cerere în așteptare',
                    ],
                    'request_to_join' => [
                        'label' => 'Solicită înscrierea',
                    ],
                    'join_group' => [
                        'label' => 'Intră în grup',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Acest link de invitație nu mai este activ.',
                    'join_blocked' => 'Momentan nu poți intra în grup cu această invitație.',
                    'pending_request' => 'Cererea ta de înscriere este deja în așteptare.',
                    'request_sent' => 'Cererea ta de înscriere a fost trimisă administratorilor.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Foști membri',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Caută foști membri',
                ],
            ],
            'labels' => [
                'no_results' => 'Nu s-au găsit foști membri',
                'reason_left' => 'A părăsit grupul',
                'reason_removed' => 'Eliminat de un administrator',
                'reason_blocked' => 'Blocat de un administrator',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Membri blocați',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Caută membri blocați',
                ],
            ],
            'labels' => [
                'no_results' => 'Nu s-au găsit membri blocați',
                'helper' => 'Membrii blocați pot reveni în grup doar după deblocare.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Deblochează',
                    'confirmation_message' => 'Sigur vrei să deblochezi utilizatorul :member?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member poate reveni în grup printr-un link de invitație.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Membri blocați',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Caută membri blocați',
                ],
            ],
            'labels' => [
                'no_results' => 'Nu s-au găsit membri blocați',
                'helper' => 'Membrii blocați pot reveni în grup doar după deblocare.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Deblochează',
                    'confirmation_message' => 'Sigur vrei să deblochezi utilizatorul :member?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member poate reveni în grup printr-un link de invitație.',
            ],
        ],
    ],
    'accessibility' => [
        'loading' => 'Se încarcă…',
        'unread_count' => 'Numărul de mesaje necitite',
        'unread_dot' => 'Indicator de mesaje necitite',
        'disappearing' => 'Mesaje temporare',
        'close' => 'Închide',
        'back' => 'Înapoi',
        'message' => 'Mesaj',
        'chat_options' => 'Opțiunile conversației',
        'more_options' => 'Mai multe opțiuni',
        'new_chat' => 'Conversație nouă',
        'home' => 'Acasă',
        'emoji' => 'Emoji',
        'attach' => 'Atașează',
        'send' => 'Trimite',
        'send_like' => 'Trimite o apreciere',
        'remove_upload' => 'Elimină fișierul :file',
        'cancel_reply' => 'Anulează răspunsul',
        'play' => 'Redare',
        'pause' => 'Pauză',
        'mute' => 'Dezactivează sunetul',
        'download' => 'Descarcă fișierul :file',
        'add_media' => 'Adaugă fotografii și videoclipuri',
        'add_files' => 'Adaugă fișiere',
        'group_photo' => 'Fotografia grupului',
        'delete_photo' => 'Șterge fotografia',
        'edit_group_name' => 'Editează numele grupului',
        'save_group_name' => 'Salvează numele grupului',
        'edit_description' => 'Editează descrierea',
        'save_description' => 'Salvează descrierea',
        'link_options' => 'Opțiunile linkului',
        'link_name' => 'Numele linkului',
        'remove_member' => 'Elimină utilizatorul :member',
        'member_actions' => 'Acțiuni pentru :member',
        'search_conversations' => 'Caută în conversații',
    ],

    'recording' => [
        'delete_question' => 'Ștergeți această înregistrare?',
        'keep' => 'Păstrează',
        'voice_message' => 'Mesaj vocal',
        'video_message' => 'Mesaj video',
        'record_voice' => 'Înregistrează un mesaj vocal',
        'record_video' => 'Înregistrează un mesaj video',
        'recorder' => 'Înregistrator',
        'starting' => 'Permite accesul pentru a continua…',
        'recording' => 'Se înregistrează',
        'paused' => 'În pauză',
        'sending' => 'Se trimite…',
        'start' => 'Începe înregistrarea',
        'pause' => 'Pauză',
        'resume' => 'Reia',
        'stop' => 'Oprește',
        'retake' => 'Înregistrează din nou',
        'delete' => 'Șterge',
        'send' => 'Trimite',
        'preview' => 'Ascultă sau privește înainte de trimitere',
        'live_preview' => 'Previzualizarea camerei',
        'camera_label' => 'Cameră',
        'microphone_label' => 'Microfon',
        'camera' => 'Cameră :number',
        'microphone' => 'Microfon :number',
        'seek' => 'Derulare',
        'fullscreen' => 'Ecran complet',
        'audio_unsupported' => 'Browserul nu poate reda acest sunet.',
        'denied' => 'Accesul la cameră sau microfon a fost refuzat. Permite-l în setările browserului.',
        'no_device' => 'Nu există cameră sau microfon disponibil.',
        'unsupported' => 'Browserul nu acceptă înregistrarea.',
        'insecure' => 'Înregistrarea necesită o conexiune securizată (HTTPS).',
        'failed' => 'Înregistrarea nu a putut fi trimisă. Încearcă din nou.',
        'too_large' => 'Videoclipul depășește :size MB.',
        'too_long' => 'Videoclipul depășește :seconds secunde.',
        'unavailable' => 'Acest server nu poate primi mesaje vocale sau video.',
    ],

    'drop' => [
        'here' => 'Trage fișierele aici pentru a le atașa',
        'busy' => 'Așteaptă finalizarea încărcării curente.',
        'unavailable' => 'Nu poți atașa fișiere aici.',
    ],
    'important' => [
        'mark' => 'Marchează ca important',
        'unmark' => 'Elimină marcajul',
        'badge' => 'Important',
        'title' => 'Mesaje importante',
        'empty' => 'Mesajele marcate ca importante apar aici. Doar tu le poți vedea.',
        'more' => 'Arată mai multe',
    ],

    'pins' => [
        'title' => 'Mesaj fixat',
        'pin' => 'Fixează',
        'unpin' => 'Anulează fixarea',
        'all' => 'Mesaje fixate',
        'close' => 'Închide',
        'unpin_all' => 'Anulează toate',
        'heading' => 'Fixezi acest mesaj?',
        'also_for' => 'Fixează și pentru :name',
        'cancel' => 'Anulează',
        'you_pinned' => 'Ai fixat un mesaj',
        'pinned_by' => ':name a fixat un mesaj',
        'line' => 'A fixat un mesaj',
    ],

    'reactions' => [
        'more' => 'Mai multe reacții',
        'title' => 'Reacții',
        'quick' => 'Reacția la atingere dublă',
        'change' => 'Schimbă',
        'choose' => 'Alege reacția pentru atingere dublă',
        'off' => 'Dezactivată',
        'close' => 'Închide',
    ],

    'read_info' => [
        'today' => 'Citit: azi la :time',
        'yesterday' => 'Citit: ieri la :time',
        'on' => 'Citit: :date la :time',
        'read' => 'Citit',
        'seen_by' => 'Văzut de: :count',
    ],

    'search' => [
        'title' => 'Caută mesaje',
        'placeholder' => 'Caută',
        'close' => 'Închide',
        'older' => 'Rezultat mai vechi',
        'newer' => 'Rezultat mai nou',
        'counter' => ':current din :total',
        'none' => 'Nu s-a găsit nimic',
        'from' => 'De la',
        'members' => 'Caută membri',
        'anyone' => 'Toți',
        'calendar' => 'Mergi la dată',
        'previous_month' => 'Luna anterioară',
        'next_month' => 'Luna următoare',
        'list' => 'Afișează ca listă',
        'more' => 'Încarcă mai multe',
        'all' => 'Toate',
        'media' => 'Media',
        'files' => 'Fișiere',
        'links' => 'Linkuri',
        'music' => 'Muzică',
        'voice' => 'Vocale',
        'shared' => 'Media partajată',
        'date' => 'Data',
        'show_in_chat' => 'Arată în conversație',
        'download' => 'Descarcă',
        'file_name' => 'Caută după numele fișierului',
        'hint' => 'Scrie pentru a căuta în mesaje',
    ],

    'calendar' => [
        'choose_month' => 'Alege luna și anul',
        'previous_year' => 'Anul anterior',
        'next_year' => 'Anul următor',
        'clear' => 'Șterge data',
    ],

    'chat_menu' => [
        'no_reply' => 'Nu e nevoie de răspuns',
        'open' => 'Deschide',
        'read' => 'Marchează ca citit',
        'unread' => 'Marchează ca necitit',
        'info' => 'Informații',
        'cancel' => 'Anulează',
    ],

    'mute' => [
        'mute' => 'Dezactivează notificările',
        'unmute' => 'Activează notificările',
        'muted' => 'Notificări dezactivate',
        'mentions' => 'Mențiunile despre tine notifică în continuare.',
        'hour' => 'Timp de 1 oră',
        'hours' => 'Timp de 8 ore',
        'week' => 'Timp de 1 săptămână',
        'forever' => 'Până le activez',
    ],

    'history' => [
        'unread' => 'Mesaje necitite',
        'first_unread' => 'Primul mesaj necitit',
        'latest' => 'Mergi la cele mai noi mesaje',
        'latest_new' => 'Mergi la cele mai noi mesaje (noi: :count)',
    ],

    'reorder' => [
        'earlier' => 'Mută :file mai în față',
        'later' => 'Mută :file mai în spate',
        'moved' => ':file mutat pe poziția :position din :total',
    ],

    'next_unread' => [
        'pull' => 'Trageți în sus pentru următoarea conversație necitită',
        'release' => 'Eliberați pentru a deschide următoarea conversație',
        'none' => 'Nu mai există conversații necitite',
    ],

    'mentions' => [
        'label' => 'Menționează un membru',
    ],
];
