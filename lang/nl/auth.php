<?php

return [
    'login' => [
        'title' => 'Inloggen',
        'submit' => 'Inloggen',
        'remember' => 'Ingelogd blijven',
        'forgot' => 'Wachtwoord vergeten?',
        'no_account' => 'Nog geen account?',
    ],
    'register' => [
        'title' => 'Account aanmaken',
        'submit' => 'Account aanmaken',
        'have_account' => 'Heb je al een account?',
    ],
    'forgot' => [
        'title' => 'Wachtwoord vergeten?',
        'intro' => 'Vul je e-mailadres in. We sturen je een link om een nieuw wachtwoord in te stellen.',
        'submit' => 'Herstellink versturen',
        'sent' => 'Als er een account aan dit adres is gekoppeld, hebben we je een link gestuurd om je wachtwoord opnieuw in te stellen.',
    ],
    'reset' => [
        'title' => 'Nieuw wachtwoord instellen',
        'submit' => 'Wachtwoord opslaan',
        'done' => 'Je wachtwoord is gewijzigd. Je kunt nu inloggen.',
        'again' => 'Nieuwe link aanvragen',
    ],
    'verify' => [
        'title' => 'Bevestig je e-mailadres',
        'intro' => 'We willen controleren of :email van jou is. Open de link in de e-mail die we je hebben gestuurd om naar je chats te gaan.',
        'resend' => 'Link opnieuw versturen',
        'sent' => 'We hebben een bevestigingslink naar je e-mailadres gestuurd.',
        'mail' => [
            'subject' => 'Bevestig je e-mailadres',
            'intro' => 'Klik op de knop om je e-mailadres te bevestigen en te beginnen met chatten.',
            'action' => 'E-mailadres bevestigen',
            'expires' => 'Deze link verloopt over :count minuten.',
            'ignore' => 'Als je geen account hebt aangemaakt, kun je deze e-mail negeren.',
        ],
    ],
    'language' => 'Taal',
    'back' => 'Terug naar inloggen',
    'show_password' => 'Wachtwoord tonen',
    'logout' => 'Uitloggen',
    'fields' => [
        'name' => 'Naam',
        'email' => 'E-mailadres',
        'password' => 'Wachtwoord',
        'new_password' => 'Nieuw wachtwoord',
        'password_confirmation' => 'Wachtwoord bevestigen',
    ],
    'errors' => [
        'failed' => 'Het e-mailadres of wachtwoord is onjuist.',
        'throttle' => 'Te veel pogingen. Probeer het over :seconds seconden opnieuw.',
        'reset' => 'Deze herstellink is ongeldig of verlopen.',
    ],
    'validation' => [
        'required' => 'Vul het veld ‘:attribute’ in.',
        'string' => 'Het veld ‘:attribute’ moet tekst bevatten.',
        'email' => 'Vul een geldig e-mailadres in.',
        'max' => [
            'string' => 'Het veld ‘:attribute’ mag maximaal :max tekens bevatten.',
        ],
        'min' => [
            'string' => 'Het veld ‘:attribute’ moet minstens :min tekens bevatten.',
        ],
        'confirmed' => 'De wachtwoorden komen niet overeen.',
        'unique' => 'De ingevulde waarde voor ‘:attribute’ is al geregistreerd.',
    ],
    'attributes' => [
        'name' => 'naam',
        'email' => 'e-mailadres',
        'password' => 'wachtwoord',
        'token' => 'herstellink',
    ],
    'mail' => [
        'subject' => 'Stel je wachtwoord opnieuw in',
        'greeting' => 'Hallo :name,',
        'intro' => 'Je ontvangt deze e-mail omdat er een verzoek is ingediend om het wachtwoord van je account opnieuw in te stellen.',
        'action' => 'Wachtwoord opnieuw instellen',
        'expires' => 'Deze link verloopt over :count minuten en is maar één keer te gebruiken.',
        'ignore' => 'Als je dit niet hebt aangevraagd, kun je deze e-mail negeren.',
    ],
];
