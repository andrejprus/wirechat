<?php

return [
    'hint' => 'Na zmenu e-mailu alebo resetovanie dvojfázového prihlásenia je potrebné vaše vlastné heslo.',
    'email_changed' => [
        'subject' => 'E-mail vášho účtu bol zmenený',
        'line' => 'Správca zmenil e-mailovú adresu vášho účtu a odhlásil ho na všetkých zariadeniach. Ak ste to nečakali, kontaktujte podporu.',
    ],
    'two_factor_reset' => [
        'subject' => 'Dvojfázové prihlásenie bolo resetované',
        'line' => 'Správca resetoval dvojfázové prihlásenie vášho účtu a odhlásil ho na všetkých zariadeniach. Ak ste to nečakali, zmeňte si heslo a kontaktujte podporu.',
    ],
    'two_factor_attempts' => [
        'subject' => 'Opakované nesprávne overovacie kódy',
        'line' => 'Bolo zadané vaše heslo a potom veľa nesprávnych overovacích kódov. Ak ste to neboli vy, ihneď si zmeňte heslo.',
    ],
    'sign_in_locked' => [
        'subject' => 'Prihlásenie do vášho účtu je dočasne zablokované',
        'line' => 'Do vášho účtu bolo z rôznych miest zadaných veľa nesprávnych hesiel, preto je prihlásenie z nových zariadení na niekoľko minút pozastavené. Predtým použitých zariadení sa to netýka. Ak ste to neboli vy, zmeňte si heslo.',
    ],
];
