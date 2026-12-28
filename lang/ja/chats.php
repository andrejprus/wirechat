<?php

return [
    'labels' => [
        'draft' => '下書き',
        'heading' => 'チャット',
        'no_conversations_yet' => 'まだチャットはありません。新しいチャットを始めましょう。',
        'no_conversations_found' => 'チャットが見つかりません。',
        'you' => '自分',
        'attachment' => '添付ファイル',
        'now' => 'たった今',
        'load_more' => 'さらに読み込む',
    ],

    'inputs' => [
        'search' => [
            'label' => 'チャットを検索',
            'placeholder' => '検索',
        ],
    ],

    'requests' => [
        'heading' => 'メッセージリクエスト',
        'actions' => [
            'open' => [
                'label' => 'リクエスト',
            ],
            'close' => [
                'label' => 'リクエストを閉じる',
            ],
        ],
        'labels' => [
            'description' => '届いたリクエストや送信したリクエストの状況を確認できます。',
            'incoming' => '受信',
            'outgoing' => '送信済み',
            'pending' => '保留中',
            'no_message' => 'まだメッセージはありません',
            'empty_state' => '現在、保留中のメッセージリクエストはありません。',
            'incoming_empty_state' => '現在、届いているメッセージリクエストはありません。',
            'outgoing_empty_state' => '送信したメッセージリクエストで承認待ちのものはありません。',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => '設定を検索',
            'empty' => '設定が見つかりません',
            'clear' => '検索をクリア',
        ],
        'edit_profile' => 'プロフィールを編集',
        'appearance' => [
            'heading' => '外観',
            'system' => 'システム',
            'light' => 'ライト',
            'dark' => 'ダーク',
        ],
        'heading' => '設定',
        'actions' => [
            'open' => [
                'label' => '設定',
            ],
            'close' => [
                'label' => '設定を閉じる',
            ],
            'back' => [
                'label' => '戻る',
            ],
        ],
        'labels' => [
            'profile' => 'プロフィール',
        ],
        'general' => [
            'heading' => '一般',
            'profile' => [
                'description' => ':appでのプロフィールです。',
            ],
        ],
        'options' => [
            'chat_list' => [
                'label' => 'チャット一覧',
                'description' => '未返信チャット、自動アーカイブ',
            ],
            'notifications' => [
                'label' => '通知',
                'description' => 'メッセージ、グループ、プレビュー、サウンド',
            ],
            'security_privacy' => [
                'label' => 'セキュリティとプライバシー',
                'description' => 'グループ、既読通知',
            ],
        ],
        'chat_list' => [
            'heading' => 'チャット一覧',
            'waiting' => [
                'label' => '未返信のチャットを上に戻す',
                'description' => '最後のメッセージが相手からで、この時間返信していないチャットを上に戻します。グループはメンション、引用、返信依頼があった場合のみです。',
                'off' => 'オフ',
                '1h' => '1時間後',
                '4h' => '4時間後',
                '24h' => '24時間後',
                '3d' => '3日後',
            ],
            'archive' => [
                'label' => '使われていないチャットをアーカイブ',
                'description' => '新しいメッセージのないチャットをアーカイブに移します。未読や未返信のチャット、下書き、保存したメッセージのあるチャットは残ります。',
                'off' => 'オフ',
                '7d' => '7日後',
                '30d' => '30日後',
                '3m' => '3か月後',
                '6m' => '6か月後',
            ],
        ],
        'notifications' => [
            'heading' => '通知',
            'description' => ':appから新しい通知を受け取る方法を選択してください。',
            'options' => [
                'enabled' => [
                    'label' => '通知を許可',
                    'description' => '新しいメッセージの通知を表示します。',
                ],
                'messages' => [
                    'label' => 'メッセージ',
                    'description' => '個別チャットに新しいメッセージが届くと通知します。',
                ],
                'groups' => [
                    'label' => 'グループ',
                    'description' => 'グループに新しい動きがあると通知します。',
                ],
                'sound' => [
                    'label' => 'サウンド',
                    'description' => '新しい通知を音と振動でお知らせします。',
                ],
            ],
            'allow_browser' => 'このブラウザーで通知を許可',
            'blocked_browser' => '通知はブロックされています。ブラウザーの設定でこのサイトの通知を許可してください。',
            'install_to_notify' => '通知を受け取るには、このアプリをホーム画面に追加して、そこから開いてください。',
            'content' => [
                'label' => '通知に表示する内容',
                'description' => 'ロック画面にも適用されます。',
                'name_text' => '名前とメッセージ',
                'name' => '名前のみ',
                'count' => 'メッセージ数のみ',
                'generic' => '「新着メッセージ」のみ',
                'hidden' => 'ロック画面では非表示',
                'hidden_hint' => 'Android アプリはロック画面に表示しません。スマートフォンのブラウザは通知を表示しません。',
                'new_messages' => '新着メッセージ: :count',
            ],
            'preview_disabled' => [
                'private_title' => '新しいメッセージ',
                'private_body' => ':senderさんからメッセージが届きました',
                'group_body' => ':senderさんがメッセージを送信しました',
            ],
        ],
        'security_privacy' => [
            'heading' => 'セキュリティとプライバシー',
            'description' => '他のユーザーとのやり取りに関するプライバシー設定を管理します。',
            'options' => [
                'groups' => [
                    'label' => 'グループ',
                    'description' => 'あなたをグループに追加できる人を設定します。',
                ],
            ],
            'groups' => [
                'heading' => 'グループ',
                'options' => [
                    'add_me' => [
                        'label' => '他の人が自分をグループに追加することを許可',
                        'description' => 'オフにすると、:appのメンバー追加画面であなたが検索結果に表示されなくなり、他の人はあなたをグループに追加できません。',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => '既読通知',
                'options' => [
                    'share' => [
                        'label' => '最後に読んだ時刻を共有',
                        'description' => 'オフにすると、:appでチャットを最後に読んだ時刻が他の人に送信されなくなります。自分の未読件数には影響しません。',
                    ],
                ],
            ],
            'typing_indicator' => [
                'heading' => '入力中の表示',
                'options' => [
                    'share' => [
                        'label' => '入力中であることを表示する',
                        'description' => 'オフにすると、入力中、録音・録画中、アップロード中であることは相手に表示されません。相手の状態は引き続き表示されます。',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => '新しいグループ',
        ],
    ],

    'reply_marks' => [
        'badge' => '返信が必要',
        'mark' => '返信を求める',
        'unmark' => '返信マークを外す',
        'owed' => 'あなたの返信を待っています',
    ],

    'waiting' => [
        'marker' => '返信待ち',
    ],
];
