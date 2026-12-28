<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Anderen mogen mij niet vinden via mijn telefoonnummer',
            'description' => 'Standaard aan: nummers kunnen hier niet worden gecontroleerd, er wordt geen sms verstuurd. Zet uit om via je volledige nummer gevonden te worden. Een nummer bij twee accounts vindt geen van beide.',
        ],
        'hide_email' => [
            'label' => 'Anderen mogen mij niet vinden via mijn e-mailadres',
            'description' => 'Als dit aan staat, vindt zoeken op je volledige adres je niet. Naam en gebruikersnaam werken nog wel. Inloggen en wachtwoordherstel veranderen niet.',
        ],
    ],
    'phone' => [
        'label' => 'Telefoonnummer',
        'hint' => 'Optioneel. Begin met + en de landcode (:code). Anderen zien het nooit. Sla een leeg veld op om het te verwijderen.',
        'format' => 'Voer het volledige nummer in, beginnend met + en de landcode.',
        'too_many' => 'Je hebt je nummer te vaak gewijzigd. Probeer het morgen opnieuw.',
        'save' => 'Nummer opslaan',
        'saved' => 'Telefoonnummer opgeslagen.',
        'removed' => 'Telefoonnummer verwijderd.',
    ],
];
