<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Laravel Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default  error messages used by
    | the Laravel validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of these messages here.
    |
    */
    'file' => 'Le champ :attribute doit être un fichier.',
    'image' => 'Le champ :attribute doit être une image.',
    'required' => 'Le champ :attribute est obligatoire.',
    'max' => [
        'array' => 'Le champ :attribute ne doit pas avoir plus de :max éléments.',
        'file' => 'Le champ :attribute ne doit pas dépasser :max kilo-octets.',
        'numeric' => 'Le champ :attribute ne doit pas être supérieur à :max.',
        'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
    ],
    'string' => ':attribute: saisissez du texte.',
    'integer' => ':attribute: saisissez un nombre entier.',
    'between' => [
        'numeric' => ':attribute: doit être compris entre :min et :max.',
    ],
    'in' => ':attribute: la valeur choisie n’est pas autorisée.',
    'enum' => ':attribute: la valeur choisie n’est pas autorisée.',
    'email' => ':attribute: saisissez une adresse e-mail valide.',
    'date' => ':attribute: saisissez une date valide.',
    'date_format' => ':attribute: utilisez le format :format.',
    'regex' => ':attribute: le format n’est pas valide.',
    'after' => ':attribute: doit être postérieur au :date.',
    'after_or_equal' => ':attribute: doit être le :date ou après.',
    'exists' => ':attribute: aucun enregistrement trouvé.',
    'boolean' => ':attribute: doit être oui ou non.',
    'array' => ':attribute: la valeur n’est pas valide.',
    'required_unless' => ':attribute: ce champ est obligatoire.',
    'unique' => ':attribute: cette valeur est déjà prise.',
    'dimensions' => ':attribute: les dimensions de l’image ne sont pas autorisées.',
    'min' => [
        'numeric' => ':attribute: doit être au moins :min.',
        'string' => ':attribute: saisissez au moins :min caractères.',
        'array' => ':attribute: choisissez-en au moins :min.',
    ],
    'uploaded' => ':attribute: l’envoi a échoué, réessayez.',
    'prohibited' => ':attribute: ce champ doit rester vide.',
    'mimes' => 'Le champ :attribute doit être un fichier de type :values.',

    'password' => [
        'mixed' => ':attribute : au moins une majuscule et une minuscule sont requises.',
        'numbers' => ':attribute : au moins un chiffre est requis.',
        'symbols' => ':attribute : au moins un symbole est requis.',
    ],
    'timezone' => ':attribute : indiquez un fuseau horaire valide.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [],
];
