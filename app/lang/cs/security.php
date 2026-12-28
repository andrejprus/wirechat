<?php

return [
    'hint' => 'Ke změně e-mailu nebo resetování dvoufázového přihlášení je potřeba vaše vlastní heslo.',
    'email_changed' => [
        'subject' => 'E-mail vašeho účtu byl změněn',
        'line' => 'Správce změnil e-mailovou adresu vašeho účtu a odhlásil jej na všech zařízeních. Pokud jste to nečekali, kontaktujte podporu.',
    ],
    'two_factor_reset' => [
        'subject' => 'Dvoufázové přihlášení bylo resetováno',
        'line' => 'Správce resetoval dvoufázové přihlášení vašeho účtu a odhlásil jej na všech zařízeních. Pokud jste to nečekali, změňte si heslo a kontaktujte podporu.',
    ],
    'two_factor_attempts' => [
        'subject' => 'Opakované chybné ověřovací kódy',
        'line' => 'Bylo zadáno vaše heslo a poté mnoho chybných ověřovacích kódů. Pokud jste to nebyli vy, ihned si změňte heslo.',
    ],
    'sign_in_locked' => [
        'subject' => 'Přihlášení k vašemu účtu je dočasně zablokováno',
        'line' => 'K vašemu účtu bylo z různých míst zadáno mnoho nesprávných hesel, proto je přihlášení z nových zařízení na několik minut pozastaveno. Dříve použitých zařízení se to netýká. Pokud jste to nebyli vy, změňte si heslo.',
    ],
];
