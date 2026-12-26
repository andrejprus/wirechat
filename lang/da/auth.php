<?php

return [
    'login' => [
        'title' => 'Log ind',
        'submit' => 'Log ind',
        'remember' => 'Forbliv logget ind',
        'forgot' => 'Glemt din adgangskode?',
        'no_account' => 'Har du ikke en konto endnu?',
    ],
    'register' => [
        'title' => 'Opret konto',
        'submit' => 'Opret konto',
        'have_account' => 'Har du allerede en konto?',
    ],
    'forgot' => [
        'title' => 'Glemt din adgangskode?',
        'intro' => 'Indtast din mailadresse, så sender vi dig et link til at vælge en ny adgangskode.',
        'submit' => 'Send link til nulstilling',
        'sent' => 'Hvis der er en konto med denne mailadresse, har vi sendt dig et link til at nulstille adgangskoden.',
    ],
    'reset' => [
        'title' => 'Vælg en ny adgangskode',
        'submit' => 'Gem adgangskode',
        'done' => 'Din adgangskode er ændret. Du kan nu logge ind.',
        'again' => 'Bed om et nyt link',
    ],
    'verify' => [
        'title' => 'Bekræft din mailadresse',
        'intro' => 'Vi skal bekræfte, at :email er din mailadresse. Åbn linket i den mail, vi har sendt dig, for at se dine chats.',
        'resend' => 'Send linket igen',
        'sent' => 'Vi har sendt et bekræftelseslink til din mailadresse.',
        'mail' => [
            'subject' => 'Bekræft din mailadresse',
            'intro' => 'Klik på knappen for at bekræfte din mailadresse og begynde at chatte.',
            'action' => 'Bekræft mailadresse',
            'expires' => 'Linket udløber om :count minutter.',
            'ignore' => 'Hvis du ikke har oprettet en konto, kan du se bort fra denne mail.',
        ],
    ],
    'language' => 'Sprog',
    'back' => 'Tilbage til login',
    'show_password' => 'Vis adgangskode',
    'logout' => 'Log ud',
    'fields' => [
        'name' => 'Navn',
        'email' => 'Mailadresse',
        'password' => 'Adgangskode',
        'new_password' => 'Ny adgangskode',
        'password_confirmation' => 'Bekræft adgangskode',
    ],
    'errors' => [
        'failed' => 'Mailadressen eller adgangskoden er forkert.',
        'throttle' => 'For mange forsøg. Prøv igen om :seconds sekunder.',
        'reset' => 'Linket til nulstilling er ugyldigt eller udløbet.',
    ],
    'validation' => [
        'required' => 'Udfyld feltet »:attribute«.',
        'string' => 'Feltet »:attribute« skal indeholde tekst.',
        'email' => 'Indtast en gyldig mailadresse.',
        'max' => [
            'string' => 'Feltet »:attribute« må højst indeholde :max tegn.',
        ],
        'min' => [
            'string' => 'Feltet »:attribute« skal indeholde mindst :min tegn.',
        ],
        'confirmed' => 'Adgangskoderne er ikke ens.',
        'unique' => 'Værdien i feltet »:attribute« er allerede registreret.',
    ],
    'attributes' => [
        'name' => 'navn',
        'email' => 'mailadresse',
        'password' => 'adgangskode',
        'token' => 'link til nulstilling',
    ],
    'mail' => [
        'subject' => 'Nulstil din adgangskode',
        'greeting' => 'Hej :name',
        'intro' => 'Du får denne mail, fordi nogen har bedt om at nulstille adgangskoden til din konto.',
        'action' => 'Nulstil adgangskode',
        'expires' => 'Linket udløber om :count minutter og kan kun bruges én gang.',
        'ignore' => 'Hvis du ikke har bedt om at nulstille din adgangskode, kan du se bort fra denne mail.',
    ],
];
