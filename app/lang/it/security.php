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
];
