<?php

return [
    'hint' => 'E-postayı değiştirmek veya iki adımlı girişi sıfırlamak için kendi parolanız gerekir.',
    'email_changed' => [
        'subject' => 'Hesabınızın e-posta adresi değiştirildi',
        'line' => 'Bir yönetici hesabınızın e-posta adresini değiştirdi ve her yerde oturumu kapattı. Bunu beklemiyorsanız destekle iletişime geçin.',
    ],
    'two_factor_reset' => [
        'subject' => 'İki adımlı giriş sıfırlandı',
        'line' => 'Bir yönetici hesabınızın iki adımlı girişini sıfırladı ve her yerde oturumu kapattı. Bunu beklemiyorsanız parolanızı değiştirin ve destekle iletişime geçin.',
    ],
    'two_factor_attempts' => [
        'subject' => 'Art arda yanlış doğrulama kodları',
        'line' => 'Parolanız girildi, ardından birçok yanlış doğrulama kodu denendi. Bu siz değilseniz parolanızı hemen değiştirin.',
    ],
    'sign_in_locked' => [
        'subject' => 'Hesabınıza giriş geçici olarak kilitlendi',
        'line' => 'Hesabınız için farklı yerlerden çok sayıda yanlış parola girildi, bu yüzden yeni cihazlardan giriş birkaç dakikalığına durduruldu. Daha önce kullandığınız cihazlar etkilenmez. Bu siz değilseniz parolanızı değiştirin.',
    ],
];
