<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Jangan izinkan orang lain menemukan saya lewat nomor telepon',
            'description' => 'Aktif secara bawaan: nomor tidak dapat diverifikasi di sini karena SMS tidak dikirim. Matikan agar dapat ditemukan dengan nomor lengkap. Nomor yang dipakai dua akun tidak menemukan keduanya.',
        ],
        'hide_email' => [
            'label' => 'Jangan izinkan orang lain menemukan saya lewat alamat email',
            'description' => 'Jika aktif, pencarian alamat lengkap Anda tidak menemukan Anda. Nama dan nama pengguna tetap berfungsi. Masuk dan atur ulang kata sandi tidak terpengaruh.',
        ],
    ],
    'phone' => [
        'label' => 'Nomor telepon',
        'hint' => 'Opsional. Mulai dengan + dan kode negara (:code). Orang lain tidak pernah melihatnya. Simpan kolom kosong untuk menghapus.',
        'format' => 'Masukkan nomor lengkap, diawali + dan kode negara.',
        'too_many' => 'Anda terlalu sering mengganti nomor. Coba lagi besok.',
        'save' => 'Simpan nomor',
        'saved' => 'Nomor telepon disimpan.',
        'removed' => 'Nomor telepon dihapus.',
    ],
];
