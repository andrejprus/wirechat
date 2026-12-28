<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Varsayılan Laravel Doğrulama Dil Satırları
    |--------------------------------------------------------------------------
    |
    | Aşağıdaki dil satırları, Laravel doğrulayıcı sınıfı tarafından kullanılan
    | varsayılan hata mesajlarını içerir. Boyut kuralları gibi bazı kuralların
    | birden fazla versiyonu olabilir. Bu mesajları ihtiyacınıza göre düzenleyebilirsiniz.
    |
    */
    'file' => ':attribute bir dosya olmalıdır.',
    'image' => ':attribute bir resim olmalıdır.',
    'required' => ':attribute alanı gereklidir.',
    'max' => [
        'array' => ':attribute alanı en fazla :max öğe içerebilir.',
        'file' => ':attribute alanı en fazla :max kilobayt olmalıdır.',
        'numeric' => ':attribute alanı en fazla :max olmalıdır.',
        'string' => ':attribute alanı en fazla :max karakter olmalıdır.',
    ],
    'string' => ':attribute: metin girin.',
    'integer' => ':attribute: tam sayı girin.',
    'between' => [
        'numeric' => ':attribute: :min ile :max arasında olmalı.',
    ],
    'in' => ':attribute: seçilen değere izin verilmiyor.',
    'enum' => ':attribute: seçilen değere izin verilmiyor.',
    'email' => ':attribute: geçerli bir e-posta adresi girin.',
    'date' => ':attribute: geçerli bir tarih girin.',
    'date_format' => ':attribute: :format biçimini kullanın.',
    'regex' => ':attribute: biçim geçerli değil.',
    'after' => ':attribute: :date tarihinden sonra olmalı.',
    'after_or_equal' => ':attribute: :date veya sonrası olmalı.',
    'exists' => ':attribute: böyle bir kayıt bulunamadı.',
    'boolean' => ':attribute: evet veya hayır olmalı.',
    'array' => ':attribute: değer geçerli değil.',
    'required_unless' => ':attribute: bu alan zorunludur.',
    'unique' => ':attribute: bu değer zaten kullanılıyor.',
    'dimensions' => ':attribute: resim boyutlarına izin verilmiyor.',
    'min' => [
        'numeric' => ':attribute: en az :min olmalı.',
        'string' => ':attribute: en az :min karakter girin.',
        'array' => ':attribute: en az :min tane seçin.',
    ],
    'uploaded' => ':attribute: yükleme başarısız oldu, tekrar deneyin.',
    'prohibited' => ':attribute: bu alan boş kalmalı.',
    'mimes' => ':attribute şu türde bir dosya olmalıdır: :values.',

    /*
    |--------------------------------------------------------------------------
    | Özel Doğrulama Dil Satırları
    |--------------------------------------------------------------------------
    |
    | Burada, belirli bir doğrulama kuralı için özel hata mesajları belirtebilirsiniz.
    | "attribute.rule" adlandırma kuralını kullanarak özel mesajlar tanımlayabilirsiniz.
    |
    */

    'password' => [
        'mixed' => ':attribute: en az bir büyük ve bir küçük harf içermelidir.',
        'numbers' => ':attribute: en az bir rakam içermelidir.',
        'symbols' => ':attribute: en az bir sembol içermelidir.',
    ],
    'timezone' => ':attribute: geçerli bir saat dilimi olmalıdır.',
    'custom' => [],

];
