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
    'file' => 'Lauke „:attribute“ turi būti failas.',
    'image' => 'Lauke „:attribute“ turi būti vaizdas.',
    'required' => 'Laukas „:attribute“ yra privalomas.',
    'max' => [
        'array' => 'Didžiausias elementų skaičius lauke „:attribute“: :max.',
        'file' => 'Didžiausias failo dydis lauke „:attribute“: :max KB.',
        'numeric' => 'Lauko „:attribute“ reikšmė negali būti didesnė nei :max.',
        'string' => 'Didžiausias simbolių skaičius lauke „:attribute“: :max.',
    ],
    'string' => ':attribute: įveskite tekstą.',
    'integer' => ':attribute: įveskite sveikąjį skaičių.',
    'between' => [
        'numeric' => ':attribute: turi būti nuo :min iki :max.',
    ],
    'in' => ':attribute: pasirinkta reikšmė neleidžiama.',
    'enum' => ':attribute: pasirinkta reikšmė neleidžiama.',
    'email' => ':attribute: įveskite galiojantį el. pašto adresą.',
    'date' => ':attribute: įveskite galiojančią datą.',
    'date_format' => ':attribute: naudokite formatą :format.',
    'regex' => ':attribute: formatas netinkamas.',
    'after' => ':attribute: turi būti vėliau nei :date.',
    'after_or_equal' => ':attribute: turi būti :date arba vėliau.',
    'exists' => ':attribute: tokio įrašo nėra.',
    'boolean' => ':attribute: turi būti taip arba ne.',
    'array' => ':attribute: reikšmė netinkama.',
    'required_unless' => ':attribute: šis laukas privalomas.',
    'unique' => ':attribute: ši reikšmė jau užimta.',
    'dimensions' => ':attribute: paveikslėlio matmenys neleidžiami.',
    'min' => [
        'numeric' => ':attribute: turi būti bent :min.',
        'string' => ':attribute: įveskite bent :min simbolius (-ių).',
        'array' => ':attribute: pasirinkite bent :min.',
    ],
    'uploaded' => ':attribute: įkelti nepavyko, bandykite dar kartą.',
    'prohibited' => ':attribute: šis laukas turi likti tuščias.',
    'mimes' => 'Lauko „:attribute“ failo tipas turi būti vienas iš šių: :values.',

    'password' => [
        'mixed' => ':attribute: reikia bent vienos didžiosios ir vienos mažosios raidės.',
        'numbers' => ':attribute: reikia bent vieno skaitmens.',
        'symbols' => ':attribute: reikia bent vieno simbolio.',
    ],
    'timezone' => ':attribute: nurodykite tinkamą laiko juostą.',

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
