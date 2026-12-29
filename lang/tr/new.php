<?php

return [

    // new-chat component
    'chat' => [
        'labels' => [
            'heading' => 'Yeni Sohbet',
            'you' => 'Sen',
        ],

        'inputs' => [
            'search' => [
                'label' => 'Sohbetleri Ara',
                'placeholder' => 'Ara',
            ],
        ],

        'tabs' => [
            'label' => 'Arama sonuçları',
            'groups' => 'Gruplar',
        ],

        'groups' => [
            'hint' => 'Bir grup bulmak için ad yazın.',
            'none_found' => 'Grup bulunamadı',
            'public' => 'Herkese açık',
            'full' => 'Bu grup dolu.',
            'unavailable' => 'Bu grup artık kullanılamıyor.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Yeni Grup',
            ],
        ],
    ],

    // new-group component
    'group' => [
        'labels' => [
            'heading' => 'Yeni Sohbet',
            'add_members' => 'Üye Ekle',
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
            'search' => [
                'label' => 'Ara',
                'placeholder' => 'Ara',
            ],
            'photo' => [
                'label' => 'Fotoğrafı',
            ],
        ],

        'actions' => [
            'cancel' => [
                'label' => 'İptal',
            ],
            'next' => [
                'label' => 'Sonraki',
            ],
            'create' => [
                'label' => 'Oluştur',
            ],
        ],

        'messages' => [
            'members_limit_error' => 'En fazla üye sayısı: :count',
        ],
    ],

];
