<?php

return [
    'labels' => [
        'draft' => 'Draf',
        'heading' => 'Obrolan',
        'no_conversations_yet' => 'Belum ada obrolan. Mulai obrolan baru saat Anda siap.',
        'no_conversations_found' => 'Tidak ada obrolan yang ditemukan.',
        'you' => 'Anda',
        'attachment' => 'Lampiran',
        'now' => 'Baru saja',
        'load_more' => 'Muat lagi',
    ],

    'inputs' => [
        'search' => [
            'label' => 'Cari obrolan',
            'placeholder' => 'Cari',
        ],
    ],

    'requests' => [
        'heading' => 'Permintaan pesan',
        'actions' => [
            'open' => [
                'label' => 'Permintaan',
            ],
            'close' => [
                'label' => 'Tutup permintaan',
            ],
        ],
        'labels' => [
            'description' => 'Tinjau permintaan yang masuk dan pantau permintaan yang Anda kirim.',
            'incoming' => 'Masuk',
            'outgoing' => 'Terkirim',
            'pending' => 'Tertunda',
            'no_message' => 'Belum ada pesan',
            'empty_state' => 'Saat ini tidak ada permintaan pesan yang tertunda.',
            'incoming_empty_state' => 'Saat ini tidak ada permintaan pesan yang masuk.',
            'outgoing_empty_state' => 'Tidak ada permintaan pesan Anda yang masih menunggu tanggapan.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'Cari pengaturan',
            'empty' => 'Pengaturan tidak ditemukan',
            'clear' => 'Hapus pencarian',
        ],
        'edit_profile' => 'Edit profil',
        'appearance' => [
            'heading' => 'Tampilan',
            'system' => 'Sistem',
            'light' => 'Terang',
            'dark' => 'Gelap',
        ],
        'heading' => 'Pengaturan',
        'actions' => [
            'open' => [
                'label' => 'Pengaturan',
            ],
            'close' => [
                'label' => 'Tutup pengaturan',
            ],
            'back' => [
                'label' => 'Kembali',
            ],
        ],
        'labels' => [
            'profile' => 'Profil',
        ],
        'general' => [
            'heading' => 'Umum',
            'profile' => [
                'description' => 'Profil Anda di :app.',
            ],
        ],
        'options' => [
            'notifications' => [
                'label' => 'Notifikasi',
                'description' => 'Pesan, grup, pratinjau, suara',
            ],
            'security_privacy' => [
                'label' => 'Keamanan dan privasi',
                'description' => 'Grup, laporan dibaca',
            ],
        ],
        'notifications' => [
            'heading' => 'Notifikasi',
            'description' => 'Pilih cara :app memberi tahu Anda tentang aktivitas baru.',
            'options' => [
                'enabled' => [
                    'label' => 'Izinkan notifikasi',
                    'description' => 'Tampilkan notifikasi untuk pesan baru.',
                ],
                'messages' => [
                    'label' => 'Pesan',
                    'description' => 'Beri tahu saat ada pesan pribadi baru.',
                ],
                'groups' => [
                    'label' => 'Grup',
                    'description' => 'Beri tahu saat ada aktivitas baru di grup.',
                ],
                'sound' => [
                    'label' => 'Suara',
                    'description' => 'Putar suara dan aktifkan getaran saat ada notifikasi baru.',
                ],
            ],
            'allow_browser' => 'Izinkan notifikasi di browser ini',
            'blocked_browser' => 'Notifikasi diblokir. Izinkan untuk situs ini di setelan browser Anda.',
            'install_to_notify' => 'Untuk menerima notifikasi, tambahkan aplikasi ini ke Layar Utama lalu buka dari sana.',
            'content' => [
                'label' => 'Isi notifikasi',
                'description' => 'Berlaku juga di layar terkunci.',
                'name_text' => 'Nama dan pesan',
                'name' => 'Nama saja',
                'count' => 'Jumlah pesan saja',
                'generic' => 'Hanya “Pesan baru”',
                'hidden' => 'Sembunyikan di layar terkunci',
                'hidden_hint' => 'Aplikasi Android tidak menampilkannya di layar terkunci; browser ponsel tidak menampilkan apa pun.',
                'new_messages' => 'Pesan baru: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Pesan baru',
                'private_body' => ':sender mengirimi Anda pesan',
                'group_body' => ':sender mengirim pesan',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Keamanan dan privasi',
            'description' => 'Kelola pengaturan privasi untuk interaksi dengan pengguna lain.',
            'options' => [
                'groups' => [
                    'label' => 'Grup',
                    'description' => 'Atur siapa yang bisa menambahkan Anda ke grup.',
                ],
            ],
            'groups' => [
                'heading' => 'Grup',
                'options' => [
                    'add_me' => [
                        'label' => 'Izinkan orang lain menambahkan saya ke grup',
                        'description' => 'Jika dinonaktifkan, Anda tidak akan muncul saat orang lain mencari anggota baru di :app. Mereka juga tidak bisa menambahkan Anda ke grup.',
                    ],
                ],
            ],
            'photos' => [
                'heading' => 'Foto',
                'refused' => 'Lokasi tidak dapat dihapus dari foto ini, sehingga foto tidak dikirim.',
                'options' => [
                    'location' => [
                        'label' => 'Hapus lokasi dari foto',
                        'description' => 'Jika aktif, tempat foto diambil dan detail kamera dihapus sebelum dikirim. Jika nonaktif, foto dikirim apa adanya, tidak diperkecil dan beserta tempat pengambilannya.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Laporan dibaca',
                'options' => [
                    'share' => [
                        'label' => 'Bagikan waktu terakhir saya membaca pesan',
                        'description' => 'Jika dinonaktifkan, :app tidak akan mengirimkan waktu terakhir Anda membaca obrolan kepada orang lain. Jumlah pesan yang belum Anda baca tidak terpengaruh.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'Grup baru',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Perlu balasan',
        'mark' => 'Minta balasan',
        'unmark' => 'Hapus tanda balasan',
        'owed' => 'Menunggu balasan Anda',
    ],
];
