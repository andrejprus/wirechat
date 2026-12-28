<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Låt inte andra hitta mig via mitt telefonnummer',
            'description' => 'På som standard: nummer kan inte verifieras här eftersom inga sms skickas. Stäng av för att kunna hittas med hela numret. Ett nummer som två konton anger hittar inget av dem.',
        ],
        'hide_email' => [
            'label' => 'Låt inte andra hitta mig via min e-postadress',
            'description' => 'När det är på hittar en sökning på hela adressen dig inte. Namn och användarnamn fungerar fortfarande. Inloggning och lösenordsåterställning påverkas inte.',
        ],
    ],
    'phone' => [
        'label' => 'Telefonnummer',
        'hint' => 'Valfritt. Börja med + och landskoden (:code). Andra ser det aldrig. Spara ett tomt fält för att ta bort det.',
        'format' => 'Ange hela numret, med + och landskod först.',
        'too_many' => 'Du har bytt nummer för många gånger. Försök i morgon.',
        'save' => 'Spara nummer',
        'saved' => 'Telefonnumret har sparats.',
        'removed' => 'Telefonnumret har tagits bort.',
    ],
];
