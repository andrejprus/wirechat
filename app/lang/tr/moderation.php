<?php

return [
    'nav' => [
        'appeals' => 'İtirazlar',
        'journal' => 'Günlük',
        'signins' => 'Girişler',
    ],
    'filters' => [
        'all' => 'Tümü',
        'from' => 'Başlangıç',
        'to' => 'Bitiş',
        'export' => 'CSV dışa aktar',
        'journal_search' => 'Kişi, nesne veya IP ile ara',
        'signins_search' => 'E-posta veya IP ile ara',
    ],
    'columns' => [
        'number' => 'Numara',
        'time' => 'Zaman',
        'actor' => 'Kim',
        'action' => 'İşlem',
        'subject' => 'Nesne',
        'number_of_subject' => 'Nesne numarası',
        'reason' => 'Neden',
        'before' => 'Önce',
        'after' => 'Sonra',
        'ip' => 'IP adresi',
        'device' => 'Cihaz',
        'result' => 'Sonuç',
    ],
    'actions' => [
        'user_edited' => 'Hesap düzenlendi',
        'user_verified' => 'E-posta bir yönetici tarafından onaylandı',
        'reset_sent' => 'Parola sıfırlama bağlantısı gönderildi',
        'verification_sent' => 'Onay e-postası gönderildi',
        'user_restricted' => 'Kullanıcı kısıtlandı',
        'user_unrestricted' => 'Kullanıcı kısıtlaması kaldırıldı',
        'group_blocked' => 'Grup kısıtlandı',
        'group_unblocked' => 'Grup kısıtlaması kaldırıldı',
        'appeal_decided' => 'İtiraz karara bağlandı',
        'user_blocked' => 'Kullanıcı engellendi',
        'user_unblocked' => 'Kullanıcının engeli kaldırıldı',
        'group_deleted' => 'Grup silindi',
    ],
    'signins' => [
        'success' => 'Giriş yapıldı',
        'failed' => 'Başarısız deneme',
    ],
];
