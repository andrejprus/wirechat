<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Neļaut mani atrast pēc tālruņa numura',
            'description' => 'Pēc noklusējuma ieslēgts: numurus šeit nevar pārbaudīt, jo SMS netiek sūtītas. Izslēdziet, lai jūs varētu atrast pēc pilna numura. Divos kontos norādīts numurs neatrod nevienu.',
        ],
        'hide_email' => [
            'label' => 'Neļaut mani atrast pēc e-pasta adreses',
            'description' => 'Kad ieslēgts, pilnas adreses meklēšana jūs neatrod. Vārds un lietotājvārds joprojām darbojas. Pierakstīšanās un paroles atiestatīšana nemainās.',
        ],
    ],
    'phone' => [
        'label' => 'Tālruņa numurs',
        'hint' => 'Neobligāti. Sāciet ar + un valsts kodu (:code). Citi to neredz. Lai noņemtu, saglabājiet tukšu lauku.',
        'format' => 'Ievadiet pilnu numuru, sākot ar + un valsts kodu.',
        'too_many' => 'Numurs mainīts pārāk bieži. Mēģiniet rīt.',
        'save' => 'Saglabāt numuru',
        'saved' => 'Tālruņa numurs saglabāts.',
        'removed' => 'Tālruņa numurs noņemts.',
    ],
];
