<?php

return [
    'nav' => [
        'appeals' => 'अपीलें',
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
        'user_edited' => 'खाता बदला गया',
        'user_verified' => 'प्रशासक ने ईमेल की पुष्टि की',
        'reset_sent' => 'पासवर्ड रीसेट लिंक भेजा गया',
        'verification_sent' => 'पुष्टि ईमेल भेजा गया',
        'user_restricted' => 'उपयोगकर्ता पर प्रतिबंध',
        'user_unrestricted' => 'उपयोगकर्ता का प्रतिबंध हटा',
        'group_blocked' => 'समूह पर प्रतिबंध',
        'group_unblocked' => 'समूह का प्रतिबंध हटा',
        'appeal_decided' => 'अपील पर निर्णय',
        'user_blocked' => 'उपयोगकर्ता ब्लॉक किया गया',
        'user_unblocked' => 'उपयोगकर्ता अनब्लॉक किया गया',
        'group_deleted' => 'समूह हटाया गया',
    ],
    'signins' => [
        'success' => 'साइन इन सफल',
        'failed' => 'विफल प्रयास',
    ],
];
