<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Lad ikke andre finde mig via mit telefonnummer',
            'description' => 'Slået til som standard: numre kan ikke bekræftes her, da der ikke sendes sms. Slå fra for at kunne findes med hele nummeret. Et nummer, som to konti oplyser, finder ingen af dem.',
        ],
        'hide_email' => [
            'label' => 'Lad ikke andre finde mig via min e-mailadresse',
            'description' => 'Når den er slået til, finder en søgning på hele adressen dig ikke. Navn og brugernavn virker stadig. Login og nulstilling af adgangskode ændres ikke.',
        ],
    ],
    'phone' => [
        'label' => 'Telefonnummer',
        'hint' => 'Valgfrit. Start med + og landekoden (:code). Andre ser det aldrig. Gem et tomt felt for at fjerne det.',
        'format' => 'Indtast hele nummeret, med + og landekode først.',
        'too_many' => 'Du har skiftet nummer for mange gange. Prøv igen i morgen.',
        'save' => 'Gem nummer',
        'saved' => 'Telefonnummeret er gemt.',
        'removed' => 'Telefonnummeret er fjernet.',
    ],
];
