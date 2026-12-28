<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Nedovoliť ostatným nájsť ma podľa telefónneho čísla',
            'description' => 'Predvolene zapnuté: čísla tu nemožno overiť, pretože sa neposielajú SMS. Vypnite, aby vás bolo možné nájsť podľa celého čísla. Číslo uvedené pri dvoch účtoch nenájde žiadny.',
        ],
        'hide_email' => [
            'label' => 'Nedovoliť ostatným nájsť ma podľa e-mailu',
            'description' => 'Keď je zapnuté, hľadanie celej adresy vás nenájde. Meno a používateľské meno fungujú ďalej. Prihlásenie a obnova hesla sa nemenia.',
        ],
    ],
    'phone' => [
        'label' => 'Telefónne číslo',
        'hint' => 'Nepovinné. Začnite znakom + a predvoľbou krajiny (:code). Ostatní ho neuvidia. Uložením prázdneho poľa ho odstránite.',
        'format' => 'Zadajte celé číslo začínajúce + a predvoľbou krajiny.',
        'too_many' => 'Číslo ste menili príliš často. Skúste to zajtra.',
        'save' => 'Uložiť číslo',
        'saved' => 'Telefónne číslo uložené.',
        'removed' => 'Telefónne číslo odstránené.',
    ],
];
