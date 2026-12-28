<?php

return [

    /**-------------------------
     * Chats
     *------------------------*/
    'labels' => [
        'draft' => 'Taslak',
        'heading' => 'Sohbetler',
        'no_conversations_yet' => 'Henüz sohbet yok',
        'no_conversations_found' => 'Sohbet bulunamadı.',
        'you' => 'Sen',
        'attachment' => 'Ek',
        'now' => 'Şimdi',
        'load_more' => 'Daha fazla yükle',

    ],

    'inputs' => [
        'search' => [
            'label' => 'Sohbetleri Ara',
            'placeholder' => 'Ara',
        ],
    ],

    'requests' => [
        'heading' => 'Mesaj istekleri',
        'actions' => [
            'open' => [
                'label' => 'İstekler',
            ],
            'close' => [
                'label' => 'İstekleri kapat',
            ],
        ],
        'labels' => [
            'description' => 'Gelen istekleri gözden geçir ve gönderdiğin istekleri takip et.',
            'incoming' => 'Gelen',
            'outgoing' => 'Gönderilen',
            'pending' => 'Beklemede',
            'no_message' => 'Henüz mesaj yok',
            'empty_state' => 'Şu anda aktif bir mesaj isteğin yok.',
            'incoming_empty_state' => 'Şu anda gelen bir mesaj isteğin yok.',
            'outgoing_empty_state' => 'Şu anda gönderilmiş aktif bir mesaj isteğin yok.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'Ayarlarda ara',
            'empty' => 'Ayar bulunamadı',
            'clear' => 'Aramayı temizle',
        ],
        'edit_profile' => 'Profili düzenle',
        'appearance' => [
            'heading' => 'Görünüm',
            'system' => 'Sistem',
            'light' => 'Açık',
            'dark' => 'Koyu',
        ],
        'heading' => 'Ayarlar',
        'actions' => [
            'open' => [
                'label' => 'Ayarlar',
            ],
            'close' => [
                'label' => 'Ayarları kapat',
            ],
            'back' => [
                'label' => 'Geri',
            ],
        ],
        'labels' => [
            'profile' => 'Profil',
        ],
        'general' => [
            'heading' => 'Genel',
            'profile' => [
                'description' => ':app uygulamasındaki profilin.',
            ],
        ],
        'options' => [
            'chat_list' => [
                'label' => 'Sohbet listesi',
                'description' => 'Yanıtsız sohbetler, otomatik arşiv',
            ],
            'notifications' => [
                'label' => 'Bildirimler',
                'description' => 'Mesajlar, gruplar, önizlemeler, ses',
            ],
            'security_privacy' => [
                'label' => 'Güvenlik ve Gizlilik',
                'description' => 'Gruplar, okundu bilgisi',
            ],
        ],
        'chat_list' => [
            'heading' => 'Sohbet listesi',
            'waiting' => [
                'label' => 'Yanıtsız sohbetleri en üste taşı',
                'description' => 'Son mesaj sizin değilse ve bu kadar süredir yanıtlamadıysanız sohbet en üste döner. Gruplar yalnızca sizden bahsedildiğinde, alıntılandığınızda veya yanıt istendiğinde.',
                'off' => 'Kapalı',
                '1h' => '1 saat sonra',
                '4h' => '4 saat sonra',
                '24h' => '24 saat sonra',
                '3d' => '3 gün sonra',
            ],
            'archive' => [
                'label' => 'Etkin olmayan sohbetleri arşivle',
                'description' => 'Yeni mesajı olmayan sohbetler arşive taşınır. Okunmamış ve yanıtsız sohbetler, taslaklar ve kaydedilmiş mesajı olanlar kalır.',
                'off' => 'Kapalı',
                '7d' => '7 gün sonra',
                '30d' => '30 gün sonra',
                '3m' => '3 ay sonra',
                '6m' => '6 ay sonra',
            ],
        ],
        'notifications' => [
            'heading' => 'Bildirimler',
            'description' => ':app uygulamasının yeni etkinlikleri sana nasıl bildireceğini seç.',
            'options' => [
                'enabled' => [
                    'label' => 'Bildirimlere izin ver',
                    'description' => 'Yeni mesajlar için bildirim göster.',
                ],
                'messages' => [
                    'label' => 'Mesajlar',
                    'description' => 'Yeni direkt mesajlar geldiğinde bildir.',
                ],
                'groups' => [
                    'label' => 'Gruplar',
                    'description' => 'Gruplarda yeni etkinlik olduğunda bildir.',
                ],
                'sound' => [
                    'label' => 'Ses',
                    'description' => 'Yeni bildirimlerde ses çal ve titret.',
                ],
            ],
            'allow_browser' => 'Bu tarayıcıda bildirimlere izin ver',
            'blocked_browser' => 'Bildirimler engellendi. Tarayıcı ayarlarından bu site için izin verin.',
            'install_to_notify' => 'Bildirim almak için uygulamayı Ana Ekran\'a ekleyip oradan açın.',
            'content' => [
                'label' => 'Bildirimlerde ne gösterilsin',
                'description' => 'Kilit ekranında da geçerlidir.',
                'name_text' => 'Ad ve mesaj',
                'name' => 'Yalnızca ad',
                'count' => 'Yalnızca mesaj sayısı',
                'generic' => 'Yalnızca “Yeni mesaj”',
                'hidden' => 'Kilit ekranında gizle',
                'hidden_hint' => 'Android uygulaması bunları kilit ekranında göstermez; telefon tarayıcısı hiç göstermez.',
                'new_messages' => 'Yeni mesajlar: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Yeni mesaj',
                'private_body' => ':sender sana bir mesaj gönderdi',
                'group_body' => ':sender bir mesaj gönderdi',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Güvenlik ve Gizlilik',
            'description' => 'Diğer kullanıcıların sizinle nasıl etkileşim kurabileceğini yönetin.',
            'options' => [
                'groups' => [
                    'label' => 'Gruplar',
                    'description' => 'Sizi gruplara kimlerin ekleyebileceğini belirleyin.',
                ],
            ],
            'groups' => [
                'heading' => 'Gruplar',
                'options' => [
                    'add_me' => [
                        'label' => 'Başkalarının beni gruplara eklemesine izin ver',
                        'description' => 'Bu kapalıyken :app uygulamasında kimse sizi grup ekleme aramalarında bulamaz veya gruplara ekleyemez.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Okundu bilgisi',
                'options' => [
                    'share' => [
                        'label' => 'Son okuma zamanımı paylaş',
                        'description' => 'Bu kapalıyken, bir sohbeti en son okuduğunuz zaman :app uygulamasında diğer kişilere gönderilen verilere eklenmez. Kendi okunmamış sayılarınız etkilenmez.',
                    ],
                ],
            ],
            'typing_indicator' => [
                'heading' => 'Yazıyor göstergesi',
                'options' => [
                    'share' => [
                        'label' => 'Yazdığımı göster',
                        'description' => 'Kapalıyken başkaları yazdığınızı, kayıt yaptığınızı veya dosya yüklediğinizi görmez. Onlar yaptığında siz yine görürsünüz.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'Yeni Grup',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Yanıt gerekiyor',
        'mark' => 'Yanıt iste',
        'unmark' => 'Yanıt işaretini kaldır',
        'owed' => 'Yanıtınızı bekliyor',
    ],

    'waiting' => [
        'marker' => 'Yanıtınızı bekliyor',
    ],
];
