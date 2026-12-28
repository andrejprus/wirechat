<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Andere sollen mich nicht über meine Telefonnummer finden',
            'description' => 'Standardmäßig an: Nummern können hier nicht geprüft werden, da keine SMS verschickt werden. Ausschalten, um über die vollständige Nummer gefunden zu werden. Eine Nummer bei zwei Konten findet keines.',
        ],
        'hide_email' => [
            'label' => 'Andere sollen mich nicht über meine E-Mail-Adresse finden',
            'description' => 'Wenn an, findet dich die Suche nach deiner vollständigen Adresse nicht. Name und Benutzername funktionieren weiter. Anmeldung und Passwort-Reset bleiben unverändert.',
        ],
    ],
    'phone' => [
        'label' => 'Telefonnummer',
        'hint' => 'Optional. Beginne mit + und der Ländervorwahl (:code). Andere sehen sie nie. Ein leeres Feld speichern, um sie zu entfernen.',
        'format' => 'Gib die vollständige Nummer mit + und Ländervorwahl ein.',
        'too_many' => 'Du hast deine Nummer zu oft geändert. Versuche es morgen erneut.',
        'save' => 'Nummer speichern',
        'saved' => 'Telefonnummer gespeichert.',
        'removed' => 'Telefonnummer entfernt.',
    ],
];
