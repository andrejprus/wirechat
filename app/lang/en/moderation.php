<?php

return [
    'nav' => [
        'journal' => 'Journal',
        'signins' => 'Sign-ins',
    ],
    'filters' => [
        'all' => 'All',
        'from' => 'From',
        'to' => 'To',
        'export' => 'Export CSV',
        'journal_search' => 'Search by person, object or IP',
        'signins_search' => 'Search by email or IP',
    ],
    'columns' => [
        'number' => 'Number',
        'time' => 'Time',
        'actor' => 'Who',
        'action' => 'Action',
        'subject' => 'Object',
        'number_of_subject' => 'Object number',
        'reason' => 'Reason',
        'before' => 'Before',
        'after' => 'After',
        'ip' => 'IP address',
        'device' => 'Device',
        'result' => 'Result',
    ],
    'actions' => [
        'user_blocked' => 'User blocked',
        'user_unblocked' => 'User unblocked',
        'group_deleted' => 'Group deleted',
    ],
    'signins' => [
        'success' => 'Signed in',
        'failed' => 'Failed attempt',
    ],
];
