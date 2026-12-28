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
    'file' => 'Das Feld :attribute muss eine Datei sein.',
    'image' => 'Das Feld :attribute muss ein Bild sein.',
    'required' => 'Das Feld :attribute ist erforderlich.',
    'max' => [
        'array' => 'Das Feld :attribute darf nicht mehr als :max Elemente enthalten.',
        'file' => 'Das Feld :attribute darf nicht größer als :max Kilobyte sein.',
        'numeric' => 'Das Feld :attribute darf nicht größer als :max sein.',
        'string' => 'Das Feld :attribute darf nicht größer als :max Zeichen sein.',
    ],
    'string' => ':attribute: bitte Text eingeben.',
    'integer' => ':attribute: bitte eine ganze Zahl eingeben.',
    'between' => [
        'numeric' => ':attribute: muss zwischen :min und :max liegen.',
    ],
    'in' => ':attribute: der gewählte Wert ist nicht zulässig.',
    'enum' => ':attribute: der gewählte Wert ist nicht zulässig.',
    'email' => ':attribute: bitte eine gültige E-Mail-Adresse eingeben.',
    'date' => ':attribute: bitte ein gültiges Datum eingeben.',
    'date_format' => ':attribute: bitte das Format :format verwenden.',
    'regex' => ':attribute: das Format ist ungültig.',
    'after' => ':attribute: muss nach :date liegen.',
    'after_or_equal' => ':attribute: muss :date oder später sein.',
    'exists' => ':attribute: kein solcher Eintrag gefunden.',
    'boolean' => ':attribute: muss Ja oder Nein sein.',
    'array' => ':attribute: der Wert ist ungültig.',
    'required_unless' => ':attribute: dieses Feld ist erforderlich.',
    'unique' => ':attribute: dieser Wert ist bereits vergeben.',
    'dimensions' => ':attribute: die Bildabmessungen sind nicht zulässig.',
    'min' => [
        'numeric' => ':attribute: muss mindestens :min sein.',
        'string' => ':attribute: bitte mindestens :min Zeichen eingeben.',
        'array' => ':attribute: bitte mindestens :min auswählen.',
    ],
    'uploaded' => ':attribute: Hochladen fehlgeschlagen, bitte erneut versuchen.',
    'prohibited' => ':attribute: dieses Feld muss leer bleiben.',
    'mimes' => 'Das Feld :attribute muss eine Datei vom Typ :values sein.',

    'password' => [
        'mixed' => ':attribute: mindestens ein Groß- und ein Kleinbuchstabe sind nötig.',
        'numbers' => ':attribute: mindestens eine Ziffer ist nötig.',
        'symbols' => ':attribute: mindestens ein Sonderzeichen ist nötig.',
    ],
    'timezone' => ':attribute: muss eine gültige Zeitzone sein.',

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
