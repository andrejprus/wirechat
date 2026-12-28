<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Nu permite să fiu găsit după numărul de telefon',
            'description' => 'Activat implicit: numerele nu pot fi verificate aici, deoarece nu se trimit SMS-uri. Dezactivați pentru a fi găsit după numărul complet. Un număr indicat de două conturi nu găsește niciunul.',
        ],
        'hide_email' => [
            'label' => 'Nu permite să fiu găsit după adresa de e-mail',
            'description' => 'Când este activat, căutarea adresei complete nu vă găsește. Numele și numele de utilizator funcționează în continuare. Autentificarea și resetarea parolei nu se schimbă.',
        ],
    ],
    'phone' => [
        'label' => 'Număr de telefon',
        'hint' => 'Opțional. Începeți cu + și prefixul țării (:code). Ceilalți nu îl văd. Salvați câmpul gol pentru a-l șterge.',
        'format' => 'Introduceți numărul complet, începând cu + și prefixul țării.',
        'too_many' => 'Ați schimbat numărul de prea multe ori. Încercați mâine.',
        'save' => 'Salvează numărul',
        'saved' => 'Numărul de telefon a fost salvat.',
        'removed' => 'Numărul de telefon a fost șters.',
    ],
];
