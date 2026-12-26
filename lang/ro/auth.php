<?php

return [
    'login' => [
        'title' => 'Autentifică-te',
        'submit' => 'Autentifică-te',
        'remember' => 'Ține-mă minte',
        'forgot' => 'Ai uitat parola?',
        'no_account' => 'Nu ai încă un cont?',
    ],
    'register' => [
        'title' => 'Creează un cont',
        'submit' => 'Creează un cont',
        'have_account' => 'Ai deja un cont?',
    ],
    'forgot' => [
        'title' => 'Ai uitat parola?',
        'intro' => 'Introdu adresa de e-mail și îți vom trimite un link pentru a seta o parolă nouă.',
        'submit' => 'Trimite linkul de resetare',
        'sent' => 'Dacă există un cont asociat acestei adrese, ți-am trimis un e-mail cu linkul de resetare a parolei.',
    ],
    'reset' => [
        'title' => 'Setează o parolă nouă',
        'submit' => 'Salvează parola',
        'done' => 'Parola a fost schimbată. Acum te poți autentifica.',
        'again' => 'Solicită un link nou',
    ],
    'verify' => [
        'title' => 'Confirmă adresa de e-mail',
        'intro' => 'Trebuie să verificăm dacă adresa :email îți aparține. Deschide linkul din e-mailul pe care ți l-am trimis pentru a vedea conversațiile tale.',
        'resend' => 'Trimite din nou linkul',
        'sent' => 'Am trimis un link de confirmare la adresa ta de e-mail.',
        'mail' => [
            'subject' => 'Confirmă-ți adresa de e-mail',
            'intro' => 'Apasă butonul pentru a confirma adresa de e-mail și a începe o conversație.',
            'action' => 'Confirmă adresa',
            'expires' => 'Linkul expiră în :count min.',
            'ignore' => 'Dacă nu ai creat un cont, poți ignora acest e-mail.',
        ],
    ],
    'language' => 'Limbă',
    'back' => 'Înapoi la autentificare',
    'show_password' => 'Arată parola',
    'logout' => 'Deconectează-te',
    'fields' => [
        'name' => 'Nume',
        'email' => 'E-mail',
        'password' => 'Parolă',
        'new_password' => 'Parolă nouă',
        'password_confirmation' => 'Confirmă parola',
    ],
    'errors' => [
        'failed' => 'Adresa de e-mail sau parola este incorectă.',
        'throttle' => 'Prea multe încercări. Încearcă din nou peste :seconds s.',
        'reset' => 'Linkul de resetare a parolei nu este valid sau a expirat.',
    ],
    'validation' => [
        'required' => 'Completează câmpul „:attribute”.',
        'string' => 'Câmpul „:attribute” trebuie să conțină text.',
        'email' => 'Introdu o adresă de e-mail validă.',
        'max' => [
            'string' => 'Numărul maxim de caractere în câmpul „:attribute” este :max.',
        ],
        'min' => [
            'string' => 'Numărul minim de caractere în câmpul „:attribute” este :min.',
        ],
        'confirmed' => 'Parolele nu coincid.',
        'unique' => 'Valoarea din câmpul „:attribute” este deja înregistrată.',
    ],
    'attributes' => [
        'name' => 'nume',
        'email' => 'adresă de e-mail',
        'password' => 'parolă',
        'token' => 'link de resetare',
    ],
    'mail' => [
        'subject' => 'Resetarea parolei',
        'greeting' => 'Bună, :name!',
        'intro' => 'Am primit o cerere de resetare a parolei pentru contul tău.',
        'action' => 'Resetează parola',
        'expires' => 'Linkul expiră în :count min și poate fi folosit o singură dată.',
        'ignore' => 'Dacă nu ai solicitat resetarea parolei, poți ignora acest e-mail.',
    ],
];
