<?php

return [
    'hint' => 'Du behöver ditt eget lösenord för att ändra e-postadressen eller återställa tvåstegsinloggningen.',
    'email_changed' => [
        'subject' => 'E-postadressen för ditt konto har ändrats',
        'line' => 'En administratör har ändrat e-postadressen för ditt konto och loggat ut det överallt. Kontakta supporten om du inte väntade dig detta.',
    ],
    'two_factor_reset' => [
        'subject' => 'Tvåstegsinloggningen har återställts',
        'line' => 'En administratör har återställt tvåstegsinloggningen för ditt konto och loggat ut det överallt. Om du inte väntade dig detta, byt lösenord och kontakta supporten.',
    ],
    'two_factor_attempts' => [
        'subject' => 'Upprepade felaktiga tvåstegskoder',
        'line' => 'Ditt lösenord angavs, följt av många felaktiga tvåstegskoder. Om det inte var du, byt lösenord nu.',
    ],
];
