<?php

return [
    'nav' => [
        'journal' => '操作ログ',
        'signins' => 'ログイン履歴',
    ],
    'filters' => [
        'all' => 'すべて',
        'from' => '開始',
        'to' => '終了',
        'export' => 'CSVを書き出す',
        'journal_search' => '人・対象・IPで検索',
        'signins_search' => 'メールまたはIPで検索',
    ],
    'columns' => [
        'number' => '番号',
        'time' => '日時',
        'actor' => '実行者',
        'action' => '操作',
        'subject' => '対象',
        'number_of_subject' => '対象番号',
        'reason' => '理由',
        'before' => '変更前',
        'after' => '変更後',
        'ip' => 'IPアドレス',
        'device' => '端末',
        'result' => '結果',
    ],
    'actions' => [
        'user_blocked' => 'ユーザーをブロックしました',
        'user_unblocked' => 'ユーザーのブロックを解除しました',
        'group_deleted' => 'グループを削除しました',
    ],
    'signins' => [
        'success' => 'ログイン成功',
        'failed' => '失敗した試行',
    ],
];
