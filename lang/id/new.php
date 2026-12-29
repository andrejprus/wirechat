<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Obrolan baru',
            'you' => 'Anda',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Cari obrolan',
                'placeholder' => 'Cari',
            ],
        ],
        'tabs' => [
            'label' => 'Hasil pencarian',
            'groups' => 'Grup',
        ],

        'groups' => [
            'hint' => 'Ketik nama untuk mencari grup.',
            'none_found' => 'Grup tidak ditemukan',
            'public' => 'Publik',
            'full' => 'Grup ini sudah penuh.',
            'unavailable' => 'Grup ini sudah tidak tersedia.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Grup baru',
            ],
        ],
    ],

    'group' => [
        'labels' => [
            'heading' => 'Obrolan baru',
            'add_members' => 'Tambah anggota',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Nama grup',
                'placeholder' => 'Masukkan nama',
            ],
            'description' => [
                'label' => 'Deskripsi',
                'placeholder' => 'Opsional',
            ],
            'search' => [
                'label' => 'Cari',
                'placeholder' => 'Cari',
            ],
            'photo' => [
                'label' => 'Foto',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Batal',
            ],
            'next' => [
                'label' => 'Berikutnya',
            ],
            'create' => [
                'label' => 'Buat',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Jumlah anggota tidak boleh melebihi :count orang.',
        ],
    ],
];
