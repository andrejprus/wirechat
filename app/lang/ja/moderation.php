<?php

return [
    'nav' => [
        'appeals' => '異議申し立て',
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
        'user_edited' => 'アカウントを編集',
        'user_verified' => '管理者がメールを確認',
        'reset_sent' => 'パスワード再設定リンクを送信',
        'verification_sent' => '確認メールを送信',
        'user_restricted' => 'ユーザーを制限',
        'user_unrestricted' => 'ユーザーの制限を解除',
        'group_blocked' => 'グループを制限',
        'group_unblocked' => 'グループの制限を解除',
        'appeal_decided' => '異議申し立てを処理',
        'user_blocked' => 'ユーザーをブロックしました',
        'user_unblocked' => 'ユーザーのブロックを解除しました',
        'group_deleted' => 'グループを削除しました',
    ],
    'signins' => [
        'success' => 'ログイン成功',
        'failed' => '失敗した試行',
    ],
];
