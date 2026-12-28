<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Nedovolit ostatním najít mě podle telefonního čísla',
            'description' => 'Ve výchozím stavu zapnuto: čísla zde nelze ověřit, protože se neposílají SMS. Vypněte, aby vás bylo možné najít podle celého čísla. Číslo uvedené u dvou účtů nenajde žádný.',
        ],
        'hide_email' => [
            'label' => 'Nedovolit ostatním najít mě podle e-mailu',
            'description' => 'Když je zapnuto, hledání celé adresy vás nenajde. Jméno a uživatelské jméno fungují dál. Přihlášení a obnova hesla se nemění.',
        ],
    ],
    'phone' => [
        'label' => 'Telefonní číslo',
        'hint' => 'Nepovinné. Začněte znakem + a předvolbou země (:code). Ostatní ho neuvidí. Uložením prázdného pole ho odstraníte.',
        'format' => 'Zadejte celé číslo začínající + a předvolbou země.',
        'too_many' => 'Číslo jste měnili příliš často. Zkuste to zítra.',
        'save' => 'Uložit číslo',
        'saved' => 'Telefonní číslo uloženo.',
        'removed' => 'Telefonní číslo odstraněno.',
    ],
];
