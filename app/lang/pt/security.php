<?php

return [
    'hint' => 'Para alterar o e-mail ou repor o início de sessão em dois fatores é necessária a sua própria palavra-passe.',
    'email_changed' => [
        'subject' => 'O e-mail da sua conta foi alterado',
        'line' => 'Um administrador alterou o endereço de e-mail da sua conta e terminou todas as sessões. Se não contava com isto, contacte o suporte.',
    ],
    'two_factor_reset' => [
        'subject' => 'O início de sessão em dois fatores foi reposto',
        'line' => 'Um administrador repôs o início de sessão em dois fatores da sua conta e terminou todas as sessões. Se não contava com isto, altere a palavra-passe e contacte o suporte.',
    ],
    'two_factor_attempts' => [
        'subject' => 'Códigos de dois fatores errados repetidos',
        'line' => 'A sua palavra-passe foi introduzida, seguida de muitos códigos de dois fatores errados. Se não foi você, altere já a palavra-passe.',
    ],
    'sign_in_locked' => [
        'subject' => 'O início de sessão na sua conta está temporariamente bloqueado',
        'line' => 'Foram introduzidas muitas palavras-passe erradas na sua conta a partir de vários locais, por isso o início de sessão em novos dispositivos está suspenso por alguns minutos. Os dispositivos já utilizados não são afetados. Se não foi você, altere a palavra-passe.',
    ],
];
