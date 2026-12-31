<?php

return [

    'labels' => [
        'tampered' => 'Pesan ini tidak dapat ditampilkan: gagal dalam pemeriksaan keamanan.',
        'self_read_only' => 'Pesan Tersimpan hanya untuk penyimpanan: teruskan pesan ke sini untuk menyimpannya.',
        'writing_unavailable' => 'Menulis belum tersedia di tampilan ini.',
        'only_admins_can_send' => 'Hanya admin yang bisa mengirim pesan',
        'video_unsupported' => 'Peramban Anda tidak mendukung video HTML5',
        'validation_error' => 'Kesalahan validasi: :error',
        'upload_failed' => 'Berkas gagal diunggah.',
        'this_app' => 'aplikasi ini',
        'edited' => 'diubah',
        'message_actions' => 'Tindakan untuk pesan',
        'you_replied_to_yourself' => 'Anda membalas pesan sendiri',
        'participant_replied_to_you' => ':sender membalas pesan Anda',
        'participant_replied_to_themself' => ':sender membalas pesannya sendiri',
        'participant_replied_other_participant' => ':sender membalas pesan :receiver',
        'you' => 'Anda',
        'user' => 'Pengguna',
        'replying_to' => 'Membalas :participant',
        'replying_to_yourself' => 'Membalas pesan sendiri',
        'attachment' => 'Lampiran',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Pesan',
            'placeholder' => 'Ketik pesan',
        ],
        'media' => [
            'label' => 'Berkas media',
            'placeholder' => 'Berkas media',
        ],
        'files' => [
            'label' => 'Berkas',
            'placeholder' => 'Berkas',
        ],
    ],

    'message_groups' => [
        'today' => 'Hari ini',
        'yesterday' => 'Kemarin',
    ],

    'date_formats' => [
        'date' => 'd/m/Y',
        'date_time' => 'j F Y, H:i',
    ],

    'emoji_picker' => [
        'categoriesLabel' => 'Kategori',
        'emojiUnsupportedMessage' => 'Peramban Anda tidak mendukung emoji berwarna.',
        'favoritesLabel' => 'Favorit',
        'loadingMessage' => 'Memuat…',
        'networkErrorMessage' => 'Emoji gagal dimuat.',
        'regionLabel' => 'Pilih emoji',
        'searchDescription' => 'Saat hasil pencarian muncul, gunakan tombol panah atas atau bawah untuk memilih, lalu tekan Enter untuk mengonfirmasi.',
        'searchLabel' => 'Cari',
        'searchResultsLabel' => 'Hasil pencarian',
        'skinToneDescription' => 'Saat daftar terbuka, gunakan tombol panah atas atau bawah untuk memilih, lalu tekan Enter untuk mengonfirmasi.',
        'skinToneLabel' => 'Pilih warna kulit (saat ini {skinTone})',
        'skinTonesLabel' => 'Warna kulit',
        'skinTones' => [
            'Bawaan',
            'Terang',
            'Agak terang',
            'Sedang',
            'Agak gelap',
            'Gelap',
        ],
        'categories' => [
            'custom' => 'Kustom',
            'smileys-emotion' => 'Wajah dan emosi',
            'people-body' => 'Orang dan tubuh',
            'animals-nature' => 'Hewan dan alam',
            'food-drink' => 'Makanan dan minuman',
            'travel-places' => 'Perjalanan dan tempat',
            'activities' => 'Aktivitas',
            'objects' => 'Benda',
            'symbols' => 'Simbol',
            'flags' => 'Bendera',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Salin',
            'success_message' => 'Pesan disalin',
            'prompt' => 'Salin pesan',
        ],
        'download_attachment' => [
            'label' => 'Unduh',
        ],
        'edit_message' => [
            'label' => 'Ubah',
            'heading' => 'Ubah pesan',
            'save' => 'Simpan',
            'cancel' => 'Batal',
        ],
        'react' => [
            'label' => 'Beri reaksi :emoji',
        ],
        'open_group_info' => [
            'label' => 'Info grup',
        ],
        'open_chat_info' => [
            'label' => 'Info obrolan',
        ],
        'close_chat' => [
            'label' => 'Tutup obrolan',
        ],
        'clear_chat' => [
            'label' => 'Bersihkan riwayat obrolan',
            'confirmation_message' => 'Bersihkan riwayat obrolan? Hanya riwayat Anda yang akan dihapus. Riwayat peserta lain tetap ada.',
        ],
        'delete_chat' => [
            'label' => 'Hapus obrolan',
            'confirmation_message' => 'Hapus obrolan ini? Obrolan hanya akan dihapus dari daftar Anda. Peserta lain masih bisa melihatnya.',
        ],
        'delete_for_everyone' => [
            'label' => 'Hapus untuk semua orang',
            'confirmation_message' => 'Anda yakin?',
        ],
        'delete_for_me' => [
            'label' => 'Hapus untuk saya',
            'confirmation_message' => 'Anda yakin?',
        ],
        'delete_message' => [
            'label' => 'Hapus',
            'heading' => 'Hapus pesan?',
            'heading_many' => 'Hapus pesan yang dipilih?',
            'also_for' => 'Hapus juga untuk :name',
            'cancel' => 'Batal',
            'confirm' => 'Hapus',
            'deleted_quote' => 'Pesan dihapus',
        ],
        'forward' => [
            'label' => 'Teruskan',
            'select' => 'Pilih',
            'from' => 'Diteruskan dari',
            'heading' => 'Teruskan pesan (:count)',
            'search' => 'Cari obrolan dan orang',
            'saved' => 'Pesan tersimpan',
            'hide_name' => 'Sembunyikan nama pengirim',
            'hide_captions' => 'Sembunyikan keterangan',
            'comment' => 'Tambahkan komentar',
            'send' => 'Kirim',
            'sent' => 'Diteruskan. Obrolan: :count',
            'file_failed' => 'Tidak diteruskan: server ini tidak dapat memproses salah satu berkas.',
            'cancel' => 'Batal',
            'selected' => 'Dipilih:',
        ],
        'quote' => [
            'label' => 'Kutip',
            'heading' => 'Pilih bagian yang akan dikutip',
            'confirm' => 'Kutip pilihan',
            'cancel' => 'Batal',
            'jump' => 'Tampilkan pesan yang dikutip',
        ],
        'reply' => [
            'label' => 'Balas',
        ],
        'exit_group' => [
            'label' => 'Keluar dari grup',
            'confirmation_message' => 'Keluar dari grup ini?',
        ],
        'upload_file' => [
            'label' => 'Berkas',
        ],
        'upload_media' => [
            'label' => 'Foto dan video',
        ],
    ],

    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Anda tidak bisa keluar dari obrolan dengan diri sendiri atau obrolan pribadi.',
        'owner_cannot_exit_conversation' => 'Pemilik tidak bisa keluar dari obrolan.',
        'rate_limit' => 'Terlalu banyak percobaan. Coba beberapa saat lagi.',
        'conversation_not_found' => 'Obrolan tidak ditemukan.',
        'conversation_id_required' => 'ID obrolan wajib diisi.',
        'invalid_conversation_input' => 'Data obrolan yang dimasukkan tidak valid.',
        'replies_unavailable' => 'Anda tidak bisa mengirim pesan di obrolan ini.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Lampiran disembunyikan hingga Anda menerima permintaan ini.',
            'heading' => 'Permintaan pesan',
            'description' => 'Buka obrolan dan terima permintaan ini sebelum membalas.',
            'outgoing_notice' => 'Permintaan pesan ini masih menunggu tanggapan. Penerima bisa membaca riwayat obrolan sebelum bergabung.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Terima',
            ],
            'dismiss' => [
                'label' => 'Tolak',
            ],
        ],
        'messages' => [
            'accepted' => 'Permintaan pesan diterima.',
            'dismissed' => 'Permintaan pesan ditolak.',
            'accept_required' => 'Terima permintaan pesan ini sebelum mengirim pesan.',
            'unavailable' => 'Saat ini Anda tidak bisa mengirim permintaan pesan kepada orang ini.',
            'pending_limit' => 'Sebelum permintaan diterima, Anda hanya bisa mengirim hingga :limit pesan. Anda masih bisa mengirim :remaining pesan lagi.',
            'some_not_sent' => 'Pesan gagal dikirim ke :count penerima karena permintaan pesan belum bisa dikirim saat ini.',
        ],
    ],

    'info' => [
        'heading' => [
            'label' => 'Info obrolan',
        ],
        'actions' => [
            'message' => ['label' => 'Pesan'],
            'search' => ['label' => 'Cari'],
            'more' => ['label' => 'Lainnya'],
            'delete_chat' => [
                'label' => 'Hapus obrolan',
                'confirmation_message' => 'Hapus obrolan ini? Obrolan hanya akan dihapus dari daftar Anda. Peserta lain masih bisa melihatnya.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Hanya tersedia untuk obrolan pribadi dan obrolan dengan diri sendiri.',
        ],
    ],

    'group' => [
        'verified' => 'Grup terverifikasi',
        'announcement' => 'Pengumuman',
        'invite_message' => [
            'labels' => [
                'type' => 'Undangan obrolan grup',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Lihat grup',
                ],
            ],
        ],

        'info' => [
            'heading' => [
                'label' => 'Info grup',
            ],
            'labels' => [
                'members' => 'Anggota',
                'add_description' => 'Tambahkan deskripsi grup',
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
                'photo' => [
                    'label' => 'Foto',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Hapus foto ini?',
                ],
                'delete_group' => [
                    'label' => 'Hapus grup',
                    'confirmation_message' => 'Hapus grup ini?',
                    'helper_text' => 'Keluarkan semua anggota sebelum menghapus grup.',
                ],
                'add_members' => [
                    'label' => 'Tambah anggota',
                ],
                'group_permissions' => [
                    'label' => 'Izin grup',
                ],
                'invite_via_link' => [
                    'label' => 'Undang melalui tautan grup',
                ],
                'exit_group' => [
                    'label' => 'Keluar dari grup',
                    'confirmation_message' => 'Keluar dari grup ini?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Anda tidak memiliki izin untuk mengubah info grup ini.',
                'invalid_conversation_type_error' => 'Hanya tersedia untuk obrolan grup.',
            ],
        ],

        'members' => [
            'heading' => [
                'label' => 'Anggota',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Cari',
                    'placeholder' => 'Cari anggota',
                ],
            ],
            'labels' => [
                'members' => 'Anggota',
                'owner' => 'Pemilik',
                'admin' => 'Admin',
                'no_members_found' => 'Anggota tidak ditemukan',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Kirim pesan ke diri sendiri',
                ],
                'send_message_to_member' => [
                    'label' => 'Kirim pesan ke :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Cabut hak admin',
                    'confirmation_message' => 'Cabut hak admin :member?',
                ],
                'make_admin' => [
                    'label' => 'Jadikan admin',
                    'confirmation_message' => 'Jadikan :member sebagai admin?',
                ],
                'remove_from_group' => [
                    'label' => 'Keluarkan',
                    'confirmation_message' => 'Keluarkan :member dari grup ini?',
                ],
                'block_member' => [
                    'label' => 'Blokir anggota',
                    'confirmation_message' => 'Keluarkan :member dari grup ini dan blokir agar tidak bisa bergabung kembali?',
                ],
                'ban_member' => [
                    'label' => 'Blokir anggota',
                    'confirmation_message' => 'Keluarkan :member dari grup ini dan blokir agar tidak bisa bergabung kembali?',
                ],
                'past_members' => [
                    'label' => 'Mantan anggota',
                ],
                'blocked_members' => [
                    'label' => 'Anggota yang diblokir',
                ],
                'banned_members' => [
                    'label' => 'Anggota yang diblokir',
                ],
                'load_more' => [
                    'label' => 'Muat lagi',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Hanya tersedia untuk obrolan grup.',
            ],
        ],

        'add_members' => [
            'heading' => [
                'label' => 'Tambah anggota',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Cari',
                    'placeholder' => 'Cari',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Simpan',
                ],
                'invite_via_link' => [
                    'label' => 'Undang ke grup melalui tautan',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Hanya tersedia untuk obrolan grup.',
                'members_limit_error' => 'Jumlah anggota tidak boleh melebihi :count orang.',
                'member_already_exists' => 'Sudah ditambahkan ke grup',
                'member_blocked' => 'Diblokir dari grup ini',
                'group_add_privacy_denied' => ':member tidak mengizinkan orang lain menambahkannya ke grup.',
                'group_add_contacts_only' => 'Anda belum pernah mengobrol dengan :member, jadi Anda tidak bisa menambahkannya.',
                'group_add_contacts_only_invite' => 'Anda belum pernah mengobrol dengan :member, jadi Anda tidak bisa menambahkannya. Kirimkan tautan undangan grup kepadanya.',
                'contacts_only_hint' => 'Anda hanya bisa menambahkan orang yang pernah mengobrol dengan Anda.',
                'contacts_only_hint_invite' => 'Anda hanya bisa menambahkan orang yang pernah mengobrol dengan Anda. Orang lain bisa bergabung melalui tautan undangan.',
                'contacts_only_hint_after_create' => 'Anda hanya bisa menambahkan orang yang pernah mengobrol dengan Anda. Setelah membuat grup, bagikan tautan undangan kepada orang lain.',
                'contacts_only_label' => 'Belum pernah mengobrol',
            ],
        ],

        'permissions' => [
            'heading' => [
                'label' => 'Izin',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Cari',
                    'placeholder' => 'Cari',
                ],
            ],
            'labels' => [
                'members_can' => 'Anggota bisa',
                'admins_can' => 'Admin bisa',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Ubah info grup',
                    'helper_text' => 'Termasuk nama, ikon, dan deskripsi',
                ],
                'send_messages' => [
                    'label' => 'Kirim pesan',
                ],
                'add_other_members' => [
                    'label' => 'Tambah anggota lain',
                ],
                'invite_others_via_link' => [
                    'label' => 'Undang orang lain melalui tautan',
                    'helper_text' => 'Izinkan anggota menyalin dan mengirim tautan undangan utama grup',
                ],
                'admin_approval' => [
                    'label' => 'Setujui anggota baru',
                    'helper_text' => 'Wajibkan persetujuan admin bagi orang yang bergabung melalui tautan undangan',
                ],
            ],
            'messages' => [],
        ],

        'invite_link' => [
            'heading' => [
                'label' => 'Tautan undangan',
            ],
            'labels' => [
                'description' => 'Siapa pun yang memiliki akun bisa membuka salah satu tautan ini dan bergabung dengan grup sesuai pengaturan akses Anda.',
                'primary_link' => 'Tautan utama',
                'admin_approval_enabled' => 'Untuk bergabung dengan grup ini, Anda perlu persetujuan admin.',
                'admin_approval_disabled' => 'Anda bisa bergabung dengan grup ini tanpa persetujuan admin.',
                'primary_link_usage_empty' => 'Belum ada yang bergabung',
                'primary_link_usage_limited' => 'Digunakan :usages dari :limit kali',
                'primary_link_usage_total' => ':usages orang sudah bergabung',
                'group_access' => 'Akses grup',
                'group_access_requires_approval' => 'Orang yang membuka tautan ini perlu persetujuan admin sebelum bergabung.',
                'group_access_open' => 'Orang yang membuka tautan ini bisa langsung bergabung.',
                'join_requests' => 'Permintaan bergabung',
                'join_requests_helper' => 'Tinjau siapa saja yang meminta untuk bergabung dengan grup ini.',
                'additional_links' => 'Tautan tambahan',
                'additional_links_helper' => 'Buat tautan undangan tambahan dengan masa berlaku dan batas penggunaan masing-masing.',
                'additional_link_usage_limited' => 'Digunakan :usages dari :limit kali',
                'additional_link_usage_total' => 'Digunakan :usages kali',
                'additional_link_expires' => 'Kedaluwarsa :time',
                'additional_link_never_expires' => 'Tidak pernah kedaluwarsa',
                'additional_links_empty' => 'Belum ada tautan tambahan. Buat tautan untuk kampanye terbatas, undangan sementara, atau penerimaan anggota baru secara tertutup.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Izin grup',
                ],
                'send_via_chat' => [
                    'label' => 'Kirim tautan lewat obrolan',
                ],
                'copy_link' => [
                    'label' => 'Salin tautan',
                ],
                'reset_link' => [
                    'label' => 'Atur ulang tautan',
                ],
                'create_new_link' => [
                    'label' => 'Buat tautan baru',
                ],
                'load_more' => [
                    'label' => 'Muat lagi',
                ],
            ],
            'messages' => [
                'copied_success' => 'Tautan undangan disalin.',
                'copy_prompt' => 'Salin tautan ini',
                'reset_success' => 'Tautan undangan grup diatur ulang.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Tautan undangan baru',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Nama tautan (opsional)',
                        'helper_text' => 'Hanya admin yang bisa melihat nama ini.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Masa berlaku tautan',
                    ],
                    'usage' => [
                        'label' => 'Batas anggota baru',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 jam',
                        '1_day' => '1 hari',
                        '1_week' => '1 minggu',
                        'never' => 'Tidak pernah',
                    ],
                    'usage' => [
                        'unlimited' => 'Tanpa batas',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Persetujuan tetap mengikuti pengaturan akses grup. Orang bisa langsung bergabung dengan grup publik. Untuk grup privat atau grup yang mewajibkan persetujuan, permintaan bergabung akan dikirim.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Buat tautan',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Tautan undangan dibuat.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Tautan undangan',
                ],
                'labels' => [
                    'link' => 'Tautan',
                    'created_by' => 'Pembuat tautan',
                    'unknown' => 'Tidak diketahui',
                    'uses' => 'Jumlah penggunaan',
                    'limit' => 'Batas',
                    'unlimited' => 'Tanpa batas',
                    'expires' => 'Kedaluwarsa',
                    'never' => 'Tidak pernah',
                    'keep_current' => 'Pertahankan: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Ubah tautan',
                    ],
                    'save' => [
                        'label' => 'Simpan perubahan',
                    ],
                    'copy_link' => [
                        'label' => 'Salin tautan',
                    ],
                    'share_link' => [
                        'label' => 'Bagikan tautan',
                    ],
                    'revoke' => [
                        'label' => 'Cabut tautan',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Tautan undangan diperbarui.',
                    'limit_too_low' => 'Pilih batas yang lebih besar daripada jumlah pemakaian sejauh ini (:count).',
                    'copied_success' => 'Tautan undangan disalin.',
                    'copy_prompt' => 'Salin tautan ini',
                    'revoke_confirmation' => 'Cabut tautan undangan ini?',
                    'revoked_success' => 'Tautan undangan dicabut.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Kirim tautan undangan',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Cari pengguna',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Kirim',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Bergabunglah dengan :group melalui tautan undangan ini: :url',
                    'unavailable_left' => ':member sudah keluar dari grup ini dan harus membuka sendiri tautan undangan untuk bergabung kembali.',
                    'unavailable_removed' => ':member telah dikeluarkan dari grup ini sehingga tidak bisa menerima tautan undangan grup.',
                    'unavailable_blocked' => ':member diblokir dari grup ini sehingga tidak bisa menerima tautan undangan grup.',
                    'sent_success' => 'Tautan undangan dikirim ke :count obrolan.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Anda diundang untuk bergabung dengan grup',
                    'group_fallback' => 'Grup',
                    'invite_title' => 'Undangan obrolan grup',
                    'members_count' => ':count anggota',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Batal',
                    ],
                    'continue' => [
                        'label' => 'Lanjutkan',
                    ],
                    'join_group' => [
                        'label' => 'Gabung ke grup',
                    ],
                    'request_to_join' => [
                        'label' => 'Minta bergabung',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Anda diundang untuk bergabung dengan grup ini di :app.',
                    'join_directly' => 'Anda bisa langsung bergabung dengan grup melalui tautan undangan ini.',
                    'request_required' => 'Anggota baru perlu persetujuan admin sebelum bergabung dengan grup ini.',
                    'request_pending' => 'Permintaan bergabung Anda sedang menunggu persetujuan admin.',
                    'request_submitted' => 'Permintaan bergabung Anda telah dikirim kepada admin grup.',
                    'join_blocked' => 'Saat ini Anda tidak bisa bergabung dengan grup melalui tautan undangan ini.',
                ],
            ],
        ],

        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Permintaan bergabung',
                ],
                'labels' => [
                    'description' => 'Tinjau dan tangani semua permintaan bergabung dengan grup ini melalui tautan undangan.',
                    'review' => 'Tinjau',
                    'summary' => 'permintaan bergabung',
                    'unknown_user' => 'Pengguna tidak dikenal',
                    'requested_at' => 'Diminta :time',
                    'via_invite_link' => 'melalui tautan undangan',
                    'empty_state' => 'Saat ini tidak ada permintaan bergabung yang tertunda.',
                    'count' => ':count permintaan bergabung',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Tambahkan ke grup',
                    ],
                    'approve_all' => [
                        'label' => 'Setujui semua',
                        'confirmation_message' => 'Setujui semua permintaan bergabung yang tertunda?',
                    ],
                    'dismiss' => [
                        'label' => 'Tolak',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Tutup pemberitahuan permintaan bergabung',
                    ],
                    'dismiss_all' => [
                        'label' => 'Tolak semua',
                        'confirmation_message' => 'Tolak semua permintaan bergabung yang tertunda?',
                    ],
                    'load_more' => [
                        'label' => 'Muat lagi',
                    ],
                ],
                'messages' => [
                    'not_approved' => ':count permintaan tidak disetujui. Grup sudah penuh atau tautan undangan sudah tidak aktif.',
                    'invite_inactive' => 'Permintaan tidak bisa disetujui karena tautan undangan ini sudah tidak aktif.',
                    'approved_success' => 'Permintaan bergabung disetujui.',
                    'approved_all_success' => ':count permintaan bergabung disetujui.',
                    'dismissed_success' => 'Permintaan bergabung ditolak.',
                    'dismissed_all_success' => ':count permintaan bergabung ditolak.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Gabung ke grup',
                ],
                'labels' => [
                    'default_group_name' => 'Grup',
                    'members_count' => ':count anggota',
                    'more_members' => ':count anggota lainnya',
                    'already_member' => 'Anda sudah menjadi anggota grup ini.',
                    'join_blocked' => 'Saat ini Anda tidak bisa bergabung dengan grup melalui undangan ini.',
                    'pending_review' => 'Permintaan bergabung Anda sudah dikirim dan sedang menunggu peninjauan admin.',
                    'requires_approval' => 'Anggota baru perlu persetujuan admin sebelum bergabung dengan grup ini.',
                    'open_access' => 'Anda bisa langsung bergabung dengan grup ini.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Batal',
                    ],
                    'open_group' => [
                        'label' => 'Buka grup',
                    ],
                    'request_pending' => [
                        'label' => 'Menunggu persetujuan',
                    ],
                    'request_to_join' => [
                        'label' => 'Minta bergabung',
                    ],
                    'join_group' => [
                        'label' => 'Gabung ke grup',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Tautan undangan ini sudah tidak aktif.',
                    'join_blocked' => 'Saat ini Anda tidak bisa bergabung dengan grup melalui undangan ini.',
                    'pending_request' => 'Permintaan bergabung Anda sudah dikirim dan masih menunggu persetujuan.',
                    'request_sent' => 'Permintaan bergabung Anda sudah dikirim kepada admin.',
                ],
            ],
        ],

        'past_members' => [
            'heading' => [
                'label' => 'Mantan anggota',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Cari mantan anggota',
                ],
            ],
            'labels' => [
                'no_results' => 'Mantan anggota tidak ditemukan',
                'reason_left' => 'Keluar dari grup',
                'reason_removed' => 'Dikeluarkan oleh admin',
                'reason_blocked' => 'Diblokir oleh admin',
                'at' => ':time',
            ],
        ],

        'blocked_members' => [
            'heading' => [
                'label' => 'Anggota yang diblokir',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Cari anggota yang diblokir',
                ],
            ],
            'labels' => [
                'no_results' => 'Anggota yang diblokir tidak ditemukan',
                'helper' => 'Anggota yang diblokir tidak bisa bergabung kembali sampai blokir dicabut.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Buka blokir',
                    'confirmation_message' => 'Buka blokir :member?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member bisa bergabung kembali melalui tautan undangan grup.',
            ],
        ],

        'banned_members' => [
            'heading' => [
                'label' => 'Anggota yang diblokir',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Cari anggota yang diblokir',
                ],
            ],
            'labels' => [
                'no_results' => 'Anggota yang diblokir tidak ditemukan',
                'helper' => 'Anggota yang diblokir tidak bisa bergabung kembali sampai blokir dicabut.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Buka blokir',
                    'confirmation_message' => 'Buka blokir :member?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member bisa bergabung kembali melalui tautan undangan grup.',
            ],
        ],
    ],

    'accessibility' => [
        'loading' => 'Memuat…',
        'unread_count' => 'Jumlah pesan yang belum dibaca',
        'unread_dot' => 'Tanda pesan belum dibaca',
        'disappearing' => 'Pesan sementara',
        'close' => 'Tutup',
        'back' => 'Kembali',
        'message' => 'Pesan',
        'chat_options' => 'Opsi obrolan',
        'more_options' => 'Opsi lainnya',
        'new_chat' => 'Obrolan baru',
        'home' => 'Beranda',
        'emoji' => 'Emoji',
        'attach' => 'Lampirkan',
        'send' => 'Kirim',
        'send_like' => 'Kirim tanda suka',
        'remove_upload' => 'Hapus :file',
        'cancel_reply' => 'Batalkan balasan',
        'play' => 'Putar',
        'pause' => 'Jeda',
        'mute' => 'Bisukan',
        'download' => 'Unduh :file',
        'add_media' => 'Tambahkan foto dan video',
        'add_files' => 'Tambahkan berkas',
        'group_photo' => 'Foto grup',
        'delete_photo' => 'Hapus foto',
        'edit_group_name' => 'Ubah nama grup',
        'save_group_name' => 'Simpan nama grup',
        'edit_description' => 'Ubah deskripsi',
        'save_description' => 'Simpan deskripsi',
        'link_options' => 'Opsi tautan',
        'link_name' => 'Nama tautan',
        'remove_member' => 'Batalkan pilihan :member',
        'member_actions' => 'Tindakan untuk :member',
        'search_conversations' => 'Cari obrolan',
    ],

    'recording' => [
        'delete_question' => 'Hapus rekaman ini?',
        'keep' => 'Simpan',
        'voice_message' => 'Pesan suara',
        'video_message' => 'Pesan video',
        'record_voice' => 'Rekam pesan suara',
        'record_video' => 'Rekam pesan video',
        'recorder' => 'Perekam',
        'starting' => 'Izinkan akses untuk melanjutkan…',
        'recording' => 'Merekam',
        'paused' => 'Dijeda',
        'sending' => 'Mengirim…',
        'start' => 'Mulai merekam',
        'pause' => 'Jeda',
        'resume' => 'Lanjutkan',
        'stop' => 'Berhenti',
        'retake' => 'Rekam ulang',
        'delete' => 'Hapus',
        'send' => 'Kirim',
        'preview' => 'Dengarkan atau tonton sebelum mengirim',
        'live_preview' => 'Pratinjau kamera',
        'camera_label' => 'Kamera',
        'microphone_label' => 'Mikrofon',
        'camera' => 'Kamera :number',
        'microphone' => 'Mikrofon :number',
        'seek' => 'Geser posisi',
        'fullscreen' => 'Layar penuh',
        'audio_unsupported' => 'Browser Anda tidak dapat memutar audio ini.',
        'denied' => 'Akses ke kamera atau mikrofon ditolak. Izinkan di pengaturan browser.',
        'no_device' => 'Tidak ada kamera atau mikrofon.',
        'unsupported' => 'Browser Anda tidak mendukung perekaman.',
        'insecure' => 'Perekaman memerlukan koneksi aman (HTTPS).',
        'failed' => 'Rekaman tidak dapat dikirim. Coba lagi.',
        'too_large' => 'Video lebih besar dari :size MB.',
        'too_long' => 'Video lebih panjang dari :seconds detik.',
        'unavailable' => 'Server ini tidak dapat menerima pesan suara atau video.',
    ],

    'drop' => [
        'here' => 'Letakkan berkas di sini untuk melampirkan',
        'busy' => 'Tunggu unggahan saat ini selesai.',
        'unavailable' => 'Anda tidak dapat melampirkan berkas di sini.',
    ],
    'important' => [
        'mark' => 'Tandai sebagai penting',
        'unmark' => 'Hapus tanda',
        'badge' => 'Penting',
        'title' => 'Pesan penting',
        'empty' => 'Pesan yang Anda tandai sebagai penting muncul di sini. Hanya Anda yang dapat melihatnya.',
        'more' => 'Tampilkan lebih banyak',
    ],

    'pins' => [
        'title' => 'Pesan tersemat',
        'pin' => 'Sematkan',
        'unpin' => 'Lepas sematan',
        'all' => 'Pesan tersemat',
        'close' => 'Tutup',
        'unpin_all' => 'Lepas semua',
        'heading' => 'Sematkan pesan ini?',
        'also_for' => 'Sematkan juga untuk :name',
        'cancel' => 'Batal',
        'you_pinned' => 'Anda menyematkan pesan',
        'pinned_by' => ':name menyematkan pesan',
        'line' => 'Menyematkan pesan',
    ],

    'reactions' => [
        'more' => 'Reaksi lainnya',
        'title' => 'Reaksi',
        'quick' => 'Reaksi ketuk dua kali',
        'change' => 'Ubah',
        'choose' => 'Pilih reaksi ketuk dua kali',
        'off' => 'Nonaktif',
        'close' => 'Tutup',
    ],

    'read_info' => [
        'today' => 'Dibaca: hari ini pukul :time',
        'yesterday' => 'Dibaca: kemarin pukul :time',
        'on' => 'Dibaca: :date pukul :time',
        'read' => 'Dibaca',
        'seen_by' => 'Dilihat oleh: :count',
    ],

    'search' => [
        'title' => 'Cari pesan',
        'placeholder' => 'Cari',
        'close' => 'Tutup',
        'older' => 'Hasil lebih lama',
        'newer' => 'Hasil lebih baru',
        'counter' => ':current dari :total',
        'none' => 'Tidak ditemukan',
        'from' => 'Dari',
        'members' => 'Cari anggota',
        'anyone' => 'Semua orang',
        'calendar' => 'Ke tanggal',
        'previous_month' => 'Bulan sebelumnya',
        'next_month' => 'Bulan berikutnya',
        'list' => 'Tampilkan sebagai daftar',
        'more' => 'Muat lagi',
        'all' => 'Semua',
        'media' => 'Media',
        'files' => 'Berkas',
        'links' => 'Tautan',
        'music' => 'Musik',
        'voice' => 'Suara',
        'shared' => 'Media bersama',
        'date' => 'Tanggal',
        'show_in_chat' => 'Tampilkan di chat',
        'download' => 'Unduh',
        'file_name' => 'Cari nama berkas',
        'hint' => 'Ketik untuk mencari pesan',
    ],

    'calendar' => [
        'choose_month' => 'Pilih bulan dan tahun',
        'previous_year' => 'Tahun sebelumnya',
        'next_year' => 'Tahun berikutnya',
        'clear' => 'Hapus tanggal',
    ],

    'chat_menu' => [
        'no_reply' => 'Tidak perlu dibalas',
        'open' => 'Buka',
        'read' => 'Tandai sudah dibaca',
        'unread' => 'Tandai belum dibaca',
        'info' => 'Info',
        'cancel' => 'Batal',
    ],

    'mute' => [
        'mute' => 'Bisukan notifikasi',
        'unmute' => 'Aktifkan notifikasi',
        'muted' => 'Dibisukan',
        'mentions' => 'Sebutan untuk Anda tetap memberi tahu.',
        'hour' => 'Selama 1 jam',
        'hours' => 'Selama 8 jam',
        'week' => 'Selama 1 minggu',
        'forever' => 'Sampai saya aktifkan',
    ],

    'history' => [
        'unread' => 'Pesan belum dibaca',
        'first_unread' => 'Pesan pertama yang belum dibaca',
        'latest' => 'Buka pesan terbaru',
        'latest_new' => 'Buka pesan terbaru (:count baru)',
    ],

    'reorder' => [
        'earlier' => 'Pindahkan :file lebih awal',
        'later' => 'Pindahkan :file lebih akhir',
        'moved' => ':file dipindahkan ke posisi :position dari :total',
    ],

    'next_unread' => [
        'pull' => 'Tarik ke atas untuk obrolan belum dibaca berikutnya',
        'release' => 'Lepaskan untuk membuka obrolan berikutnya',
        'none' => 'Tidak ada obrolan belum dibaca lainnya',
    ],

    'mentions' => [
        'label' => 'Sebut anggota',
    ],
];
