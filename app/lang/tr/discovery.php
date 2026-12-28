<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Başkaları beni telefon numaramla bulamasın',
            'description' => 'Varsayılan olarak açık: SMS gönderilmediği için numaralar burada doğrulanamaz. Tam numaranızla bulunmak için kapatın. İki hesabın verdiği numara hiçbirini bulmaz.',
        ],
        'hide_email' => [
            'label' => 'Başkaları beni e-posta adresimle bulamasın',
            'description' => 'Açıkken tam adresinizle arama sizi bulmaz. Adınız ve kullanıcı adınız yine çalışır. Giriş ve parola sıfırlama etkilenmez.',
        ],
    ],
    'phone' => [
        'label' => 'Telefon numarası',
        'hint' => 'İsteğe bağlı. + ve ülke koduyla başlayın (:code). Başkaları asla görmez. Kaldırmak için alanı boş kaydedin.',
        'format' => '+ ve ülke koduyla başlayarak numaranın tamamını girin.',
        'too_many' => 'Numaranızı çok sık değiştirdiniz. Yarın tekrar deneyin.',
        'save' => 'Numarayı kaydet',
        'saved' => 'Telefon numarası kaydedildi.',
        'removed' => 'Telefon numarası kaldırıldı.',
    ],
];
