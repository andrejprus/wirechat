<?php

return [
    'login' => [
        'title' => 'Giriş yap',
        'submit' => 'Giriş yap',
        'remember' => 'Beni hatırla',
        'forgot' => 'Parolanızı mı unuttunuz?',
        'no_account' => 'Hesabınız yok mu?',
    ],
    'register' => [
        'title' => 'Hesap oluştur',
        'submit' => 'Hesap oluştur',
        'have_account' => 'Zaten kayıtlı mısınız?',
    ],
    'forgot' => [
        'title' => 'Parolanızı mı unuttunuz?',
        'intro' => 'E-posta adresinizi girin, yeni parola belirlemeniz için bir bağlantı gönderelim.',
        'submit' => 'Bağlantı gönder',
        'sent' => 'Bu adrese ait bir hesap varsa parola sıfırlama bağlantısı gönderdik.',
    ],
    'reset' => [
        'title' => 'Yeni parola belirle',
        'submit' => 'Parolayı kaydet',
        'done' => 'Parolanız değiştirildi. Şimdi giriş yapabilirsiniz.',
        'again' => 'Yeni bağlantı iste',
    ],
    'back' => 'Girişe dön',
    'show_password' => 'Şifreyi göster',
    'logout' => 'Çıkış yap',
    'fields' => [
        'name' => 'Ad',
        'email' => 'E-posta',
        'password' => 'Parola',
        'new_password' => 'Yeni parola',
        'password_confirmation' => 'Parolayı onayla',
    ],
    'errors' => [
        'failed' => 'E-posta veya parola hatalı.',
        'throttle' => 'Çok fazla deneme. Lütfen :seconds saniye sonra tekrar deneyin.',
        'reset' => 'Bu bağlantı geçersiz veya süresi dolmuş.',
    ],
    'validation' => [
        'required' => ':attribute alanını doldurun.',
        'string' => ':attribute metin olmalıdır.',
        'email' => 'Geçerli bir e-posta adresi girin.',
        'max' => [
            'string' => ':attribute en fazla :max karakter olabilir.',
        ],
        'min' => [
            'string' => ':attribute en az :min karakter olmalıdır.',
        ],
        'confirmed' => 'Parolalar eşleşmiyor.',
        'unique' => 'Bu :attribute zaten kayıtlı.',
    ],
    'attributes' => [
        'name' => 'ad',
        'email' => 'e-posta adresi',
        'password' => 'parola',
        'token' => 'bağlantı',
    ],
    'mail' => [
        'subject' => 'Parola sıfırlama',
        'greeting' => 'Merhaba :name,',
        'intro' => 'Hesabınız için parola sıfırlama istendiği için bu e-postayı alıyorsunuz.',
        'action' => 'Parolayı sıfırla',
        'expires' => 'Bu bağlantı :count dakika geçerlidir ve bir kez kullanılır.',
        'ignore' => 'Bu isteği siz yapmadıysanız bu e-postayı dikkate almayın.',
    ],
];
