<?php

return [
    'login' => [
        'title' => 'Accedi',
        'submit' => 'Accedi',
        'remember' => 'Resta connesso',
        'forgot' => 'Hai dimenticato la password?',
        'no_account' => 'Non hai ancora un account?',
    ],
    'register' => [
        'title' => 'Crea account',
        'submit' => 'Crea account',
        'have_account' => 'Hai già un account?',
    ],
    'forgot' => [
        'title' => 'Hai dimenticato la password?',
        'intro' => 'Inserisci il tuo indirizzo email e ti invieremo un link per impostare una nuova password.',
        'submit' => 'Invia link di reimpostazione',
        'sent' => 'Se esiste un account associato a questo indirizzo, ti abbiamo inviato un link per reimpostare la password.',
    ],
    'reset' => [
        'title' => 'Imposta una nuova password',
        'submit' => 'Salva password',
        'done' => 'La password è stata modificata. Ora puoi accedere.',
        'again' => 'Richiedi un nuovo link',
    ],
    'verify' => [
        'title' => 'Verifica la tua email',
        'intro' => 'Dobbiamo verificare che :email sia il tuo indirizzo. Apri il link che ti abbiamo inviato via email per accedere alle tue chat.',
        'resend' => 'Invia di nuovo il link',
        'sent' => 'Ti abbiamo inviato un link di verifica via email.',
        'mail' => [
            'subject' => 'Verifica il tuo indirizzo email',
            'intro' => 'Fai clic sul pulsante per confermare il tuo indirizzo email e iniziare a chattare.',
            'action' => 'Verifica email',
            'expires' => 'Questo link scade tra :count minuti.',
            'ignore' => 'Se non hai creato un account, puoi ignorare questa email.',
        ],
    ],
    'language' => 'Lingua',
    'back' => 'Torna alla pagina di accesso',
    'show_password' => 'Mostra password',
    'logout' => 'Esci',
    'fields' => [
        'name' => 'Nome',
        'email' => 'Email',
        'password' => 'Password',
        'new_password' => 'Nuova password',
        'password_confirmation' => 'Conferma password',
    ],
    'errors' => [
        'failed' => 'L’indirizzo email o la password non sono corretti.',
        'throttle' => 'Troppi tentativi. Riprova tra :seconds secondi.',
        'reset' => 'Questo link per reimpostare la password non è valido o è scaduto.',
    ],
    'validation' => [
        'required' => 'Compila il campo «:attribute».',
        'string' => 'Il campo «:attribute» deve contenere testo.',
        'email' => 'Inserisci un indirizzo email valido.',
        'max' => [
            'string' => 'Il campo «:attribute» non può superare i :max caratteri.',
        ],
        'min' => [
            'string' => 'Il campo «:attribute» deve contenere almeno :min caratteri.',
        ],
        'confirmed' => 'Le password non coincidono.',
        'unique' => 'Il valore del campo «:attribute» è già registrato.',
    ],
    'attributes' => [
        'name' => 'nome',
        'email' => 'indirizzo email',
        'password' => 'password',
        'token' => 'link di reimpostazione',
    ],
    'mail' => [
        'subject' => 'Reimposta la tua password',
        'greeting' => 'Ciao :name,',
        'intro' => 'Ricevi questa email perché è stata richiesta la reimpostazione della password del tuo account.',
        'action' => 'Reimposta password',
        'expires' => 'Il link scade tra :count minuti e può essere usato una sola volta.',
        'ignore' => 'Se non hai chiesto di reimpostare la password, puoi ignorare questa email.',
    ],
];
