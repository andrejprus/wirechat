<?php

return [

    /**-------------------------
     * Chat
     *------------------------*/
    'labels' => [
        'tampered' => 'Bu ileti gösterilemiyor: güvenlik denetiminden geçemedi.',
        'self_read_only' => 'Kayıtlı Mesajlar yalnızca saklama içindir: saklamak istediğiniz mesajları buraya iletin.',
        'writing_unavailable' => 'Bu görünümde henüz yazılamıyor.',
        'only_admins_can_send' => 'Yalnızca yöneticiler mesaj gönderebilir',
        'video_unsupported' => 'tarayıcınız HTML5 videoyu desteklemiyor',
        'validation_error' => 'Doğrulama hatası: :error',
        'upload_failed' => 'Dosya yüklenemedi.',
        'this_app' => 'bu uygulama',
        'edited' => 'düzenlendi',
        'message_actions' => 'Mesaj işlemleri',

        'you_replied_to_yourself' => 'Kendinize cevap verdiniz',
        'participant_replied_to_you' => ':sender sana cevap verdi',
        'participant_replied_to_themself' => ':sender kendine cevap verdi',
        'participant_replied_other_participant' => ':sender, :receiver adlı kişiye cevap verdi',
        'you' => 'Sen',
        'user' => 'Kullanıcı',
        'replying_to' => 'Cevap veriliyor: :participant',
        'replying_to_yourself' => 'Kendinize cevap veriyorsunuz',
        'attachment' => 'Ek',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Mesaj',
            'placeholder' => 'Mesaj yazınız',
        ],
        'media' => [
            'label' => 'Medya',
            'placeholder' => 'Medya',
        ],
        'files' => [
            'label' => 'Dosyalar',
            'placeholder' => 'Dosyalar',
        ],
    ],

    'message_groups' => [
        'today' => 'Bugün',
        'yesterday' => 'Dün',
    ],

    // PHP date() formats of dates the server writes out.
    'date_formats' => [
        'date' => 'd.m.Y',
        'date_time' => 'd.m.Y H:i',
    ],

    // Interface of the emoji picker.
    'emoji_picker' => [
        'categoriesLabel' => 'Kategoriler',
        'emojiUnsupportedMessage' => 'Tarayıcınız renkli emojiyi desteklemiyor.',
        'favoritesLabel' => 'Favoriler',
        'loadingMessage' => 'Yükleniyor…',
        'networkErrorMessage' => 'Emoji yüklenemedi.',
        'regionLabel' => 'Emoji seçici',
        'searchDescription' => 'Arama sonuçları gelince yukarı ve aşağı ok tuşlarıyla seçim yapın, onaylamak için Enter’a basın.',
        'searchLabel' => 'Arama',
        'searchResultsLabel' => 'Arama sonuçları',
        'skinToneDescription' => 'Liste açıkken yukarı ve aşağı ok tuşlarıyla seçim yapın, onaylamak için Enter’a basın.',
        'skinToneLabel' => 'Cilt tonu seçin (şu anda {skinTone})',
        'skinTonesLabel' => 'Cilt tonları',
        'skinTones' => [
            'Varsayılan',
            'Açık',
            'Orta açık',
            'Orta',
            'Orta koyu',
            'Koyu',
        ],
        'categories' => [
            'custom' => 'Özel',
            'smileys-emotion' => 'Suratlar ve ifadeler',
            'people-body' => 'İnsanlar ve vücut',
            'animals-nature' => 'Hayvanlar ve doğa',
            'food-drink' => 'Yiyecek ve içecek',
            'travel-places' => 'Seyahat ve yerler',
            'activities' => 'Aktiviteler',
            'objects' => 'Nesneler',
            'symbols' => 'Semboller',
            'flags' => 'Bayraklar',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Kopyala',
            'success_message' => 'Mesaj kopyalandı',
            'prompt' => 'Mesajı kopyala',
        ],
        'download_attachment' => [
            'label' => 'İndir',
        ],
        'edit_message' => [
            'label' => 'Düzenle',
            'heading' => 'Mesajı düzenle',
            'save' => 'Kaydet',
            'cancel' => 'İptal',
        ],
        'react' => [
            'label' => ':emoji ile tepki ver',
        ],
        'open_group_info' => [
            'label' => 'Grup Bilgisi',
        ],
        'open_chat_info' => [
            'label' => 'Sohbet Bilgisi',
        ],
        'close_chat' => [
            'label' => 'Sohbeti Kapat',
        ],
        'clear_chat' => [
            'label' => 'Sohbet Geçmişini Temizle',
            'confirmation_message' => 'Sohbet geçmişini temizlemek istediğinizden emin misiniz? Bu sadece sizin sohbetinizi temizleyecektir ve diğer katılımcıları etkilemeyecektir.',
        ],
        'delete_chat' => [
            'label' => 'Sohbeti Sil',
            'confirmation_message' => 'Bu sohbeti silmek istediğinizden emin misiniz? Bu, sohbeti sadece sizin tarafınızdan kaldıracaktır, diğer katılımcılar için silinmeyecektir.',
        ],
        'delete_for_everyone' => [
            'label' => 'Herkes için sil',
            'confirmation_message' => 'Emin misiniz?',
        ],
        'delete_for_me' => [
            'label' => 'Benim için sil',
            'confirmation_message' => 'Emin misiniz?',
        ],
        'delete_message' => [
            'label' => 'Sil',
            'heading' => 'Mesaj silinsin mi?',
            'heading_many' => 'Seçilen mesajlar silinsin mi?',
            'also_for' => ':name için de sil',
            'cancel' => 'İptal',
            'confirm' => 'Sil',
            'deleted_quote' => 'Mesaj silindi',
        ],
        'forward' => [
            'label' => 'İlet',
            'select' => 'Seç',
            'from' => 'İleten:',
            'heading' => 'Mesajları ilet (:count)',
            'search' => 'Sohbet ve kişi ara',
            'saved' => 'Kayıtlı mesajlar',
            'hide_name' => 'Gönderen adını gizle',
            'hide_captions' => 'Alt yazıları gizle',
            'comment' => 'Yorum ekle',
            'send' => 'Gönder',
            'sent' => 'İletildi. Sohbet sayısı: :count',
            'file_failed' => 'İletilmedi: bu sunucu dosyalardan birini işleyemedi.',
            'cancel' => 'İptal',
            'selected' => 'Seçilen:',
        ],
        'quote' => [
            'label' => 'Alıntıla',
            'heading' => 'Alıntılanacak bölümü seçin',
            'confirm' => 'Seçileni alıntıla',
            'cancel' => 'İptal',
            'jump' => 'Alıntılanan mesajı göster',
        ],
        'reply' => [
            'label' => 'Cevapla',
        ],
        'exit_group' => [
            'label' => 'Gruptan Çık',
            'confirmation_message' => 'Bu gruptan çıkmak istediğinizden emin misiniz?',
        ],
        'upload_file' => [
            'label' => 'Dosya',
        ],
        'upload_media' => [
            'label' => 'Fotoğraflar & Videolar',
        ],
    ],

    'messages' => [

        'cannot_exit_self_or_private_conversation' => 'Kendi veya özel sohbette çıkış yapılamaz',
        'owner_cannot_exit_conversation' => 'Sohbet sahibi çıkış yapamaz',
        'rate_limit' => 'Çok fazla deneme! Lütfen yavaşlayın',
        'conversation_not_found' => 'Sohbet bulunamadı.',
        'conversation_id_required' => 'Bir sohbet ID\'si gereklidir',
        'invalid_conversation_input' => 'Geçersiz sohbet girdisi.',
        'replies_unavailable' => 'Bu konuşmada mesajlaşma kullanılamıyor.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Bu isteği kabul edene kadar ek gizli kalır.',
            'heading' => 'Mesaj isteği',
            'description' => 'Yanıt verebilmek için konuşmayı açıp isteği kabul et.',
            'outgoing_notice' => 'Bu mesaj isteği hâlâ beklemede. Alıcı konuşmaya katılmadan önce akışı inceleyebilir.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Kabul et',
            ],
            'dismiss' => [
                'label' => 'Reddet',
            ],
        ],
        'messages' => [
            'accepted' => 'Mesaj isteği kabul edildi.',
            'dismissed' => 'Mesaj isteği reddedildi.',
            'accept_required' => 'Mesaj göndermeden önce bu isteği kabul et.',
            'unavailable' => 'Şu anda bu kişiye mesaj isteği gönderemezsin.',
            'pending_limit' => 'İstek kabul edilmeden önce yalnızca :limit mesaj gönderilebilir. :remaining mesaj daha gönderebilirsin.',
            'some_not_sent' => ':count alıcıya gönderilmedi: şu anda mesaj isteği gönderilemiyor.',
        ],
    ],

    /**-------------------------
     * Info Component
     *------------------------*/
    'info' => [
        'heading' => [
            'label' => 'Sohbet Bilgisi',
        ],
        'actions' => [
            'message' => ['label' => 'Mesaj'],
            'search' => ['label' => 'Ara'],
            'more' => ['label' => 'Diğer'],
            'delete_chat' => [
                'label' => 'Sohbeti Sil',
                'confirmation_message' => 'Bu sohbeti silmek istediğinizden emin misiniz? Bu, sohbeti sadece sizin tarafınızdan kaldıracaktır, diğer katılımcılar için silinmeyecektir.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Yalnızca özel ve kendine sohbetlere izin verilir',
        ],
    ],

    /**-------------------------
     * Group Folder
     *------------------------*/
    'group' => [
        'verified' => 'Doğrulanmış grup',
        'announcement' => 'Duyuru',

        'invite_message' => [
            'labels' => [
                'type' => 'Grup sohbeti daveti',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Grubu görüntüle',
                ],
            ],
        ],

        // Group info component
        'info' => [
            'heading' => [
                'label' => 'Grup Bilgisi',
            ],
            'labels' => [
                'members' => 'Üyeler',
                'add_description' => 'Grup açıklaması ekle',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Grup Adı',
                    'placeholder' => 'Grup Adını giriniz',
                ],
                'description' => [
                    'label' => 'Açıklama',
                    'placeholder' => 'isteğe bağlı',
                ],
                'photo' => [
                    'label' => 'Fotoğraf',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Fotoğrafı silmek istediğinizden emin misiniz?',
                ],
                'delete_group' => [
                    'label' => 'Grubu Sil',
                    'confirmation_message' => 'Bu grubu silmek istediğinizden emin misiniz?',
                    'helper_text' => 'Grubu silebilmek için önce tüm grup üyelerini kaldırmanız gerekir.',
                ],
                'add_members' => [
                    'label' => 'Üye Ekle',
                ],
                'group_permissions' => [
                    'label' => 'Grup İzinleri',
                ],
                'invite_via_link' => [
                    'label' => 'Bağlantı ile Davet Et',
                ],
                'exit_group' => [
                    'label' => 'Gruptan Çık',
                    'confirmation_message' => 'Bu gruptan çıkmak istediğinizden emin misiniz?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Bu grubu düzenleme izniniz yok.',
                'invalid_conversation_type_error' => 'Yalnızca grup sohbetlerine izin verilir',
            ],
        ],
        // Members component
        'members' => [
            'heading' => [
                'label' => 'Üyeler',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Ara',
                    'placeholder' => 'Üyeleri Ara',
                ],
            ],
            'labels' => [
                'members' => 'Üyeler',
                'owner' => 'Sahibi',
                'admin' => 'Yönetici',
                'no_members_found' => 'Üye bulunamadı',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Kendine Mesaj Gönder',
                ],
                'send_message_to_member' => [
                    'label' => 'Mesaj gönder: :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Yönetici Yetkilerini Kaldır',
                    'confirmation_message' => ':member adlı üyenin yönetici yetkilerini kaldırmak istediğinizden emin misiniz?',
                ],
                'make_admin' => [
                    'label' => 'Yönetici Yap',
                    'confirmation_message' => ':member adlı üyeyi yönetici yapmak istediğinizden emin misiniz?',
                ],
                'remove_from_group' => [
                    'label' => 'Kaldır',
                    'confirmation_message' => ':member adlı üyeyi bu gruptan kaldırmak istediğinizden emin misiniz?',
                ],
                'block_member' => [
                    'label' => 'Üyeyi Yasakla',
                    'confirmation_message' => ':member kullanıcısını bu grupta yasaklamak istediğinizden emin misiniz?',
                ],
                'ban_member' => [
                    'label' => 'Üyeyi Yasakla',
                    'confirmation_message' => ':member kullanıcısını bu grupta yasaklamak istediğinizden emin misiniz?',
                ],
                'past_members' => [
                    'label' => 'Geçmiş Üyeler',
                ],
                'blocked_members' => [
                    'label' => 'Yasaklı Üyeler',
                ],
                'banned_members' => [
                    'label' => 'Yasaklı Üyeler',
                ],
                'load_more' => [
                    'label' => 'Daha fazla yükle',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Yalnızca grup sohbetlerine izin verilir',
            ],
        ],
        // add-Members component
        'add_members' => [
            'heading' => [
                'label' => 'Üye Ekle',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Ara',
                    'placeholder' => 'Ara',
                ],
            ],
            'labels' => [

            ],
            'actions' => [
                'save' => [
                    'label' => 'Kaydet',
                ],
                'invite_via_link' => [
                    'label' => 'Bağlantıyla gruba davet et',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Yalnızca grup sohbetlerine izin verilir',
                'members_limit_error' => 'En fazla üye sayısı: :count',
                'member_already_exists' => ' Zaten gruba eklenmiş',
                'member_blocked' => 'Bu gruptan yasaklandı',
                'group_add_privacy_denied' => ':member, başkalarının kendisini gruplara eklemesine izin vermiyor.',
                'group_add_contacts_only' => ':member henüz sohbetlerinde olmadığı için ekleyemezsin.',
                'group_add_contacts_only_invite' => ':member henüz sohbetlerinde olmadığı için ekleyemezsin. Bunun yerine grubun davet bağlantısını gönder.',
                'contacts_only_hint' => 'Yalnızca zaten sohbet ettiğin kişileri ekleyebilirsin.',
                'contacts_only_hint_invite' => 'Yalnızca zaten sohbet ettiğin kişileri ekleyebilirsin. Diğerleri davet bağlantısıyla katılabilir.',
                'contacts_only_hint_after_create' => 'Yalnızca zaten sohbet ettiğin kişileri ekleyebilirsin. Grubu oluştur, ardından davet bağlantısını paylaş.',
                'contacts_only_label' => 'Henüz sohbetlerinde değil',
            ],
        ],
        // permissions component
        'permissions' => [
            'heading' => [
                'label' => 'İzinler',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Ara',
                    'placeholder' => 'Ara',
                ],
            ],
            'labels' => [
                'members_can' => 'Üyeler şunları yapabilir',
                'admins_can' => 'Yöneticiler şunları yapabilir',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Grup Bilgilerini Düzenle',
                    'helper_text' => 'Bu, isim, simge ve açıklamayı içerir',
                ],
                'send_messages' => [
                    'label' => 'Mesaj Gönder',
                ],
                'add_other_members' => [
                    'label' => 'Diğer Üyeleri Ekle',
                ],
                'invite_others_via_link' => [
                    'label' => 'Bağlantıyla Davet Et',
                    'helper_text' => 'Üyelerin birincil grup davet bağlantısını kopyalamasına ve göndermesine izin ver',
                ],
                'admin_approval' => [
                    'label' => 'Yeni Üyeleri Onayla',
                    'helper_text' => 'Davet bağlantısı üzerinden katılan kişilerin yöneticiler tarafından onaylanmasını iste',
                ],
            ],
            'messages' => [
            ],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Davet Bağlantıları',
            ],
            'labels' => [
                'description' => 'Hesabı olan herkes bu bağlantılardan birini açabilir ve erişim ayarlarınıza göre grubunuza katılabilir.',
                'primary_link' => 'Birincil Bağlantı',
                'admin_approval_enabled' => 'Bu gruba katılmak için üyelerin yönetici onayına ihtiyacı var.',
                'admin_approval_disabled' => 'Bu gruba katılmak için üyelerin yönetici onayına ihtiyacı yok.',
                'primary_link_usage_empty' => 'Henüz kimse katılmadı',
                'primary_link_usage_limited' => ':usages / :limit kullanım',
                'primary_link_usage_total' => 'Şu ana kadar :usages katılım',
                'group_access' => 'Grup Erişimi',
                'group_access_requires_approval' => 'Bu bağlantıları açan kişilerin katılmadan önce yönetici onayı alması gerekir.',
                'group_access_open' => 'Bu bağlantıları açan kişiler hemen gruba katılabilir.',
                'join_requests' => 'Katılma İstekleri',
                'join_requests_helper' => 'Bu gruba katılmak isteyen kişileri inceleyin.',
                'additional_links' => 'Ek Bağlantılar',
                'additional_links_helper' => 'Kendi son kullanma süresi ve kullanım sınırı olan ek davet bağlantıları oluşturun.',
                'additional_link_usage_limited' => ':usages / :limit kullanım',
                'additional_link_usage_total' => ':usages kullanım',
                'additional_link_expires' => ':time sona erer',
                'additional_link_never_expires' => 'Süresi dolmaz',
                'additional_links_empty' => 'Henüz ek bağlantı yok. Sınırlı bir kampanya, geçici bir davet veya özel bir tanışma akışı için yeni bir tane oluşturun.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Grup izinleri',
                ],
                'send_via_chat' => [
                    'label' => 'Bağlantıyı Sohbetle Gönder',
                ],
                'copy_link' => [
                    'label' => 'Bağlantıyı Kopyala',
                ],
                'reset_link' => [
                    'label' => 'Bağlantıyı Sıfırla',
                ],
                'create_new_link' => [
                    'label' => 'Yeni Bağlantı Oluştur',
                ],
                'load_more' => [
                    'label' => 'Daha Fazla Yükle',
                ],
            ],
            'messages' => [
                'copied_success' => 'Davet bağlantısı kopyalandı.',
                'copy_prompt' => 'Bu bağlantıyı kopyala',
                'reset_success' => 'Grup davet bağlantısı sıfırlandı.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Yeni davet bağlantısı',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Bağlantı adı (isteğe bağlı)',
                        'helper_text' => 'Bu adı yalnızca yöneticiler görebilir.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Bağlantı süresi',
                    ],
                    'usage' => [
                        'label' => 'Katılım sınırı',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 saat',
                        '1_day' => '1 gün',
                        '1_week' => '1 hafta',
                        'never' => 'Süresiz',
                    ],
                    'usage' => [
                        'unlimited' => 'Sınırsız',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Onay süreci yine grubun erişim ayarlarına bağlıdır. Herkese açık gruplarda kişiler hemen katılabilir; özel veya onay gerektiren gruplarda ise katılma isteği oluşturulur.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Bağlantı oluştur',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Davet bağlantısı oluşturuldu.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Davet bağlantısı',
                ],
                'labels' => [
                    'link' => 'Bağlantı',
                    'created_by' => 'Bağlantıyı oluşturan',
                    'unknown' => 'Bilinmiyor',
                    'uses' => 'Kullanım',
                    'limit' => 'Sınır',
                    'unlimited' => 'Sınırsız',
                    'expires' => 'Sona erme',
                    'never' => 'Asla',
                    'keep_current' => 'Mevcut kalsın: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Bağlantıyı düzenle',
                    ],
                    'save' => [
                        'label' => 'Değişiklikleri kaydet',
                    ],
                    'copy_link' => [
                        'label' => 'Bağlantıyı kopyala',
                    ],
                    'share_link' => [
                        'label' => 'Bağlantıyı paylaş',
                    ],
                    'revoke' => [
                        'label' => 'Bağlantıyı iptal et',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Davet bağlantısı güncellendi.',
                    'limit_too_low' => 'Şimdiye kadarki kullanım sayısından (:count) büyük bir sınır seçin.',
                    'copied_success' => 'Davet bağlantısı kopyalandı.',
                    'copy_prompt' => 'Bu bağlantıyı kopyala',
                    'revoke_confirmation' => 'Bu davet bağlantısını iptal etmek istediğinizden emin misiniz?',
                    'revoked_success' => 'Davet bağlantısı iptal edildi.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Davet Bağlantısı Gönder',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Kullanıcı ara',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Gönder',
                    ],
                ],
                'messages' => [
                    'invite_message' => ':group grubuna bu bağlantıyla katıl: :url',
                    'unavailable_left' => ':member bu gruptan ayrıldı ve yeniden katılmak için davet bağlantısını kendisi açmalıdır.',
                    'unavailable_removed' => ':member bu gruptan çıkarıldı ve grup davet bağlantısı alamaz.',
                    'unavailable_blocked' => ':member bu gruptan yasaklandığı için grup davet bağlantısı alamaz.',
                    'sent_success' => 'Davet bağlantısı :count sohbete gönderildi.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Bir gruba katılman için davet edildin',
                    'group_fallback' => 'Grup',
                    'invite_title' => 'Grup Sohbeti Daveti',
                    'members_count' => 'Üyeler :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'İptal',
                    ],
                    'continue' => [
                        'label' => 'Devam Et',
                    ],
                    'join_group' => [
                        'label' => 'Gruba Katıl',
                    ],
                    'request_to_join' => [
                        'label' => 'Katılma İsteği Gönder',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => ':app üzerinde bu gruba katılman için davet edildin.',
                    'join_directly' => 'Bu davet bağlantısıyla gruba hemen katılabilirsin.',
                    'request_required' => 'Yeni üyelerin bu gruba katılmadan önce yönetici onayı alması gerekir.',
                    'request_pending' => 'Katılma isteğin yönetici onayı bekliyor.',
                    'request_submitted' => 'Katılma isteğin grup yöneticilerine gönderildi.',
                    'join_blocked' => 'Şu anda bu davet bağlantısıyla gruba katılamazsın.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Katılma İstekleri',
                ],
                'labels' => [
                    'description' => 'Bir davet bağlantısıyla bu gruba katılmak isteyen kişileri inceleyin ve yönetin.',
                    'review' => 'İncele',
                    'summary' => '{1} katılma isteği|[2,*] katılma isteği',
                    'unknown_user' => 'Bilinmeyen kullanıcı',
                    'requested_at' => 'İstendi: :time',
                    'via_invite_link' => 'davet bağlantısıyla',
                    'empty_state' => 'Şu anda bekleyen katılma isteği yok.',
                    'count' => ':count Katılma İsteği',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Gruba Ekle',
                    ],
                    'approve_all' => [
                        'label' => 'Tümünü Kabul Et',
                        'confirmation_message' => 'Bekleyen tüm katılma isteklerini kabul etmek istediğinize emin misiniz?',
                    ],
                    'dismiss' => [
                        'label' => 'Reddet',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Katılma istekleri bildirimini kapat',
                    ],
                    'dismiss_all' => [
                        'label' => 'Tümünü Reddet',
                        'confirmation_message' => 'Bekleyen tüm katılma isteklerini reddetmek istediğinize emin misiniz?',
                    ],
                    'load_more' => [
                        'label' => 'Daha Fazlasını Yükle',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Onaylanmayan: :count. Grup dolu veya davet bağlantısı artık etkin değil.',
                    'invite_inactive' => 'Bu davet bağlantısı artık etkin değil, bu yüzden istek onaylanamıyor.',
                    'approved_success' => 'Katılma isteği onaylandı.',
                    'approved_all_success' => '{1} :count katılma isteği onaylandı.|[2,*] :count katılma isteği onaylandı.',
                    'dismissed_success' => 'Katılma isteği reddedildi.',
                    'dismissed_all_success' => '{1} :count katılma isteği reddedildi.|[2,*] :count katılma isteği reddedildi.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Gruba Katıl',
                ],
                'labels' => [
                    'default_group_name' => 'Grup',
                    'members_count' => ':count üye',
                    'more_members' => ':count üye daha',
                    'already_member' => 'Bu grubun zaten bir üyesisiniz.',
                    'join_blocked' => 'Şu anda bu davet bağlantısıyla gruba katılamazsınız.',
                    'pending_review' => 'Katılma isteğiniz zaten yönetici incelemesinde.',
                    'requires_approval' => 'Bu gruba katılmak için önce yönetici onayı gerekir.',
                    'open_access' => 'Bu gruba hemen katılabilirsiniz.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Vazgeç',
                    ],
                    'open_group' => [
                        'label' => 'Grubu Aç',
                    ],
                    'request_pending' => [
                        'label' => 'İstek Bekliyor',
                    ],
                    'request_to_join' => [
                        'label' => 'Katılma İsteği Gönder',
                    ],
                    'join_group' => [
                        'label' => 'Gruba Katıl',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Bu davet bağlantısı artık aktif değil.',
                    'join_blocked' => 'Şu anda bu davet bağlantısıyla gruba katılamazsınız.',
                    'pending_request' => 'Katılma isteğiniz zaten beklemede.',
                    'request_sent' => 'Katılma isteğiniz yöneticilere gönderildi.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Geçmiş Üyeler',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Geçmiş üyeleri ara',
                ],
            ],
            'labels' => [
                'no_results' => 'Geçmiş üye bulunamadı',
                'reason_left' => 'Gruptan ayrıldı',
                'reason_removed' => 'Bir yönetici tarafından çıkarıldı',
                'reason_blocked' => 'Bir yönetici tarafından yasaklandı',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Yasaklı Üyeler',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Yasaklı üyeleri ara',
                ],
            ],
            'labels' => [
                'no_results' => 'Yasaklı üye bulunamadı',
                'helper' => 'Yasaklı üyeler, yasak kaldırılana kadar yeniden katılamaz.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Yasağı Kaldır',
                    'confirmation_message' => ':member için yasağı kaldırmak istediğinizden emin misiniz?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member artık grup davet bağlantısıyla yeniden katılabilir.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Yasaklı Üyeler',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Yasaklı üyeleri ara',
                ],
            ],
            'labels' => [
                'no_results' => 'Yasaklı üye bulunamadı',
                'helper' => 'Yasaklı üyeler, yasak kaldırılana kadar yeniden katılamaz.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Yasağı Kaldır',
                    'confirmation_message' => ':member için yasağı kaldırmak istediğinizden emin misiniz?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member artık grup davet bağlantısıyla yeniden katılabilir.',
            ],
        ],

    ],

    /**-------------------------
     * Accessible names of controls without visible text
     *------------------------*/
    'accessibility' => [
        'loading' => 'Yükleniyor…',
        'unread_count' => 'okunmamış mesaj sayısı',
        'unread_dot' => 'okunmadı',
        'disappearing' => 'kaybolan mesajlar',
        'close' => 'Kapat',
        'back' => 'Geri',
        'message' => 'Mesaj',
        'chat_options' => 'Sohbet seçenekleri',
        'more_options' => 'Diğer seçenekler',
        'new_chat' => 'Yeni sohbet',
        'home' => 'Ana sayfa',
        'emoji' => 'Emoji',
        'attach' => 'Dosya ekle',
        'send' => 'Gönder',
        'send_like' => 'Beğeni gönder',
        'remove_upload' => ':file dosyasını kaldır',
        'cancel_reply' => 'Yanıtı iptal et',
        'play' => 'Oynat',
        'pause' => 'Duraklat',
        'mute' => 'Sesi kapat',
        'download' => ':file dosyasını indir',
        'add_media' => 'Fotoğraf ve video ekle',
        'add_files' => 'Dosya ekle',
        'group_photo' => 'Grup fotoğrafı',
        'delete_photo' => 'Fotoğrafı sil',
        'edit_group_name' => 'Grup adını düzenle',
        'save_group_name' => 'Grup adını kaydet',
        'edit_description' => 'Açıklamayı düzenle',
        'save_description' => 'Açıklamayı kaydet',
        'link_options' => 'Bağlantı seçenekleri',
        'link_name' => 'Bağlantı adı',
        'remove_member' => ':member kişisini çıkar',
        'member_actions' => ':member için işlemler',
        'search_conversations' => 'Sohbetlerde ara',
    ],

    'recording' => [
        'delete_question' => 'Bu kayıt silinsin mi?',
        'keep' => 'Sakla',
        'voice_message' => 'Sesli mesaj',
        'video_message' => 'Görüntülü mesaj',
        'record_voice' => 'Sesli mesaj kaydet',
        'record_video' => 'Görüntülü mesaj kaydet',
        'recorder' => 'Kaydedici',
        'starting' => 'Devam etmek için erişime izin verin…',
        'recording' => 'Kaydediliyor',
        'paused' => 'Duraklatıldı',
        'sending' => 'Gönderiliyor…',
        'start' => 'Kaydı başlat',
        'pause' => 'Duraklat',
        'resume' => 'Sürdür',
        'stop' => 'Durdur',
        'retake' => 'Yeniden kaydet',
        'delete' => 'Sil',
        'send' => 'Gönder',
        'preview' => 'Göndermeden önce dinleyin veya izleyin',
        'live_preview' => 'Kamera önizlemesi',
        'camera_label' => 'Kamera',
        'microphone_label' => 'Mikrofon',
        'camera' => 'Kamera :number',
        'microphone' => 'Mikrofon :number',
        'seek' => 'İleri geri sar',
        'fullscreen' => 'Tam ekran',
        'audio_unsupported' => 'Tarayıcınız bu sesi oynatamıyor.',
        'denied' => 'Kamera veya mikrofon erişimi reddedildi. Tarayıcı ayarlarından izin verin.',
        'no_device' => 'Kullanılabilir kamera veya mikrofon yok.',
        'unsupported' => 'Tarayıcınız kaydı desteklemiyor.',
        'insecure' => 'Kayıt için güvenli (HTTPS) bağlantı gerekir.',
        'failed' => 'Kayıt gönderilemedi. Tekrar deneyin.',
        'too_large' => 'Video :size MB sınırından büyük.',
        'too_long' => 'Video :seconds saniyeden uzun.',
        'unavailable' => 'Bu sunucu sesli veya görüntülü mesaj kabul edemiyor.',
    ],

    'drop' => [
        'here' => 'Eklemek için dosyaları buraya bırakın',
        'busy' => 'Devam eden yüklemenin bitmesini bekleyin.',
        'unavailable' => 'Buraya dosya ekleyemezsiniz.',
    ],
    'important' => [
        'mark' => 'Önemli olarak işaretle',
        'unmark' => 'İşareti kaldır',
        'badge' => 'Önemli',
        'title' => 'Önemli mesajlar',
        'empty' => 'Önemli olarak işaretlediğiniz mesajlar burada görünür. Yalnızca siz görebilirsiniz.',
        'more' => 'Daha fazla göster',
    ],

    'pins' => [
        'title' => 'Sabitlenmiş mesaj',
        'pin' => 'Sabitle',
        'unpin' => 'Sabitlemeyi kaldır',
        'all' => 'Sabitlenmiş mesajlar',
        'close' => 'Kapat',
        'unpin_all' => 'Tümünü kaldır',
        'heading' => 'Bu mesaj sabitlensin mi?',
        'also_for' => ':name için de sabitle',
        'cancel' => 'İptal',
        'you_pinned' => 'Bir mesaj sabitlediniz',
        'pinned_by' => ':name bir mesaj sabitledi',
        'line' => 'Bir mesaj sabitledi',
    ],

    'reactions' => [
        'more' => 'Daha fazla tepki',
        'title' => 'Tepkiler',
        'quick' => 'Çift dokunma tepkisi',
        'change' => 'Değiştir',
        'choose' => 'Çift dokunma tepkinizi seçin',
        'off' => 'Kapalı',
        'close' => 'Kapat',
    ],

    'read_info' => [
        'today' => 'Okundu: bugün :time',
        'yesterday' => 'Okundu: dün :time',
        'on' => 'Okundu: :date :time',
        'read' => 'Okundu',
        'seen_by' => 'Gören: :count',
    ],

    'search' => [
        'title' => 'Mesajlarda ara',
        'placeholder' => 'Ara',
        'close' => 'Kapat',
        'older' => 'Daha eski sonuç',
        'newer' => 'Daha yeni sonuç',
        'counter' => ':current / :total',
        'none' => 'Sonuç yok',
        'from' => 'Gönderen',
        'members' => 'Üye ara',
        'anyone' => 'Herkes',
        'calendar' => 'Tarihe git',
        'previous_month' => 'Önceki ay',
        'next_month' => 'Sonraki ay',
        'list' => 'Liste olarak göster',
        'more' => 'Daha fazla',
        'all' => 'Tümü',
        'media' => 'Medya',
        'files' => 'Dosyalar',
        'links' => 'Bağlantılar',
        'music' => 'Müzik',
        'voice' => 'Sesli',
        'shared' => 'Paylaşılan medya',
        'date' => 'Tarih',
        'show_in_chat' => 'Sohbette göster',
        'download' => 'İndir',
        'file_name' => 'Dosya adına göre ara',
        'hint' => 'Mesajlarınızda aramak için yazın',
    ],

    'calendar' => [
        'choose_month' => 'Ay ve yıl seç',
        'previous_year' => 'Önceki yıl',
        'next_year' => 'Sonraki yıl',
        'clear' => 'Tarihi temizle',
    ],

    'chat_menu' => [
        'no_reply' => 'Yanıt gerekmiyor',
        'open' => 'Aç',
        'read' => 'Okundu olarak işaretle',
        'unread' => 'Okunmadı olarak işaretle',
        'info' => 'Bilgi',
        'cancel' => 'İptal',
    ],

    'mute' => [
        'mute' => 'Bildirimleri sessize al',
        'unmute' => 'Bildirimleri aç',
        'muted' => 'Sessizde',
        'mentions' => 'Sizden bahsedilince yine bildirim gelir.',
        'hour' => '1 saatliğine',
        'hours' => '8 saatliğine',
        'week' => '1 haftalığına',
        'forever' => 'Ben açana kadar',
    ],

    'history' => [
        'unread' => 'Okunmamış mesajlar',
        'first_unread' => 'İlk okunmamış mesaj',
        'latest' => 'En son mesajlara git',
        'latest_new' => 'En son mesajlara git (:count yeni)',
    ],

    'reorder' => [
        'earlier' => ':file öne al',
        'later' => ':file sona al',
        'moved' => ':file, :total öğe içinde :position. sıraya taşındı',
    ],

    'next_unread' => [
        'pull' => 'Sonraki okunmamış sohbet için yukarı çekin',
        'release' => 'Sonraki sohbeti açmak için bırakın',
        'none' => 'Başka okunmamış sohbet yok',
    ],

    'mentions' => [
        'label' => 'Bir üyeden bahset',
    ],
];
