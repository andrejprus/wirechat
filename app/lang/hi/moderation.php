<?php

return [
    'nav' => [
        'journal' => 'कार्य लॉग',
        'signins' => 'साइन-इन',
    ],
    'filters' => [
        'all' => 'सभी',
        'from' => 'से',
        'to' => 'तक',
        'export' => 'CSV निर्यात करें',
        'journal_search' => 'व्यक्ति, वस्तु या IP से खोजें',
        'signins_search' => 'ईमेल या IP से खोजें',
    ],
    'columns' => [
        'number' => 'क्रमांक',
        'time' => 'समय',
        'actor' => 'किसने',
        'action' => 'कार्रवाई',
        'subject' => 'वस्तु',
        'number_of_subject' => 'वस्तु क्रमांक',
        'reason' => 'कारण',
        'before' => 'पहले',
        'after' => 'बाद में',
        'ip' => 'IP पता',
        'device' => 'डिवाइस',
        'result' => 'परिणाम',
    ],
    'actions' => [
        'user_blocked' => 'उपयोगकर्ता ब्लॉक किया गया',
        'user_unblocked' => 'उपयोगकर्ता अनब्लॉक किया गया',
        'group_deleted' => 'समूह हटाया गया',
    ],
    'signins' => [
        'success' => 'साइन इन सफल',
        'failed' => 'विफल प्रयास',
    ],
];
