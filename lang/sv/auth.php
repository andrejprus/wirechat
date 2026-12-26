<?php

return [
    'login' => [
        'title' => 'Logga in',
        'submit' => 'Logga in',
        'remember' => 'Håll mig inloggad',
        'forgot' => 'Glömt lösenordet?',
        'no_account' => 'Har du inget konto än?',
    ],
    'register' => [
        'title' => 'Skapa konto',
        'submit' => 'Skapa konto',
        'have_account' => 'Har du redan ett konto?',
    ],
    'forgot' => [
        'title' => 'Glömt lösenordet?',
        'intro' => 'Ange din e-postadress så skickar vi en länk där du kan välja ett nytt lösenord.',
        'submit' => 'Skicka återställningslänk',
        'sent' => 'Om det finns ett konto med den här adressen har vi skickat en länk för att återställa lösenordet.',
    ],
    'reset' => [
        'title' => 'Välj ett nytt lösenord',
        'submit' => 'Spara lösenord',
        'done' => 'Ditt lösenord har ändrats. Du kan logga in nu.',
        'again' => 'Begär en ny länk',
    ],
    'verify' => [
        'title' => 'Bekräfta din e-postadress',
        'intro' => 'Vi behöver kontrollera att :email är din adress. Öppna länken i mejlet vi skickade för att komma till dina chattar.',
        'resend' => 'Skicka länken igen',
        'sent' => 'Vi har skickat en bekräftelselänk till din e-postadress.',
        'mail' => [
            'subject' => 'Bekräfta din e-postadress',
            'intro' => 'Klicka på knappen för att bekräfta din e-postadress och börja chatta.',
            'action' => 'Bekräfta e-postadress',
            'expires' => 'Länken upphör att gälla om :count minuter.',
            'ignore' => 'Om du inte har skapat ett konto kan du bortse från det här mejlet.',
        ],
    ],
    'language' => 'Språk',
    'back' => 'Tillbaka till inloggningen',
    'show_password' => 'Visa lösenord',
    'logout' => 'Logga ut',
    'fields' => [
        'name' => 'Namn',
        'email' => 'E-postadress',
        'password' => 'Lösenord',
        'new_password' => 'Nytt lösenord',
        'password_confirmation' => 'Bekräfta lösenord',
    ],
    'errors' => [
        'failed' => 'Fel e-postadress eller lösenord.',
        'throttle' => 'För många försök. Försök igen om :seconds sekunder.',
        'reset' => 'Återställningslänken är ogiltig eller har gått ut.',
    ],
    'validation' => [
        'required' => 'Fyll i fältet ”:attribute”.',
        'string' => 'Fältet ”:attribute” måste innehålla text.',
        'email' => 'Ange en giltig e-postadress.',
        'max' => [
            'string' => 'Fältet ”:attribute” får innehålla högst :max tecken.',
        ],
        'min' => [
            'string' => 'Fältet ”:attribute” måste innehålla minst :min tecken.',
        ],
        'confirmed' => 'Lösenorden stämmer inte överens.',
        'unique' => 'Värdet i fältet ”:attribute” är redan registrerat.',
    ],
    'attributes' => [
        'name' => 'namn',
        'email' => 'e-postadress',
        'password' => 'lösenord',
        'token' => 'återställningslänk',
    ],
    'mail' => [
        'subject' => 'Återställ ditt lösenord',
        'greeting' => 'Hej :name!',
        'intro' => 'Du får det här mejlet eftersom någon har begärt att lösenordet för ditt konto ska återställas.',
        'action' => 'Återställ lösenord',
        'expires' => 'Länken upphör att gälla om :count minuter och kan bara användas en gång.',
        'ignore' => 'Om du inte har begärt en återställning kan du bortse från det här mejlet.',
    ],
];
