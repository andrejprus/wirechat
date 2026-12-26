<?php

return [
    'login' => [
        'title' => 'Masuk',
        'submit' => 'Masuk',
        'remember' => 'Tetap masuk',
        'forgot' => 'Lupa kata sandi?',
        'no_account' => 'Belum punya akun?',
    ],
    'register' => [
        'title' => 'Buat akun',
        'submit' => 'Buat akun',
        'have_account' => 'Sudah punya akun?',
    ],
    'forgot' => [
        'title' => 'Lupa kata sandi?',
        'intro' => 'Masukkan alamat email Anda. Kami akan mengirimkan tautan untuk membuat kata sandi baru.',
        'submit' => 'Kirim tautan pengaturan ulang',
        'sent' => 'Jika alamat email ini terdaftar, kami sudah mengirimkan tautan untuk mengatur ulang kata sandi Anda.',
    ],
    'reset' => [
        'title' => 'Buat kata sandi baru',
        'submit' => 'Simpan kata sandi',
        'done' => 'Kata sandi Anda sudah diubah. Sekarang Anda bisa masuk.',
        'again' => 'Minta tautan baru',
    ],
    'verify' => [
        'title' => 'Verifikasi email Anda',
        'intro' => 'Kami perlu memastikan bahwa :email adalah alamat email Anda. Buka tautan dalam email yang kami kirim untuk melihat daftar obrolan Anda.',
        'resend' => 'Kirim ulang tautan',
        'sent' => 'Tautan verifikasi telah dikirim ke alamat email Anda.',
        'mail' => [
            'subject' => 'Verifikasi alamat email Anda',
            'intro' => 'Klik tombol di bawah untuk mengonfirmasi alamat email Anda dan mulai mengobrol.',
            'action' => 'Verifikasi email',
            'expires' => 'Tautan ini akan kedaluwarsa dalam :count menit.',
            'ignore' => 'Jika Anda tidak membuat akun, abaikan email ini.',
        ],
    ],
    'language' => 'Bahasa',
    'back' => 'Kembali ke halaman masuk',
    'show_password' => 'Tampilkan kata sandi',
    'logout' => 'Keluar',
    'fields' => [
        'name' => 'Nama',
        'email' => 'Alamat email',
        'password' => 'Kata sandi',
        'new_password' => 'Kata sandi baru',
        'password_confirmation' => 'Konfirmasi kata sandi',
    ],
    'errors' => [
        'failed' => 'Email atau kata sandi salah.',
        'throttle' => 'Terlalu banyak percobaan. Coba lagi dalam :seconds detik.',
        'reset' => 'Tautan pengaturan ulang kata sandi ini tidak valid atau sudah kedaluwarsa.',
    ],
    'validation' => [
        'required' => 'Masukkan :attribute Anda.',
        'string' => 'Kolom :attribute harus berupa teks.',
        'email' => 'Masukkan alamat email yang valid.',
        'max' => [
            'string' => 'Panjang :attribute maksimal :max karakter.',
        ],
        'min' => [
            'string' => 'Panjang :attribute minimal :min karakter.',
        ],
        'confirmed' => 'Kata sandi tidak cocok.',
        'unique' => 'Sudah ada akun yang menggunakan :attribute ini.',
    ],
    'attributes' => [
        'name' => 'nama',
        'email' => 'alamat email',
        'password' => 'kata sandi',
        'token' => 'tautan pengaturan ulang',
    ],
    'mail' => [
        'subject' => 'Atur ulang kata sandi Anda',
        'greeting' => 'Halo :name,',
        'intro' => 'Kami mengirimkan email ini karena ada permintaan untuk mengatur ulang kata sandi akun Anda.',
        'action' => 'Atur ulang kata sandi',
        'expires' => 'Tautan ini akan kedaluwarsa dalam :count menit dan hanya bisa digunakan sekali.',
        'ignore' => 'Jika Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini.',
    ],
];
