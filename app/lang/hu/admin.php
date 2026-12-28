<?php

return [
    'link' => 'Admin',
    'title' => 'Adminisztráció',
    'previous' => 'Előző',
    'next' => 'Következő',
    'page' => ':page. oldal / :pages',
    'empty' => 'Nincs találat',
    'nav' => [
        'statistics' => 'Statisztika',
        'users' => 'Felhasználók',
        'groups' => 'Csoportok',
        'chats' => 'Vissza a csevegésekhez',
    ],
    'statistics' => [
        'users' => 'Felhasználók',
        'blocked' => 'Letiltott felhasználók',
        'conversations' => 'Beszélgetések',
        'groups' => 'Csoportok',
        'messages' => 'Üzenetek',
        'attachments' => 'Mellékletek',
    ],
    'users' => [
        'search' => 'Felhasználók keresése',
        'administrator' => 'Adminisztrátor',
        'blocked' => 'Letiltva',
        'unverified' => 'Az e-mail nincs megerősítve',
    ],
    'groups' => [
        'search' => 'Csoportok keresése',
        'unnamed' => 'Névtelen csoport',
        'members' => 'Tagok',
        'members_count' => 'Tagok: :count',
        'back' => 'Összes csoport',
        'delete' => 'Törlés',
        'confirm_delete' => 'Törlöd a(z) „:name” csoportot? Az üzenetei és fájljai véglegesen törlődnek.',
        'deleted' => 'A csoport törölve.',
        'deleted_account' => 'Törölt fiók',
    ],
    'roles' => [
        'owner' => 'Tulajdonos',
        'admin' => 'Adminisztrátor',
        'participant' => 'Tag',
    ],
    'menu' => 'Menü',
    'sections' => ['overview' => 'Áttekintés', 'people' => 'Emberek és csevegések', 'moderation' => 'Moderálás', 'communication' => 'Szabályok és üzenetek', 'system' => 'Rendszer'],
];
