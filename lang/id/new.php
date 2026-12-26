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
        'actions' => [
            'new_group' => [
                'label' => 'Grup baru',
            ],
        ],
        'messages' => [
            'empty_search_result' => 'Tidak ada pengguna yang cocok dengan pencarian Anda.',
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
            'empty_search_result' => 'Tidak ada pengguna yang cocok dengan pencarian Anda.',
        ],
    ],
];
