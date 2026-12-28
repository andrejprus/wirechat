<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Non permettere di trovarmi tramite il numero di telefono',
            'description' => 'Attivo per impostazione predefinita: qui i numeri non si possono verificare, non vengono inviati SMS. Disattiva per essere trovato con il numero completo. Un numero indicato da due account non ne trova nessuno.',
        ],
        'hide_email' => [
            'label' => 'Non permettere di trovarmi tramite l’indirizzo e-mail',
            'description' => 'Se attivo, la ricerca del tuo indirizzo completo non ti trova. Nome e nome utente funzionano ancora. Accesso e reimpostazione della password non cambiano.',
        ],
    ],
    'phone' => [
        'label' => 'Numero di telefono',
        'hint' => 'Facoltativo. Inizia con + e il prefisso del paese (:code). Gli altri non lo vedono mai. Salva il campo vuoto per rimuoverlo.',
        'format' => 'Inserisci il numero completo, iniziando con + e il prefisso del paese.',
        'too_many' => 'Hai cambiato numero troppe volte. Riprova domani.',
        'save' => 'Salva numero',
        'saved' => 'Numero di telefono salvato.',
        'removed' => 'Numero di telefono rimosso.',
    ],
];
