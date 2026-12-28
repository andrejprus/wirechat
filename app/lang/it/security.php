<?php

return [
    'hint' => 'Per modificare l’email o reimpostare l’accesso a due fattori serve la tua password.',
    'email_changed' => [
        'subject' => 'L’email del tuo account è stata modificata',
        'line' => 'Un amministratore ha modificato l’indirizzo email del tuo account e lo ha disconnesso ovunque. Se non te lo aspettavi, contatta l’assistenza.',
    ],
    'two_factor_reset' => [
        'subject' => 'L’accesso a due fattori è stato reimpostato',
        'line' => 'Un amministratore ha reimpostato l’accesso a due fattori del tuo account e lo ha disconnesso ovunque. Se non te lo aspettavi, cambia la password e contatta l’assistenza.',
    ],
    'two_factor_attempts' => [
        'subject' => 'Ripetuti codici a due fattori errati',
        'line' => 'È stata inserita la tua password, seguita da molti codici a due fattori errati. Se non sei stato tu, cambia subito la password.',
    ],
    'sign_in_locked' => [
        'subject' => 'L’accesso al tuo account è temporaneamente bloccato',
        'line' => 'Per il tuo account sono state inserite molte password errate da luoghi diversi, quindi l’accesso da nuovi dispositivi è sospeso per alcuni minuti. I dispositivi già usati non sono interessati. Se non eri tu, cambia la password.',
    ],
    'password_changed' => [
        'subject' => 'La tua password è stata modificata',
        'line' => 'La password del tuo account è stata modificata. Se non sei stato tu, impostane subito una nuova e contatta l’assistenza.',
    ],
    'two_factor_enabled' => [
        'subject' => 'L’accesso a due fattori è stato attivato',
        'line' => 'L’accesso a due fattori è ora attivo sul tuo account. Se non sei stato tu, contatta l’assistenza.',
    ],
    'two_factor_disabled' => [
        'subject' => 'L’accesso a due fattori è stato disattivato',
        'line' => 'L’accesso a due fattori è ora disattivato sul tuo account. Se non sei stato tu, cambia la password e contatta l’assistenza.',
    ],
];
