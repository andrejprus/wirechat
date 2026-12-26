<?php

return [
    'login' => [
        'title' => 'Pieteikties',
        'submit' => 'Pieteikties',
        'remember' => 'Atcerēties mani',
        'forgot' => 'Aizmirsi paroli?',
        'no_account' => 'Vēl nav konta?',
    ],
    'register' => [
        'title' => 'Izveidot kontu',
        'submit' => 'Izveidot kontu',
        'have_account' => 'Jau ir konts?',
    ],
    'forgot' => [
        'title' => 'Aizmirsi paroli?',
        'intro' => 'Ievadi savu e-pasta adresi, un mēs nosūtīsim saiti jaunas paroles iestatīšanai.',
        'submit' => 'Nosūtīt atiestatīšanas saiti',
        'sent' => 'Ja šai adresei ir piesaistīts konts, uz to nosūtījām paroles atiestatīšanas saiti.',
    ],
    'reset' => [
        'title' => 'Iestatīt jaunu paroli',
        'submit' => 'Saglabāt paroli',
        'done' => 'Parole ir nomainīta. Tagad vari pieteikties.',
        'again' => 'Pieprasīt jaunu saiti',
    ],
    'verify' => [
        'title' => 'Apstiprini savu e-pasta adresi',
        'intro' => 'Mums jāpārbauda, vai adrese :email pieder tev. Atver mūsu nosūtītajā e-pasta vēstulē iekļauto saiti, lai piekļūtu savām sarunām.',
        'resend' => 'Nosūtīt saiti vēlreiz',
        'sent' => 'Uz tavu e-pasta adresi nosūtījām apstiprinājuma saiti.',
        'mail' => [
            'subject' => 'Apstiprini savu e-pasta adresi',
            'intro' => 'Nospied pogu, lai apstiprinātu savu e-pasta adresi un sāktu saraksti.',
            'action' => 'Apstiprināt e-pasta adresi',
            'expires' => 'Saite būs derīga vēl :count min.',
            'ignore' => 'Ja neveidoji kontu, vari ignorēt šo vēstuli.',
        ],
    ],
    'language' => 'Valoda',
    'back' => 'Atgriezties pie pieteikšanās',
    'show_password' => 'Rādīt paroli',
    'logout' => 'Atteikties',
    'fields' => [
        'name' => 'Vārds',
        'email' => 'E-pasta adrese',
        'password' => 'Parole',
        'new_password' => 'Jaunā parole',
        'password_confirmation' => 'Apstiprini paroli',
    ],
    'errors' => [
        'failed' => 'Nepareiza e-pasta adrese vai parole.',
        'throttle' => 'Pārāk daudz mēģinājumu. Mēģini vēlreiz pēc :seconds s.',
        'reset' => 'Šī paroles atiestatīšanas saite nav derīga vai tās derīguma termiņš ir beidzies.',
    ],
    'validation' => [
        'required' => 'Aizpildi lauku “:attribute”.',
        'string' => 'Laukā “:attribute” jāievada teksts.',
        'email' => 'Ievadi derīgu e-pasta adresi.',
        'max' => [
            'string' => 'Maksimālais rakstzīmju skaits laukā “:attribute” ir :max.',
        ],
        'min' => [
            'string' => 'Minimālais rakstzīmju skaits laukā “:attribute” ir :min.',
        ],
        'confirmed' => 'Paroles nesakrīt.',
        'unique' => 'Laukā “:attribute” norādītā vērtība jau ir reģistrēta.',
    ],
    'attributes' => [
        'name' => 'vārds',
        'email' => 'e-pasta adrese',
        'password' => 'parole',
        'token' => 'paroles atiestatīšanas saite',
    ],
    'mail' => [
        'subject' => 'Paroles atiestatīšana',
        'greeting' => 'Sveiki, :name!',
        'intro' => 'Saņēmām pieprasījumu atiestatīt tava konta paroli.',
        'action' => 'Atiestatīt paroli',
        'expires' => 'Saite būs derīga vēl :count min. To var izmantot tikai vienu reizi.',
        'ignore' => 'Ja nepieprasīji paroles atiestatīšanu, vari ignorēt šo vēstuli.',
    ],
];
