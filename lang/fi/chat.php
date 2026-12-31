<?php

return [

    'labels' => [
        'tampered' => 'Viestiä ei voi näyttää: se ei läpäissyt turvatarkistusta.',
        'self_read_only' => 'Tallennetut viestit on säilytyspaikka: välitä tänne viestit, jotka haluat säilyttää.',
        'writing_unavailable' => 'Tässä näkymässä ei voi vielä kirjoittaa.',
        'only_admins_can_send' => 'Vain ylläpitäjät voivat lähettää viestejä',
        'video_unsupported' => 'Selaimesi ei tue HTML5-videoita.',
        'validation_error' => 'Tarkistusvirhe: :error',
        'upload_failed' => 'Tiedoston lähettäminen epäonnistui.',
        'this_app' => 'tämä sovellus',
        'edited' => 'muokattu',
        'message_actions' => 'Viestin toiminnot',
        'you_replied_to_yourself' => 'Vastasit omaan viestiisi',
        'participant_replied_to_you' => ':sender vastasi sinulle',
        'participant_replied_to_themself' => ':sender vastasi omaan viestiinsä',
        'participant_replied_other_participant' => ':sender vastasi käyttäjälle :receiver',
        'you' => 'Sinä',
        'user' => 'Käyttäjä',
        'replying_to' => 'Vastaus käyttäjälle :participant',
        'replying_to_yourself' => 'Vastaus omaan viestiisi',
        'attachment' => 'Liite',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Viesti',
            'placeholder' => 'Kirjoita viesti',
        ],
        'media' => [
            'label' => 'Media',
            'placeholder' => 'Media',
        ],
        'files' => [
            'label' => 'Tiedostot',
            'placeholder' => 'Tiedostot',
        ],
    ],

    'message_groups' => [
        'today' => 'Tänään',
        'yesterday' => 'Eilen',
    ],

    'date_formats' => [
        'date' => 'j.n.Y',
        'date_time' => 'j.n.Y G:i',
    ],

    'emoji_picker' => [
        'categoriesLabel' => 'Luokat',
        'emojiUnsupportedMessage' => 'Selaimesi ei tue värillisiä emojeita.',
        'favoritesLabel' => 'Suosikit',
        'loadingMessage' => 'Ladataan…',
        'networkErrorMessage' => 'Emojien lataaminen epäonnistui.',
        'regionLabel' => 'Emojivalitsin',
        'searchDescription' => 'Selaa hakutuloksia ylä- ja alanuolilla ja vahvista valinta Enter-näppäimellä.',
        'searchLabel' => 'Hae',
        'searchResultsLabel' => 'Hakutulokset',
        'skinToneDescription' => 'Kun valikko on auki, selaa vaihtoehtoja ylä- ja alanuolilla ja vahvista valinta Enter-näppäimellä.',
        'skinToneLabel' => 'Valitse ihonsävy (nykyinen: {skinTone})',
        'skinTonesLabel' => 'Ihonsävyt',
        'skinTones' => [
            'Oletus',
            'Vaalea',
            'Melko vaalea',
            'Keskisävy',
            'Melko tumma',
            'Tumma',
        ],
        'categories' => [
            'custom' => 'Mukautetut',
            'smileys-emotion' => 'Hymiöt ja tunteet',
            'people-body' => 'Ihmiset ja keho',
            'animals-nature' => 'Eläimet ja luonto',
            'food-drink' => 'Ruoka ja juoma',
            'travel-places' => 'Matkailu ja paikat',
            'activities' => 'Aktiviteetit',
            'objects' => 'Esineet',
            'symbols' => 'Symbolit',
            'flags' => 'Liput',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Kopioi',
            'success_message' => 'Viesti kopioitu',
            'prompt' => 'Kopioi viesti',
        ],
        'download_attachment' => [
            'label' => 'Lataa',
        ],
        'edit_message' => [
            'label' => 'Muokkaa',
            'heading' => 'Muokkaa viestiä',
            'save' => 'Tallenna',
            'cancel' => 'Peruuta',
        ],
        'react' => [
            'label' => 'Reagoi emojilla :emoji',
        ],
        'open_group_info' => [
            'label' => 'Ryhmän tiedot',
        ],
        'open_chat_info' => [
            'label' => 'Keskustelun tiedot',
        ],
        'close_chat' => [
            'label' => 'Sulje keskustelu',
        ],
        'clear_chat' => [
            'label' => 'Tyhjennä keskusteluhistoria',
            'confirmation_message' => 'Haluatko tyhjentää keskusteluhistorian? Historia poistuu vain sinulta. Muut osallistujat näkevät viestit edelleen.',
        ],
        'delete_chat' => [
            'label' => 'Poista keskustelu',
            'confirmation_message' => 'Haluatko poistaa tämän keskustelun? Se poistuu vain sinulta. Muut osallistujat näkevät sen edelleen.',
        ],
        'delete_for_everyone' => [
            'label' => 'Poista kaikilta',
            'confirmation_message' => 'Oletko varma?',
        ],
        'delete_for_me' => [
            'label' => 'Poista minulta',
            'confirmation_message' => 'Oletko varma?',
        ],
        'delete_message' => [
            'label' => 'Poista',
            'heading' => 'Poistetaanko viesti?',
            'heading_many' => 'Poistetaanko valitut viestit?',
            'also_for' => 'Poista myös käyttäjältä :name',
            'cancel' => 'Peruuta',
            'confirm' => 'Poista',
            'deleted_quote' => 'Viesti poistettu',
        ],
        'forward' => [
            'label' => 'Välitä',
            'select' => 'Valitse',
            'from' => 'Välitetty käyttäjältä',
            'heading' => 'Välitä viestit (:count)',
            'search' => 'Hae keskusteluja ja ihmisiä',
            'saved' => 'Tallennetut viestit',
            'hide_name' => 'Piilota lähettäjän nimi',
            'hide_captions' => 'Piilota kuvatekstit',
            'comment' => 'Lisää kommentti',
            'send' => 'Lähetä',
            'sent' => 'Välitetty. Keskusteluja: :count',
            'file_failed' => 'Ei välitetty: tämä palvelin ei pystynyt käsittelemään yhtä tiedostoista.',
            'cancel' => 'Peruuta',
            'selected' => 'Valittu:',
        ],
        'quote' => [
            'label' => 'Lainaa',
            'heading' => 'Valitse lainattava kohta',
            'confirm' => 'Lainaa valinta',
            'cancel' => 'Peruuta',
            'jump' => 'Näytä lainattu viesti',
        ],
        'reply' => [
            'label' => 'Vastaa',
        ],
        'exit_group' => [
            'label' => 'Poistu ryhmästä',
            'confirmation_message' => 'Haluatko poistua tästä ryhmästä?',
        ],
        'upload_file' => [
            'label' => 'Tiedosto',
        ],
        'upload_media' => [
            'label' => 'Kuvat ja videot',
        ],
    ],

    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Et voi poistua yksityiskeskustelusta tai keskustelusta itsesi kanssa.',
        'owner_cannot_exit_conversation' => 'Omistaja ei voi poistua keskustelusta.',
        'rate_limit' => 'Liian monta yritystä. Odota hetki ja yritä uudelleen.',
        'conversation_not_found' => 'Keskustelua ei löytynyt.',
        'conversation_id_required' => 'Keskustelun tunniste vaaditaan.',
        'invalid_conversation_input' => 'Keskustelun tiedot ovat virheelliset.',
        'replies_unavailable' => 'Tähän keskusteluun ei voi lähettää viestejä.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Liite on piilotettu, kunnes hyväksyt pyynnön.',
            'heading' => 'Viestipyyntö',
            'description' => 'Avaa keskustelu ja hyväksy pyyntö, niin voit vastata.',
            'outgoing_notice' => 'Tämä viestipyyntö odottaa vielä vastausta. Vastaanottaja voi lukea keskustelun ennen siihen liittymistä.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Hyväksy',
            ],
            'dismiss' => [
                'label' => 'Hylkää',
            ],
        ],
        'messages' => [
            'accepted' => 'Viestipyyntö hyväksytty.',
            'dismissed' => 'Viestipyyntö hylätty.',
            'accept_required' => 'Hyväksy viestipyyntö ennen viestien lähettämistä.',
            'unavailable' => 'Et voi juuri nyt lähettää viestipyyntöä tälle henkilölle.',
            'pending_limit' => 'Viestien enimmäismäärä ennen pyynnön hyväksymistä: :limit. Viestejä jäljellä: :remaining.',
            'some_not_sent' => 'Viestiä ei lähetetty :count vastaanottajalle, koska viestipyyntöä ei voi lähettää juuri nyt.',
        ],
    ],

    'info' => [
        'heading' => [
            'label' => 'Keskustelun tiedot',
        ],
        'actions' => [
            'message' => ['label' => 'Viesti'],
            'search' => ['label' => 'Haku'],
            'more' => ['label' => 'Lisää'],
            'delete_chat' => [
                'label' => 'Poista keskustelu',
                'confirmation_message' => 'Haluatko poistaa tämän keskustelun? Se poistuu vain sinulta. Muut osallistujat näkevät sen edelleen.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Vain yksityiskeskustelut ja keskustelut itsesi kanssa ovat sallittuja.',
        ],
    ],

    'group' => [
        'verified' => 'Vahvistettu ryhmä',
        'announcement' => 'Tiedote',
        'invite_message' => [
            'labels' => [
                'type' => 'Kutsu ryhmäkeskusteluun',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Näytä ryhmä',
                ],
            ],
        ],
        'info' => [
            'heading' => [
                'label' => 'Ryhmän tiedot',
            ],
            'labels' => [
                'members' => 'Jäsenet',
                'add_description' => 'Lisää ryhmälle kuvaus',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Ryhmän nimi',
                    'placeholder' => 'Anna nimi',
                ],
                'description' => [
                    'label' => 'Kuvaus',
                    'placeholder' => 'Valinnainen',
                ],
                'photo' => [
                    'label' => 'Kuva',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Haluatko poistaa kuvan?',
                ],
                'delete_group' => [
                    'label' => 'Poista ryhmä',
                    'confirmation_message' => 'Haluatko poistaa tämän ryhmän?',
                    'helper_text' => 'Poista ensin kaikki jäsenet, jotta voit poistaa ryhmän.',
                ],
                'add_members' => [
                    'label' => 'Lisää jäseniä',
                ],
                'group_permissions' => [
                    'label' => 'Ryhmän oikeudet',
                ],
                'invite_via_link' => [
                    'label' => 'Kutsu ryhmän linkillä',
                ],
                'exit_group' => [
                    'label' => 'Poistu ryhmästä',
                    'confirmation_message' => 'Haluatko poistua tästä ryhmästä?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Sinulla ei ole oikeutta muokata tätä ryhmää.',
                'invalid_conversation_type_error' => 'Vain ryhmäkeskustelut ovat sallittuja.',
            ],
        ],
        'members' => [
            'heading' => [
                'label' => 'Jäsenet',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Hae',
                    'placeholder' => 'Hae jäseniä',
                ],
            ],
            'labels' => [
                'members' => 'Jäsenet',
                'owner' => 'Omistaja',
                'admin' => 'Ylläpitäjä',
                'no_members_found' => 'Jäseniä ei löytynyt',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Lähetä viesti itsellesi',
                ],
                'send_message_to_member' => [
                    'label' => 'Lähetä viesti käyttäjälle :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Poista ylläpito-oikeudet',
                    'confirmation_message' => 'Haluatko poistaa ylläpito-oikeudet käyttäjältä :member?',
                ],
                'make_admin' => [
                    'label' => 'Tee ylläpitäjäksi',
                    'confirmation_message' => 'Haluatko tehdä käyttäjästä :member ylläpitäjän?',
                ],
                'remove_from_group' => [
                    'label' => 'Poista',
                    'confirmation_message' => 'Haluatko poistaa käyttäjän :member tästä ryhmästä?',
                ],
                'block_member' => [
                    'label' => 'Estä jäsen',
                    'confirmation_message' => 'Haluatko estää käyttäjän :member tässä ryhmässä?',
                ],
                'ban_member' => [
                    'label' => 'Estä jäsen',
                    'confirmation_message' => 'Haluatko estää käyttäjän :member tässä ryhmässä?',
                ],
                'past_members' => [
                    'label' => 'Entiset jäsenet',
                ],
                'blocked_members' => [
                    'label' => 'Estetyt jäsenet',
                ],
                'banned_members' => [
                    'label' => 'Estetyt jäsenet',
                ],
                'load_more' => [
                    'label' => 'Lataa lisää',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Vain ryhmäkeskustelut ovat sallittuja.',
            ],
        ],
        'add_members' => [
            'heading' => [
                'label' => 'Lisää jäseniä',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Hae',
                    'placeholder' => 'Hae',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Tallenna',
                ],
                'invite_via_link' => [
                    'label' => 'Kutsu ryhmään linkillä',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Vain ryhmäkeskustelut ovat sallittuja.',
                'members_limit_error' => 'Jäsenten enimmäismäärä on :count.',
                'member_already_exists' => 'Jo ryhmässä',
                'member_blocked' => 'Estetty tässä ryhmässä',
                'group_add_privacy_denied' => 'Käyttäjän :member yksityisyysasetukset estävät hänen lisäämisensä ryhmiin.',
                'group_add_contacts_only' => 'Et voi lisätä käyttäjää :member, koska ette ole vielä keskustelleet.',
                'group_add_contacts_only_invite' => 'Et voi lisätä käyttäjää :member, koska ette ole vielä keskustelleet. Lähetä hänelle ryhmän kutsulinkki.',
                'contacts_only_hint' => 'Voit lisätä vain henkilöitä, joiden kanssa olet jo keskustellut.',
                'contacts_only_hint_invite' => 'Voit lisätä vain henkilöitä, joiden kanssa olet jo keskustellut. Muut voivat liittyä kutsulinkin kautta.',
                'contacts_only_hint_after_create' => 'Voit lisätä vain henkilöitä, joiden kanssa olet jo keskustellut. Luo ryhmä ja jaa sitten kutsulinkki muille.',
                'contacts_only_label' => 'Ei vielä keskusteluissasi',
            ],
        ],
        'permissions' => [
            'heading' => [
                'label' => 'Oikeudet',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Hae',
                    'placeholder' => 'Hae',
                ],
            ],
            'labels' => [
                'members_can' => 'Jäsenet voivat',
                'admins_can' => 'Ylläpitäjät voivat',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Muokata ryhmän tietoja',
                    'helper_text' => 'Tietoihin kuuluvat nimi, kuvake ja kuvaus.',
                ],
                'send_messages' => [
                    'label' => 'Lähettää viestejä',
                ],
                'add_other_members' => [
                    'label' => 'Lisätä muita jäseniä',
                ],
                'invite_others_via_link' => [
                    'label' => 'Kutsua muita linkillä',
                    'helper_text' => 'Salli jäsenten kopioida ja lähettää ryhmän ensisijainen kutsulinkki.',
                ],
                'admin_approval' => [
                    'label' => 'Hyväksyä uusia jäseniä',
                    'helper_text' => 'Edellytä ylläpitäjän hyväksyntää niiltä, jotka liittyvät kutsulinkin kautta.',
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Kutsulinkit',
            ],
            'labels' => [
                'description' => 'Kuka tahansa, jolla on tili, voi avata jonkin näistä linkeistä. Ryhmän asetukset määräävät, miten liittyminen tapahtuu.',
                'primary_link' => 'Ensisijainen linkki',
                'admin_approval_enabled' => 'Tähän ryhmään liittyminen edellyttää ylläpitäjän hyväksyntää.',
                'admin_approval_disabled' => 'Tähän ryhmään liittyminen ei edellytä ylläpitäjän hyväksyntää.',
                'primary_link_usage_empty' => 'Kukaan ei ole vielä liittynyt',
                'primary_link_usage_limited' => 'Käyttökerrat: :usages / :limit',
                'primary_link_usage_total' => 'Liittyneitä tähän mennessä: :usages',
                'group_access' => 'Ryhmään pääsy',
                'group_access_requires_approval' => 'Linkin avanneet tarvitsevat ylläpitäjän hyväksynnän ennen ryhmään liittymistä.',
                'group_access_open' => 'Linkin avanneet voivat liittyä heti.',
                'join_requests' => 'Liittymispyynnöt',
                'join_requests_helper' => 'Tarkista, ketkä ovat pyytäneet päästä ryhmään.',
                'additional_links' => 'Lisälinkit',
                'additional_links_helper' => 'Luo lisää kutsulinkkejä ja määritä kullekin oma voimassaoloaika ja käyttöraja.',
                'additional_link_usage_limited' => 'Käyttökerrat: :usages / :limit',
                'additional_link_usage_total' => 'Käyttökerrat: :usages',
                'additional_link_expires' => 'Vanhenee :time',
                'additional_link_never_expires' => 'Ei vanhene',
                'additional_links_empty' => 'Lisälinkkejä ei vielä ole. Luo linkki kampanjaa tai tilapäistä kutsua varten tai kutsu uusia jäseniä yksityisesti.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Ryhmän oikeudet',
                ],
                'send_via_chat' => [
                    'label' => 'Lähetä linkki keskusteluun',
                ],
                'copy_link' => [
                    'label' => 'Kopioi linkki',
                ],
                'reset_link' => [
                    'label' => 'Vaihda kutsulinkki',
                ],
                'create_new_link' => [
                    'label' => 'Luo uusi linkki',
                ],
                'load_more' => [
                    'label' => 'Lataa lisää',
                ],
            ],
            'messages' => [
                'copied_success' => 'Kutsulinkki kopioitu.',
                'copy_prompt' => 'Kopioi tämä linkki',
                'reset_success' => 'Ryhmän kutsulinkki vaihdettu.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Uusi kutsulinkki',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Linkin nimi (valinnainen)',
                        'helper_text' => 'Vain ylläpitäjät näkevät tämän nimen.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Linkin voimassaoloaika',
                    ],
                    'usage' => [
                        'label' => 'Liittyjien enimmäismäärä',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 tunti',
                        '1_day' => '1 päivä',
                        '1_week' => '1 viikko',
                        'never' => 'Ei koskaan',
                    ],
                    'usage' => [
                        'unlimited' => 'Rajaton',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Ryhmän pääsyasetukset ovat edelleen voimassa. Julkisiin ryhmiin voi liittyä heti. Yksityisiin tai hyväksyntää edellyttäviin ryhmiin lähetetään liittymispyyntö.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Luo linkki',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Kutsulinkki luotu.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Kutsulinkki',
                ],
                'labels' => [
                    'link' => 'Linkki',
                    'created_by' => 'Linkin luoja',
                    'unknown' => 'Tuntematon',
                    'uses' => 'Käyttökerrat',
                    'limit' => 'Raja',
                    'unlimited' => 'Rajaton',
                    'expires' => 'Vanhenee',
                    'never' => 'Ei koskaan',
                    'keep_current' => 'Säilytä nykyinen: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Muokkaa linkkiä',
                    ],
                    'save' => [
                        'label' => 'Tallenna muutokset',
                    ],
                    'copy_link' => [
                        'label' => 'Kopioi linkki',
                    ],
                    'share_link' => [
                        'label' => 'Jaa linkki',
                    ],
                    'revoke' => [
                        'label' => 'Peruuta linkki',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Kutsulinkki päivitetty.',
                    'limit_too_low' => 'Valitse raja, joka on suurempi kuin tähänastiset käytöt (:count).',
                    'copied_success' => 'Kutsulinkki kopioitu.',
                    'copy_prompt' => 'Kopioi tämä linkki',
                    'revoke_confirmation' => 'Haluatko peruuttaa tämän kutsulinkin?',
                    'revoked_success' => 'Kutsulinkki peruutettu.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Lähetä kutsulinkki',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Hae käyttäjiä',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Lähetä',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Liity ryhmään :group tällä kutsulinkillä: :url',
                    'unavailable_left' => ':member poistui ryhmästä. Hänen on avattava kutsulinkki itse liittyäkseen uudelleen.',
                    'unavailable_removed' => ':member poistettiin ryhmästä, joten hänelle ei voi lähettää ryhmän kutsulinkkiä.',
                    'unavailable_blocked' => ':member on estetty ryhmässä, joten hänelle ei voi lähettää ryhmän kutsulinkkiä.',
                    'sent_success' => 'Kutsulinkki lähetettiin :count keskusteluun.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Sinut on kutsuttu ryhmään',
                    'group_fallback' => 'Ryhmä',
                    'invite_title' => 'Kutsu ryhmäkeskusteluun',
                    'members_count' => 'Jäseniä: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Peruuta',
                    ],
                    'continue' => [
                        'label' => 'Jatka',
                    ],
                    'join_group' => [
                        'label' => 'Liity ryhmään',
                    ],
                    'request_to_join' => [
                        'label' => 'Pyydä päästä ryhmään',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Sinut on kutsuttu tähän ryhmään sovelluksessa :app.',
                    'join_directly' => 'Pääset ryhmään heti tällä kutsulinkillä.',
                    'request_required' => 'Ylläpitäjien on hyväksyttävä uudet jäsenet ennen kuin he voivat liittyä ryhmään.',
                    'request_pending' => 'Liittymispyyntösi odottaa ylläpitäjän hyväksyntää.',
                    'request_submitted' => 'Liittymispyyntösi on lähetetty ryhmän ylläpitäjille.',
                    'join_blocked' => 'Et voi juuri nyt liittyä ryhmään tällä kutsulinkillä.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Liittymispyynnöt',
                ],
                'labels' => [
                    'description' => 'Tarkista ja käsittele kutsulinkin kautta saapuneet liittymispyynnöt.',
                    'review' => 'Tarkista',
                    'summary' => 'liittymispyyntö|liittymispyyntöä',
                    'unknown_user' => 'Tuntematon käyttäjä',
                    'requested_at' => 'Pyyntö lähetetty :time',
                    'via_invite_link' => 'kutsulinkin kautta',
                    'empty_state' => 'Odottavia liittymispyyntöjä ei ole.',
                    'count' => ':count liittymispyyntö|:count liittymispyyntöä',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Lisää ryhmään',
                    ],
                    'approve_all' => [
                        'label' => 'Hyväksy kaikki',
                        'confirmation_message' => 'Haluatko hyväksyä kaikki odottavat liittymispyynnöt?',
                    ],
                    'dismiss' => [
                        'label' => 'Hylkää',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Sulje ilmoitus liittymispyynnöistä',
                    ],
                    'dismiss_all' => [
                        'label' => 'Hylkää kaikki',
                        'confirmation_message' => 'Haluatko hylätä kaikki odottavat liittymispyynnöt?',
                    ],
                    'load_more' => [
                        'label' => 'Lataa lisää',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Hyväksymättä jääneet pyynnöt: :count. Ryhmä on täynnä tai kutsulinkki ei enää ole voimassa.',
                    'invite_inactive' => 'Kutsulinkki ei ole enää voimassa, joten pyyntöä ei voi hyväksyä.',
                    'approved_success' => 'Liittymispyyntö hyväksytty.',
                    'approved_all_success' => ':count liittymispyyntö hyväksytty.|:count liittymispyyntöä hyväksytty.',
                    'dismissed_success' => 'Liittymispyyntö hylätty.',
                    'dismissed_all_success' => ':count liittymispyyntö hylätty.|:count liittymispyyntöä hylätty.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Liity ryhmään',
                ],
                'labels' => [
                    'default_group_name' => 'Ryhmä',
                    'members_count' => ':count jäsen|:count jäsentä',
                    'more_members' => 'Vielä :count jäsen|Vielä :count jäsentä',
                    'already_member' => 'Olet jo tämän ryhmän jäsen.',
                    'join_blocked' => 'Et voi juuri nyt liittyä ryhmään tällä kutsulla.',
                    'pending_review' => 'Liittymispyyntösi odottaa jo ylläpitäjän käsittelyä.',
                    'requires_approval' => 'Uudet jäsenet tarvitsevat ylläpitäjän hyväksynnän liittyäkseen ryhmään.',
                    'open_access' => 'Voit liittyä ryhmään heti.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Peruuta',
                    ],
                    'open_group' => [
                        'label' => 'Avaa ryhmä',
                    ],
                    'request_pending' => [
                        'label' => 'Pyyntö odottaa käsittelyä',
                    ],
                    'request_to_join' => [
                        'label' => 'Pyydä päästä ryhmään',
                    ],
                    'join_group' => [
                        'label' => 'Liity ryhmään',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Tämä kutsulinkki ei ole enää voimassa.',
                    'join_blocked' => 'Et voi juuri nyt liittyä ryhmään tällä kutsulla.',
                    'pending_request' => 'Liittymispyyntösi odottaa jo käsittelyä.',
                    'request_sent' => 'Liittymispyyntösi on lähetetty ylläpitäjille.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Entiset jäsenet',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Hae entisiä jäseniä',
                ],
            ],
            'labels' => [
                'no_results' => 'Entisiä jäseniä ei löytynyt',
                'reason_left' => 'Poistui ryhmästä',
                'reason_removed' => 'Ylläpitäjä poisti ryhmästä',
                'reason_blocked' => 'Ylläpitäjä esti',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Estetyt jäsenet',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Hae estettyjä jäseniä',
                ],
            ],
            'labels' => [
                'no_results' => 'Estettyjä jäseniä ei löytynyt',
                'helper' => 'Estetyt jäsenet eivät voi liittyä uudelleen ennen kuin esto poistetaan.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Poista esto',
                    'confirmation_message' => 'Haluatko poistaa eston käyttäjältä :member?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member voi taas liittyä ryhmään kutsulinkin kautta.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Estetyt jäsenet',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Hae estettyjä jäseniä',
                ],
            ],
            'labels' => [
                'no_results' => 'Estettyjä jäseniä ei löytynyt',
                'helper' => 'Estetyt jäsenet eivät voi liittyä uudelleen ennen kuin esto poistetaan.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Poista esto',
                    'confirmation_message' => 'Haluatko poistaa eston käyttäjältä :member?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member voi taas liittyä ryhmään kutsulinkin kautta.',
            ],
        ],
    ],

    'accessibility' => [
        'loading' => 'Ladataan…',
        'unread_count' => 'Lukemattomien viestien määrä',
        'unread_dot' => 'Lukemattomia viestejä',
        'disappearing' => 'Katoavat viestit',
        'close' => 'Sulje',
        'back' => 'Takaisin',
        'message' => 'Viesti',
        'chat_options' => 'Keskustelun asetukset',
        'more_options' => 'Lisää vaihtoehtoja',
        'new_chat' => 'Uusi keskustelu',
        'home' => 'Etusivu',
        'emoji' => 'Valitse emoji',
        'attach' => 'Liitä',
        'send' => 'Lähetä',
        'send_like' => 'Lähetä tykkäys',
        'remove_upload' => 'Poista :file',
        'cancel_reply' => 'Peruuta vastaus',
        'play' => 'Toista',
        'pause' => 'Keskeytä',
        'mute' => 'Mykistä',
        'download' => 'Lataa :file',
        'add_media' => 'Lisää kuvia ja videoita',
        'add_files' => 'Lisää tiedostoja',
        'group_photo' => 'Ryhmän kuva',
        'delete_photo' => 'Poista kuva',
        'edit_group_name' => 'Muokkaa ryhmän nimeä',
        'save_group_name' => 'Tallenna ryhmän nimi',
        'edit_description' => 'Muokkaa kuvausta',
        'save_description' => 'Tallenna kuvaus',
        'link_options' => 'Linkin asetukset',
        'link_name' => 'Linkin nimi',
        'remove_member' => 'Poista käyttäjä :member',
        'member_actions' => 'Käyttäjän :member toiminnot',
        'search_conversations' => 'Hae keskusteluja',
    ],

    'recording' => [
        'delete_question' => 'Poistetaanko tämä tallenne?',
        'keep' => 'Säilytä',
        'voice_message' => 'Ääniviesti',
        'video_message' => 'Videoviesti',
        'record_voice' => 'Äänitä ääniviesti',
        'record_video' => 'Kuvaa videoviesti',
        'recorder' => 'Tallennin',
        'starting' => 'Salli käyttö jatkaaksesi…',
        'recording' => 'Tallennetaan',
        'paused' => 'Keskeytetty',
        'sending' => 'Lähetetään…',
        'start' => 'Aloita tallennus',
        'pause' => 'Keskeytä',
        'resume' => 'Jatka',
        'stop' => 'Lopeta',
        'retake' => 'Tallenna uudelleen',
        'delete' => 'Poista',
        'send' => 'Lähetä',
        'preview' => 'Kuuntele tai katso ennen lähettämistä',
        'live_preview' => 'Kameran esikatselu',
        'camera_label' => 'Kamera',
        'microphone_label' => 'Mikrofoni',
        'camera' => 'Kamera :number',
        'microphone' => 'Mikrofoni :number',
        'seek' => 'Kelaus',
        'fullscreen' => 'Koko näyttö',
        'audio_unsupported' => 'Selaimesi ei voi toistaa tätä ääntä.',
        'denied' => 'Kameran tai mikrofonin käyttö estettiin. Salli se selaimen asetuksista.',
        'no_device' => 'Kameraa tai mikrofonia ei ole saatavilla.',
        'unsupported' => 'Selaimesi ei tue tallennusta.',
        'insecure' => 'Tallennus vaatii suojatun (HTTPS) yhteyden.',
        'failed' => 'Tallennetta ei voitu lähettää. Yritä uudelleen.',
        'too_large' => 'Video on suurempi kuin :size Mt.',
        'too_long' => 'Video on pidempi kuin :seconds sekuntia.',
        'unavailable' => 'Tämä palvelin ei voi vastaanottaa ääni- eikä videoviestejä.',
    ],

    'drop' => [
        'here' => 'Liitä tiedostot pudottamalla ne tähän',
        'busy' => 'Odota, että nykyinen lataus valmistuu.',
        'unavailable' => 'Tähän ei voi liittää tiedostoja.',
    ],
    'important' => [
        'mark' => 'Merkitse tärkeäksi',
        'unmark' => 'Poista merkintä',
        'badge' => 'Tärkeä',
        'title' => 'Tärkeät viestit',
        'empty' => 'Tärkeiksi merkitsemäsi viestit näkyvät täällä. Vain sinä näet ne.',
        'more' => 'Näytä lisää',
    ],

    'pins' => [
        'title' => 'Kiinnitetty viesti',
        'pin' => 'Kiinnitä',
        'unpin' => 'Irrota',
        'all' => 'Kiinnitetyt viestit',
        'close' => 'Sulje',
        'unpin_all' => 'Irrota kaikki',
        'heading' => 'Kiinnitetäänkö tämä viesti?',
        'also_for' => 'Kiinnitä myös käyttäjälle :name',
        'cancel' => 'Peruuta',
        'you_pinned' => 'Kiinnitit viestin',
        'pinned_by' => ':name kiinnitti viestin',
        'line' => 'Kiinnitti viestin',
    ],

    'reactions' => [
        'more' => 'Lisää reaktioita',
        'title' => 'Reaktiot',
        'quick' => 'Kaksoisnapautuksen reaktio',
        'change' => 'Vaihda',
        'choose' => 'Valitse kaksoisnapautuksen reaktio',
        'off' => 'Pois',
        'close' => 'Sulje',
    ],

    'read_info' => [
        'today' => 'Luettu: tänään klo :time',
        'yesterday' => 'Luettu: eilen klo :time',
        'on' => 'Luettu: :date klo :time',
        'read' => 'Luettu',
        'seen_by' => 'Nähneet: :count',
    ],

    'search' => [
        'title' => 'Hae viesteistä',
        'placeholder' => 'Hae',
        'close' => 'Sulje',
        'older' => 'Vanhempi osuma',
        'newer' => 'Uudempi osuma',
        'counter' => ':current / :total',
        'none' => 'Mitään ei löytynyt',
        'from' => 'Lähettäjä',
        'members' => 'Hae jäseniä',
        'anyone' => 'Kaikki',
        'calendar' => 'Siirry päivämäärään',
        'previous_month' => 'Edellinen kuukausi',
        'next_month' => 'Seuraava kuukausi',
        'list' => 'Näytä luettelona',
        'more' => 'Lataa lisää',
        'all' => 'Kaikki',
        'media' => 'Media',
        'files' => 'Tiedostot',
        'links' => 'Linkit',
        'music' => 'Musiikki',
        'voice' => 'Ääniviestit',
        'shared' => 'Jaettu media',
        'date' => 'Päivämäärä',
        'show_in_chat' => 'Näytä keskustelussa',
        'download' => 'Lataa',
        'file_name' => 'Hae tiedostonimellä',
        'hint' => 'Kirjoita hakeaksesi viesteistä',
    ],

    'calendar' => [
        'choose_month' => 'Valitse kuukausi ja vuosi',
        'previous_year' => 'Edellinen vuosi',
        'next_year' => 'Seuraava vuosi',
        'clear' => 'Tyhjennä päivämäärä',
    ],

    'chat_menu' => [
        'no_reply' => 'Vastausta ei tarvita',
        'open' => 'Avaa',
        'read' => 'Merkitse luetuksi',
        'unread' => 'Merkitse lukemattomaksi',
        'info' => 'Tiedot',
        'cancel' => 'Peruuta',
    ],

    'mute' => [
        'mute' => 'Mykistä ilmoitukset',
        'unmute' => 'Poista mykistys',
        'muted' => 'Mykistetty',
        'mentions' => 'Maininnoista ilmoitetaan silti.',
        'hour' => '1 tunniksi',
        'hours' => '8 tunniksi',
        'week' => '1 viikoksi',
        'forever' => 'Kunnes otan käyttöön',
    ],

    'history' => [
        'unread' => 'Lukemattomat viestit',
        'first_unread' => 'Ensimmäinen lukematon viesti',
        'latest' => 'Siirry uusimpiin viesteihin',
        'latest_new' => 'Siirry uusimpiin viesteihin (uusia: :count)',
    ],

    'reorder' => [
        'earlier' => 'Siirrä :file aiemmaksi',
        'later' => 'Siirrä :file myöhemmäksi',
        'moved' => ':file siirretty kohtaan :position/:total',
    ],

    'next_unread' => [
        'pull' => 'Vedä ylös nähdäksesi seuraavan lukemattoman keskustelun',
        'release' => 'Avaa seuraava keskustelu vapauttamalla',
        'none' => 'Ei muita lukemattomia keskusteluja',
    ],

    'mentions' => [
        'label' => 'Mainitse jäsen',
    ],
];
