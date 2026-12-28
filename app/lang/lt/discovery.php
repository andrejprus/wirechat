<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Neleisti rasti manęs pagal telefono numerį',
            'description' => 'Įjungta pagal numatytuosius nustatymus: numerių čia patikrinti negalima, nes SMS nesiunčiamos. Išjunkite, kad būtumėte randami pagal visą numerį. Dviejose paskyrose nurodytas numeris neranda nė vienos.',
        ],
        'hide_email' => [
            'label' => 'Neleisti rasti manęs pagal el. pašto adresą',
            'description' => 'Kai įjungta, viso adreso paieška jūsų neranda. Vardas ir naudotojo vardas veikia toliau. Prisijungimas ir slaptažodžio atkūrimas nesikeičia.',
        ],
    ],
    'phone' => [
        'label' => 'Telefono numeris',
        'hint' => 'Neprivaloma. Pradėkite + ir šalies kodu (:code). Kiti jo nemato. Norėdami pašalinti, išsaugokite tuščią lauką.',
        'format' => 'Įveskite visą numerį, pradėdami + ir šalies kodu.',
        'too_many' => 'Per dažnai keitėte numerį. Bandykite rytoj.',
        'save' => 'Išsaugoti numerį',
        'saved' => 'Telefono numeris išsaugotas.',
        'removed' => 'Telefono numeris pašalintas.',
    ],
];
