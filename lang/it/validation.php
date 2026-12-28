<?php

return [
    'file' => 'Il campo «:attribute» deve contenere un file.',
    'image' => 'Il campo «:attribute» deve contenere un’immagine.',
    'required' => 'Il campo «:attribute» è obbligatorio.',
    'max' => [
        'array' => 'Numero massimo di elementi per «:attribute»: :max.',
        'file' => 'Dimensione massima del file per «:attribute»: :max kB.',
        'numeric' => 'Il valore del campo «:attribute» non può essere superiore a :max.',
        'string' => 'Numero massimo di caratteri per «:attribute»: :max.',
    ],
    'string' => ':attribute: inserisci del testo.',
    'integer' => ':attribute: inserisci un numero intero.',
    'between' => [
        'numeric' => ':attribute: deve essere compreso tra :min e :max.',
    ],
    'in' => ':attribute: il valore scelto non è consentito.',
    'email' => ':attribute: inserisci un indirizzo email valido.',
    'date' => ':attribute: inserisci una data valida.',
    'date_format' => ':attribute: usa il formato :format.',
    'regex' => ':attribute: il formato non è valido.',
    'after' => ':attribute: deve essere successivo a :date.',
    'after_or_equal' => ':attribute: deve essere :date o successivo.',
    'exists' => ':attribute: nessun record trovato.',
    'boolean' => ':attribute: deve essere sì o no.',
    'array' => ':attribute: il valore non è valido.',
    'required_unless' => ':attribute: questo campo è obbligatorio.',
    'unique' => ':attribute: questo valore è già in uso.',
    'dimensions' => ':attribute: le dimensioni dell’immagine non sono consentite.',
    'min' => [
        'numeric' => ':attribute: deve essere almeno :min.',
        'string' => ':attribute: inserisci almeno :min caratteri.',
        'array' => ':attribute: scegline almeno :min.',
    ],
    'mimes' => 'Tipi di file consentiti per il campo «:attribute»: :values.',
    'custom' => [],
];
